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
    'product_id',
    'store_id',
    'business_domain_version_id',
    'sku',
    'label',
    'price',
    'is_default',
    'is_active',
])]
class ProductVariant extends Model
{
    protected $attributes = [
        'is_default' => false,
        'is_active' => true,
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function attributeValues(): HasMany
    {
        return $this->hasMany(VariantAttributeValue::class, 'product_variant_id');
    }

    public function components(): HasMany
    {
        return $this->hasMany(ProductVariantComponent::class, 'product_variant_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /** Images that illustrate this specific variant. */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'product_variant_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class, 'product_variant_id')
            ->where('is_primary', true);
    }

    /**
     * Resolve the variant's own primary image, falling back to the product's
     * general primary image when the variant has no dedicated cover.
     */
    public function coverImage(): ?ProductImage
    {
        return $this->primaryImage()->first()
            ?? $this->product()->first()?->primaryImage()->first();
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeDefault(Builder $query): void
    {
        $query->where('is_default', true);
    }

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ProductVariant $variant): void {
            if (! is_numeric($variant->price) || (float) $variant->price <= 0) {
                throw ValidationException::withMessages([
                    'price' => 'Le prix de vente doit être strictement positif.',
                ]);
            }

            if (preg_match('/^\d+(?:\.\d{1,2})?$/D', (string) $variant->price) !== 1) {
                throw ValidationException::withMessages([
                    'price' => 'Le prix de vente ne peut pas comporter plus de deux décimales.',
                ]);
            }

            if ($variant->sku !== null) {
                $variant->sku = trim((string) $variant->sku);

                if ($variant->sku === '') {
                    throw ValidationException::withMessages([
                        'sku' => 'Une référence SKU renseignée ne peut pas être vide.',
                    ]);
                }
            }

            if ($variant->label !== null) {
                $variant->label = trim((string) $variant->label);

                if ($variant->label === '') {
                    throw ValidationException::withMessages([
                        'label' => 'Un libellé renseigné ne peut pas être vide.',
                    ]);
                }
            }
        });
    }
}
