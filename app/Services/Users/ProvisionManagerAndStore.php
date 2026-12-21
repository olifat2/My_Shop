<?php

namespace App\Services\Users;

use App\Models\BusinessDomainVersion;
use App\Models\Store;
use App\Models\User;
use App\Services\Stores\CreateStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProvisionManagerAndStore
{
    public function __construct(
        private readonly CreateStore $createStore,
    ) {}

    /**
     * Create a new user and their first store as one atomic operation.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{user: User, store: Store}
     */
    public function handle(array $attributes): array
    {
        $validated = Validator::make($attributes, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:12'],
            'business_domain_version_id' => ['required', 'integer', 'min:1'],
            'store_name' => ['required', 'string', 'max:150'],
            'store_slug' => ['required', 'string', 'max:160'],
            'store_description' => ['nullable', 'string'],
            'currency_code' => ['required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
        ])->validate();

        $validated['name'] = trim($validated['name']);
        $validated['email'] = Str::lower(trim($validated['email']));
        $validated['store_name'] = trim($validated['store_name']);
        $validated['store_slug'] = Str::slug(trim($validated['store_slug']));

        if ($validated['name'] === '' || $validated['store_name'] === '' || $validated['store_slug'] === '') {
            throw ValidationException::withMessages([
                'store_slug' => 'Le nom du gérant, celui de la boutique et son identifiant URL sont obligatoires.',
            ]);
        }

        $validated['store_description'] = isset($validated['store_description'])
            ? trim($validated['store_description'])
            : null;

        return DB::transaction(function () use ($validated): array {
            $emailAlreadyExists = User::query()
                ->whereRaw('LOWER(email) = ?', [$validated['email']])
                ->exists();

            if ($emailAlreadyExists) {
                throw ValidationException::withMessages([
                    'email' => 'Un compte utilisateur existe déjà avec cette adresse e-mail.',
                ]);
            }

            $version = BusinessDomainVersion::query()
                ->whereKey($validated['business_domain_version_id'])
                ->where('status', BusinessDomainVersion::STATUS_PUBLISHED)
                ->where('is_default_for_new_stores', true)
                ->whereHas('domain', function ($query): void {
                    $query->where('is_active', true);
                })
                ->lockForUpdate()
                ->first();

            if ($version === null) {
                throw ValidationException::withMessages([
                    'business_domain_version_id' => 'Choisis une version publiée et désignée par défaut '.
                        'pour les nouvelles boutiques, associée à un domaine actif.',
                ]);
            }

            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);

            $store = $this->createStore->handle($user, [
                'business_domain_version_id' => $version->id,
                'name' => $validated['store_name'],
                'slug' => $validated['store_slug'],
                'description' => $validated['store_description'],
                'currency_code' => $validated['currency_code'],
            ]);

            return [
                'user' => $user,
                'store' => $store,
            ];
        }, 3);
    }
}
