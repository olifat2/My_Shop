<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'business_domain_version_id',
    'parent_id',
    'code',
    'name',
    'slug',
    'description',
    'sort_order',
    'is_assignable',
    'is_active',
])]

class CategoryTemplate extends Model
{
    /**
     * Mirror the database defaults so model events see the expected values
     * before the INSERT statement is executed.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 0,
        'is_assignable' => false,
        'is_active' => true,
    ];

    public function domainVersion(): BelongsTo
    {
        return $this->belongsTo(BusinessDomainVersion::class, 'business_domain_version_id');
    }

    public function storeCategories(): HasMany
    {
        return $this->hasMany(StoreCategory::class, 'category_template_id');
    }

    public function attributeAssignments(): HasMany
    {
        return $this->hasMany(CategoryAttributeTemplate::class, 'category_template_id')
            ->orderBy('sort_order');
    }

    public function attributeTemplates(): BelongsToMany
    {
        return $this->belongsToMany(
            AttributeTemplate::class,
            'category_attribute_templates',
            'category_template_id',
            'attribute_template_id'
        )->withPivot([
            'business_domain_version_id',
            'value_scope',
            'is_required',
            'sort_order',
        ])->withTimestamps()->orderByPivot('sort_order');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    public function scopeRoots(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeAssignable(Builder $query): void
    {
        $query->where('is_assignable', true);
    }

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_assignable' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (CategoryTemplate $category): void {
            $version = $category->domainVersion()->first();

            if ($version !== null && $version->status !== BusinessDomainVersion::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'business_domain_version_id' => 'Les catégories d’une version publiée ou dépréciée sont immuables.',
                ]);
            }

            if ($category->parent_id === null) {
                if ($category->is_assignable && $category->children()->exists()) {
                    throw ValidationException::withMessages([
                        'is_assignable' => 'Une famille qui possède des sous-catégories ne peut pas être sélectionnable.',
                    ]);
                }

                return;
            }

            if ($category->exists && (int) $category->getKey() === (int) $category->parent_id) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Une catégorie ne peut pas être son propre parent.',
                ]);
            }

            if ($category->children()->exists()) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Une catégorie qui possède déjà des enfants ne peut pas devenir une sous-catégorie.',
                ]);
            }

            $parent = self::query()->find($category->parent_id);

            // The foreign key remains responsible for rejecting a nonexistent parent.
            if ($parent === null) {
                return;
            }

            if ((int) $parent->business_domain_version_id !== (int) $category->business_domain_version_id) {
                throw ValidationException::withMessages([
                    'parent_id' => 'La catégorie parente doit appartenir à la même version du domaine.',
                ]);
            }

            if ($parent->parent_id !== null || $parent->is_assignable) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Une sous-catégorie ne peut pas elle-même recevoir des sous-catégories.',
                ]);
            }

            if (! $category->is_assignable) {
                throw ValidationException::withMessages([
                    'is_assignable' => 'Une catégorie de niveau final doit être sélectionnable.',
                ]);
            }
        });
    }
}
