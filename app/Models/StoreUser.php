<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'store_id',
    'user_id',
    'role',
    'is_active',
])]

class StoreUser extends Model
{
    public const ROLE_MANAGER = 'manager';

    public const ROLES = [self::ROLE_MANAGER];

    protected $attributes = [
        'role' => self::ROLE_MANAGER,
        'is_active' => true,
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (StoreUser $membership): void {
            if (! in_array($membership->role, self::ROLES, true)) {
                throw ValidationException::withMessages([
                    'role' => 'Le rôle autorisé pour cette version est manager.',
                ]);
            }
        });

        static::updating(function (StoreUser $membership): void {
            if ($membership->isDirty(['store_id', 'user_id', 'role', 'is_active'])) {
                throw ValidationException::withMessages([
                    'membership' => 'Le rôle et l’état de l’unique gérante ne sont pas modifiables dans le parcours V1.',
                ]);
            }
        });

        static::deleting(function (StoreUser $membership): void {
            throw ValidationException::withMessages([
                'membership' => 'Le retrait de l’unique gérante n’est pas disponible dans le parcours V1.',
            ]);
        });
    }
}
