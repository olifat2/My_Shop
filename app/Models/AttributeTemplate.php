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
    'code',
    'name',
    'description',
    'data_type',
    'unit_code',
    'options',
    'is_active',
])]

class AttributeTemplate extends Model
{
    public const TYPE_TEXT = 'text';

    public const TYPE_INTEGER = 'integer';

    public const TYPE_DECIMAL = 'decimal';

    public const TYPE_BOOLEAN = 'boolean';

    public const TYPE_SINGLE_SELECT = 'single_select';

    public const TYPE_MULTI_SELECT = 'multi_select';

    public const TYPE_MEASUREMENT = 'measurement';

    public const TYPES = [
        self::TYPE_TEXT,
        self::TYPE_INTEGER,
        self::TYPE_DECIMAL,
        self::TYPE_BOOLEAN,
        self::TYPE_SINGLE_SELECT,
        self::TYPE_MULTI_SELECT,
        self::TYPE_MEASUREMENT,
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    public function domainVersion(): BelongsTo
    {
        return $this->belongsTo(BusinessDomainVersion::class, 'business_domain_version_id');
    }

    public function categoryAssignments(): HasMany
    {
        return $this->hasMany(CategoryAttributeTemplate::class, 'attribute_template_id')
            ->orderBy('sort_order');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(
            CategoryTemplate::class,
            'category_attribute_templates',
            'attribute_template_id',
            'category_template_id'
        )->withPivot([
            'business_domain_version_id',
            'value_scope',
            'is_required',
            'sort_order',
        ])->withTimestamps()->orderByPivot('sort_order');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function isChoiceType(): bool
    {
        return in_array($this->data_type, [self::TYPE_SINGLE_SELECT, self::TYPE_MULTI_SELECT], true);
    }

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (AttributeTemplate $attribute): void {
            if (! in_array($attribute->data_type, self::TYPES, true)) {
                throw ValidationException::withMessages([
                    'data_type' => 'Le type de donnée de la caractéristique est invalide.',
                ]);
            }

            if ($attribute->data_type == self::TYPE_MEASUREMENT) {
                if (! is_string($attribute->unit_code) || trim($attribute->unit_code) === '') {
                    throw ValidationException::withMessages([
                        'unit_code' => 'Une unité est obligatoire pour une caractéristique de mesure.',
                    ]);
                }
            } elseif ($attribute->unit_code !== null) {
                throw ValidationException::withMessages([
                    'unit_code' => 'Une unité ne peut être définie que pour une caractéristique de mesure.',
                ]);
            }

            if ($attribute->isChoiceType()) {
                self::validateOptions($attribute->options);
            } elseif ($attribute->options !== null) {
                throw ValidationException::withMessages([
                    'options' => 'Les options ne sont autorisées que pour les listes de choix.',
                ]);
            }

            $version = $attribute->domainVersion()->first();

            if ($version !== null && $version->status !== BusinessDomainVersion::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'business_domain_version_id' => 'Les caractéristiques d\'une version publiée ou dépréciée sont immuables.',
                ]);
            }
        });
    }

    private static function validateOptions(mixed $options): void
    {
        if (! is_array($options) || $options === []) {
            throw ValidationException::withMessages([
                'options' => 'Une liste de choix doit contenir au moins une option.',
            ]);
        }

        $values = [];

        foreach ($options as $option) {
            if (! is_array($option)
                || ! isset($option['value'], $option['label'])
                || ! is_string($option['value'])
                || trim($option['value']) === ''
                || ! is_string($option['label'])
                || trim($option['label']) === '') {
                throw ValidationException::withMessages([
                    'options' => 'Chaque option doit contenir un code et un libellé non vides.',
                ]);
            }

            if (in_array($option['value'], $values, true)) {
                throw ValidationException::withMessages([
                    'options' => 'Les codes des options doivent être uniques.',
                ]);
            }

            $values[] = $option['value'];
        }
    }
}
