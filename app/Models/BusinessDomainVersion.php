<?php

namespace App\Models;

use App\Services\BusinessDomains\ValidateBusinessDomainVersion;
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
    'deprecation_reason',
    'deprecated_at',
])]
class BusinessDomainVersion extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_DEPRECATED = 'deprecated';

    private bool $publicationValidationPassed = false;

    private bool $deprecationValidationPassed = false;

    /** @var array<string, mixed> */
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

    public function markPublicationAsValidated(): void
    {
        $this->publicationValidationPassed = true;
    }

    public function consumePublicationValidation(): bool
    {
        $approved = $this->publicationValidationPassed;
        $this->publicationValidationPassed = false;

        return $approved;
    }

    public function markDepreciationAsValidated(): void
    {
        $this->deprecationValidationPassed = true;
    }

    public function consumeDepreciationValidation(): bool
    {
        $approved = $this->deprecationValidationPassed;
        $this->deprecationValidationPassed = false;

        return $approved;
    }

    protected function casts(): array
    {
        return [
            'is_default_for_new_stores' => 'boolean',
            'published_at' => 'immutable_datetime',
            'deprecated_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (BusinessDomainVersion $version): void {
            if ($version->exists && $version->isDirty('business_domain_id')) {
                throw ValidationException::withMessages([
                    'business_domain_id' => 'Une version ne peut pas être déplacée vers un autre domaine après sa création.',
                ]);
            }

            if ($version->exists
                && $version->getRawOriginal('status') === self::STATUS_DRAFT
                && $version->status === self::STATUS_PUBLISHED
                && ! $version->consumePublicationValidation()) {
                $validation = app(ValidateBusinessDomainVersion::class)->handle($version);

                if (! $validation->isValid) {
                    throw ValidationException::withMessages([
                        'domain_version' => $validation->errors,
                    ]);
                }
            }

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

            if ($version->status === self::STATUS_DEPRECATED) {
                if (! is_string($version->deprecation_reason) || trim($version->deprecation_reason) === '') {
                    throw ValidationException::withMessages([
                        'deprecation_reason' => 'Le motif de dépréciation est obligatoire.',
                    ]);
                }

                if ($version->deprecated_at === null) {
                    throw ValidationException::withMessages([
                        'deprecated_at' => 'La date de dépréciation est obligatoire.',
                    ]);
                }

                if ($version->is_default_for_new_stores) {
                    throw ValidationException::withMessages([
                        'is_default_for_new_stores' => 'Une version dépréciée ne peut pas rester la version par défaut.',
                    ]);
                }
            } elseif ($version->deprecation_reason !== null || $version->deprecated_at !== null) {
                throw ValidationException::withMessages([
                    'deprecation_reason' => 'Les informations de dépréciation ne sont autorisées que pour une version dépréciée.',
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

            $originalStatus = $version->getRawOriginal('status');

            if ($originalStatus === self::STATUS_DRAFT
                && ! in_array($version->status, [self::STATUS_DRAFT, self::STATUS_PUBLISHED], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Une version en brouillon doit être publiée avant de pouvoir être dépréciée.',
                ]);
            }

            if ($originalStatus === self::STATUS_PUBLISHED) {
                if ($version->isDirty(['business_domain_id', 'version', 'release_notes', 'published_at'])) {
                    throw ValidationException::withMessages([
                        'version' => 'Le contenu d’une version publiée est immuable.',
                    ]);
                }

                if (! in_array($version->status, [self::STATUS_PUBLISHED, self::STATUS_DEPRECATED], true)) {
                    throw ValidationException::withMessages([
                        'status' => 'Une version publiée ne peut pas revenir à l’état brouillon.',
                    ]);
                }

                if ($version->status === self::STATUS_DEPRECATED
                    && ! $version->consumeDepreciationValidation()) {
                    throw ValidationException::withMessages([
                        'status' => 'Une version publiée doit être dépréciée par le service dédié.',
                    ]);
                }

                if ($version->status === self::STATUS_PUBLISHED
                    && $version->isDirty(['deprecation_reason', 'deprecated_at'])) {
                    throw ValidationException::withMessages([
                        'deprecation_reason' => 'Une version publiée ne peut pas recevoir de motif de dépréciation avant sa dépréciation.',
                    ]);
                }
            }

            if ($originalStatus === self::STATUS_DEPRECATED
                && $version->isDirty([
                    'business_domain_id',
                    'version',
                    'release_notes',
                    'published_at',
                    'deprecation_reason',
                    'deprecated_at',
                    'status',
                    'is_default_for_new_stores',
                ])) {
                throw ValidationException::withMessages([
                    'status' => 'Les métadonnées d’une version dépréciée sont immuables.',
                ]);
            }
        });
    }
}
