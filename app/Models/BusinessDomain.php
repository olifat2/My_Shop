<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['code', 'name', 'description', 'is_active'])]

class BusinessDomain extends Model
{
    public function versions(): HasMany
    {
        return $this->hasMany(BusinessDomainVersion::class);
    }

    public function defaultVersion(): HasOne
    {
        return $this->hasOne(BusinessDomainVersion::class)
            ->where('is_default_for_new_stores', true);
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
        static::updating(function (BusinessDomain $domain): void {
            if ($domain->isDirty('code')) {
                throw ValidationException::withMessages([
                    'code' => 'Le code technique d’un domaine ne peut pas être modifié après sa création.',
                ]);
            }
        });
    }
}
