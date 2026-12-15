<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'business_domain_id',
    'version',
    'status',
    'is_default_for_new_stores',
    'release_notes',
    'published_at',
])]

class BusinessDomainVersion extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_DEPRECATED = 'deprecated';

    /**
     * Keep Eloquent's in-memory defaults aligned with the database defaults.
     * Database defaults are applied only by the INSERT statement, after the
     * model's `saving` event has already run.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => self::STATUS_DRAFT,
        'is_default_for_new_stores' => false,
    ];

    public function domain(): BelongsTo
    {
        return $this->belongsTo(BusinessDomain::class, 'business_domain_id');
    }

    public function stores(): HasMany
    {
        return $this->hasMany(Store::class, 'business_domain_version_id');
    }

    public function categoryTemplates(): HasMany
    {
        return $this->hasMany(CategoryTemplate::class, 'business_domain_version_id')
            ->orderBy('sort_order');
    }

    public function attributeTemplates(): HasMany
    {
        return $this->hasMany(AttributeTemplate::class, 'business_domain_version_id')
            ->orderBy('name');
    }

    public function categoryAttributeTemplates(): HasMany
    {
        return $this->hasMany(CategoryAttributeTemplate::class, 'business_domain_version_id');
    }

    public function rootCategories(): HasMany
    {
        return $this->categoryTemplates()->whereNull('parent_id');
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('status', self::STATUS_PUBLISHED);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    protected function casts(): array
    {
        return [
            'is_default_for_new_stores' => 'boolean',
            'published_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (BusinessDomainVersion $version): void {
            if (! in_array($version->status, [
                self::STATUS_DRAFT,
                self::STATUS_PUBLISHED,
                self::STATUS_DEPRECATED,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Le statut de la version du domaine est invalide.',
                ]);
            }

            if ($version->status === self::STATUS_DRAFT && $version->published_at !== null) {
                throw ValidationException::withMessages([
                    'published_at' => 'Une version en brouillon ne peut pas avoir de date de publication.',
                ]);
            }

            if ($version->status !== self::STATUS_DRAFT && $version->published_at === null) {
                throw ValidationException::withMessages([
                    'published_at' => 'Une version publiée ou dépréciée doit avoir une date de publication.',
                ]);
            }

            if ($version->is_default_for_new_stores) {
                if ($version->status !== self::STATUS_PUBLISHED) {
                    throw ValidationException::withMessages([
                        'is_default_for_new_stores' => 'Seule une version publiée peut être proposée par défaut.',
                    ]);
                }

                if (! $version->domain()->value('is_active')) {
                    throw ValidationException::withMessages([
                        'business_domain_id' => 'Un domaine inactif ne peut pas recevoir de version par défaut.',
                    ]);
                }
            }

            if (! $version->exists) {
                if ($version->status !== self::STATUS_DRAFT) {
                    throw ValidationException::withMessages([
                        'status' => 'Une nouvelle version doit être créée en brouillon.',
                    ]);
                }

                return;
            }

            $originalStatus = $version->getOriginal('status');

            if ($originalStatus === self::STATUS_DRAFT
                && ! in_array($version->status, [self::STATUS_DRAFT, self::STATUS_PUBLISHED], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Une version en brouillon doit être publiée avant de pouvoir être dépréciée.',
                ]);
            }

            if ($originalStatus === self::STATUS_PUBLISHED) {
                if ($version->isDirty(['business_domain_id', 'version', 'release_notes', 'published_at'])) {
                    throw ValidationException::withMessages([
                        'version' => 'Le contenu d\'une version publiée est immuable.',
                    ]);
                }

                if (! in_array($version->status, [self::STATUS_PUBLISHED, self::STATUS_DEPRECATED], true)) {
                    throw ValidationException::withMessages([
                        'status' => 'Une version publiée ne peut pas revenir à l\'état brouillon.',
                    ]);
                }
            }

            if ($originalStatus === self::STATUS_DEPRECATED && $version->status !== self::STATUS_DEPRECATED) {
                throw ValidationException::withMessages([
                    'status' => 'Une version dépréciée ne peut pas être réactivée.',
                ]);
            }
        });
    }
}
