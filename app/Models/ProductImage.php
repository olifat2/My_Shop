<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'product_id',
    'product_variant_id',
    'store_id',
    'business_domain_version_id',
    'disk',
    'path',
    'original_filename',
    'mime_type',
    'size_bytes',
    'width',
    'height',
    'alt_text',
    'sort_order',
    'is_primary',
])]
class ProductImage extends Model
{
    public const DISK_LOCAL = 'local';

    public const MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    protected $attributes = [
        'disk' => self::DISK_LOCAL,
        'sort_order' => 0,
        'is_primary' => false,
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function scopeForProduct(Builder $query, int $productId): void
    {
        $query->where('product_id', $productId);
    }

    public function scopePrimary(Builder $query): void
    {
        $query->where('is_primary', true);
    }

    public function scopeGeneral(Builder $query): void
    {
        $query->whereNull('product_variant_id');
    }

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'sort_order' => 'integer',
            'is_primary' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ProductImage $image): void {
            if (! in_array($image->mime_type, self::MIME_TYPES, true)) {
                throw ValidationException::withMessages([
                    'file' => 'Le format de l’image n’est pas autorisé.',
                ]);
            }

            if (! is_string($image->disk) || trim($image->disk) === '') {
                throw ValidationException::withMessages([
                    'disk' => 'Le disque de stockage est obligatoire.',
                ]);
            }

            if (! is_string($image->path) || trim($image->path) === '') {
                throw ValidationException::withMessages([
                    'path' => 'Le chemin du fichier est obligatoire.',
                ]);
            }

            if ((int) $image->size_bytes < 1) {
                throw ValidationException::withMessages([
                    'size_bytes' => 'La taille du fichier doit être positive.',
                ]);
            }

            $hasWidth = $image->width !== null;
            $hasHeight = $image->height !== null;

            if ($hasWidth !== $hasHeight
                || ($hasWidth && ((int) $image->width < 1 || (int) $image->height < 1))) {
                throw ValidationException::withMessages([
                    'width' => 'La largeur et la hauteur doivent être renseignées ensemble et être positives.',
                ]);
            }

            if ($image->alt_text !== null) {
                $image->alt_text = trim((string) $image->alt_text);

                if ($image->alt_text === '') {
                    throw ValidationException::withMessages([
                        'alt_text' => 'Le texte alternatif, lorsqu’il est renseigné, ne peut pas être vide.',
                    ]);
                }
            }
        });
    }
}
