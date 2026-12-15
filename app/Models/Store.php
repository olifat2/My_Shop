<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'business_domain_version_id',
    'name',
    'slug',
    'description',
    'is_active',
])]

class Store extends Model
{
    protected $attributes = [
        'is_active' => true,
        'currency_code' => 'XOF',
    ];

    public function domainVersion(): BelongsTo
    {
        return $this->belongsTo(BusinessDomainVersion::class, 'business_domain_version_id');
    }

    public function storeUsers(): HasMany
    {
        return $this->hasMany(StoreUser::class, 'store_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'store_users', 'store_id', 'user_id')
            ->withPivot(['id', 'role', 'is_active'])
            ->withTimestamps();
    }

    public function managerMembership(): HasOne
    {
        return $this->hasOne(StoreUser::class, 'store_id')
            ->where('role', StoreUser::ROLE_MANAGER)
            ->where('is_active', true);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(StoreCategory::class, 'store_id')
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Store $store): void {
            if ($store->isDirty('business_domain_version_id')) {
                throw ValidationException::withMessages([
                    'business_domain_version_id' => 'La version de domaine d\'une boutique ne peut pas être changée par une modification ordinaire.',
                ]);
            }
        });
    }
}
