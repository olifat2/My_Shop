<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'product_variant_id',
    'store_id',
    'business_domain_version_id',
    'component_label',
    'quantity',
    'measure_value',
    'measure_unit_code',
    'sort_order',
    'notes',
])]

class ProductVariantComponent extends Model
{
    protected $attributes = [
        'quantity' => 1,
        'sort_order' => 0,
    ];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'measure_value' => 'decimal:4',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ProductVariantComponent $component): void {
            if (! is_string($component->component_label) || trim($component->component_label) === '') {
                throw ValidationException::withMessages([
                    'component_label' => 'Le libellé du composant est obligatoire.',
                ]);
            }

            if ((int) $component->quantity < 1) {
                throw ValidationException::withMessages([
                    'quantity' => 'La quantité du composant doit être positive.',
                ]);
            }

            $hasValue = $component->measure_value !== null;
            $hasUnit = is_string($component->measure_unit_code) && trim($component->measure_unit_code) !== '';

            if ($hasValue !== $hasUnit || ($hasValue && (float) $component->measure_value <= 0)) {
                throw ValidationException::withMessages([
                    'measure_value' => 'La mesure et son unité doivent être renseignées ensemble avec une mesure positive.',
                ]);
            }

            $component->component_label = trim($component->component_label);
            if ($hasUnit) {
                $component->measure_unit_code = trim($component->measure_unit_code);
            }
        });
    }
}
