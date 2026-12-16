<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'store_id',
    'business_domain_version_id',
    'store_category_id',
    'name',
    'brand',
    'description',
    'status',
])]
class Product extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_ACTIVE,
        self::STATUS_ARCHIVED,
    ];

    protected $attributes = [
        'status' => self::STATUS_DRAFT,
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function domainVersion(): BelongsTo
    {
        return $this->belongsTo(BusinessDomainVersion::class, 'business_domain_version_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(StoreCategory::class, 'store_category_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class, 'product_id')
            ->orderByDesc('is_default')
            ->orderBy('id');
    }

    public function defaultVariant(): HasOne
    {
        return $this->hasOne(ProductVariant::class, 'product_id')
            ->where('is_default', true);
    }

    public function attributeValues(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class, 'product_id');
    }

    /** All general and variant-specific images belonging to this product. */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'product_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /** Images shared by the product's variants. */
    public function generalImages(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'product_id')
            ->whereNull('product_variant_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class, 'product_id')
            ->whereNull('product_variant_id')
            ->where('is_primary', true);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeForStore(Builder $query, int $storeId): void
    {
        $query->where('store_id', $storeId);
    }

    protected function casts(): array
    {
        return [];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            if (! in_array($product->status, self::STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Le statut de la fiche produit est invalide.',
                ]);
            }

            if (! is_string($product->name) || trim($product->name) === '') {
                throw ValidationException::withMessages([
                    'name' => 'La désignation du produit ne peut pas être vide.',
                ]);
            }

            $product->name = trim($product->name);
            $product->brand = is_string($product->brand) ? trim($product->brand) : $product->brand;
        });
    }
}
