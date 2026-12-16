<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_variant_id',
    'store_id',
    'business_domain_version_id',
    'attribute_template_id',
    'value_text',
    'value_integer',
    'value_decimal',
    'value_boolean',
    'value_jsonb',
])]

class VariantAttributeValue extends Model
{
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function attributeTemplate(): BelongsTo
    {
        return $this->belongsTo(AttributeTemplate::class, 'attribute_template_id');
    }

    public function getTypedValue(): mixed
    {
        return match ($this->attributeTemplate?->data_type) {
            AttributeTemplate::TYPE_INTEGER => $this->value_integer,
            AttributeTemplate::TYPE_DECIMAL,
            AttributeTemplate::TYPE_MEASUREMENT => $this->value_decimal,
            AttributeTemplate::TYPE_BOOLEAN => $this->value_boolean,
            AttributeTemplate::TYPE_MULTI_SELECT => $this->value_jsonb,
            default => $this->value_text,
        };
    }

    protected function casts(): array
    {
        return [
            'value_integer' => 'integer',
            'value_decimal' => 'decimal:4',
            'value_boolean' => 'boolean',
            'value_jsonb' => 'array',
        ];
    }
}
