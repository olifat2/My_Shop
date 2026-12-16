<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'store_id',
    'business_domain_version_id',
    'category_template_id',
    'parent_id',
    'code',
    'name',
    'slug',
    'description',
    'sort_order',
    'is_assignable',
    'is_active',
])]
class StoreCategory extends Model
{
    protected $attributes = [
        'sort_order' => 0,
        'is_assignable' => false,
        'is_active' => true,
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function domainVersion(): BelongsTo
    {
        return $this->belongsTo(BusinessDomainVersion::class, 'business_domain_version_id');
    }

    public function categoryTemplate(): BelongsTo
    {
        return $this->belongsTo(CategoryTemplate::class, 'category_template_id');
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

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'store_category_id');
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
        static::creating(function (StoreCategory $category): void {
            if ($category->category_template_id === null) {
                throw ValidationException::withMessages([
                    'category_template_id' => 'Une catégorie personnalisée sans modèle source n’est pas autorisée en V1.',
                ]);
            }
        });

        static::updating(function (StoreCategory $category): void {
            throw ValidationException::withMessages([
                'category' => 'Les catégories proposées par MyShop sont en lecture seule pour les boutiques en V1.',
            ]);
        });

        static::deleting(function (StoreCategory $category): void {
            throw ValidationException::withMessages([
                'category' => 'La suppression des catégories de boutique n’est pas autorisée en V1.',
            ]);
        });
    }
}
