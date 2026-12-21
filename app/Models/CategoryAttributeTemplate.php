<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'business_domain_version_id',
    'category_template_id',
    'attribute_template_id',
    'value_scope',
    'is_required',
    'sort_order',
])]

class CategoryAttributeTemplate extends Model
{
    public const SCOPE_PRODUCT = 'product';

    public const SCOPE_VARIANT = 'variant';

    protected $attributes = [
        'value_scope' => self::SCOPE_PRODUCT,
        'is_required' => false,
        'sort_order' => 0,
    ];

    public function domainVersion(): BelongsTo
    {
        return $this->belongsTo(BusinessDomainVersion::class, 'business_domain_version_id');
    }

    public function categoryTemplate(): BelongsTo
    {
        return $this->belongsTo(CategoryTemplate::class, 'category_template_id');
    }

    public function attributeTemplate(): BelongsTo
    {
        return $this->belongsTo(AttributeTemplate::class, 'attribute_template_id');
    }

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (CategoryAttributeTemplate $assignment): void {
            if (! in_array($assignment->value_scope, [self::SCOPE_PRODUCT, self::SCOPE_VARIANT], true)) {
                throw ValidationException::withMessages([
                    'value_scope' => 'Le niveau d’application doit être product ou variant.',
                ]);
            }

            $version = $assignment->domainVersion()->first();

            if ($version !== null && $version->status !== BusinessDomainVersion::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'business_domain_version_id' => 'Les associations d\'une version publiée ou dépréciée sont immuables.',
                ]);
            }

            $category = $assignment->categoryTemplate()->first();
            $attribute = $assignment->attributeTemplate()->first();

            if ($category !== null && ! $category->is_assignable) {
                throw ValidationException::withMessages([
                    'category_template_id' => 'Une caractéristique ne peut être associée qu\'à une catégorie finale sélectionnable.',
                ]);
            }

            if ($category !== null && $attribute !== null
                 && (int) $category->business_domain_version_id !== (int) $attribute->business_domain_version_id) {
                throw ValidationException::withMessages([
                    'attribute_template_id' => 'La catégorie et la caractéristique doivent appartenir à la même version du domaine.',
                ]);
            }

            if ($category !== null && $version !== null
                && (int) $category->business_domain_version_id !== (int) $version->id) {
                throw ValidationException::withMessages([
                    'category_template_id' => 'La catégorie doit appartenir à la version indiquée.',
                ]);
            }

            if ($attribute !== null && $version !== null
                && (int) $attribute->business_domain_version_id !== (int) $version->id) {
                throw ValidationException::withMessages([
                    'attribute_template_id' => 'La caractéristique doit appartenir à la version indiquée.',
                ]);
            }
        });
    }
}
