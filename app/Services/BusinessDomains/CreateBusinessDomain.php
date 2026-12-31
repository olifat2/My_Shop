<?php

namespace App\Services\BusinessDomains;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CreateBusinessDomain
{
    /** @param array<string, mixed> $attributes
     * @return array{domain: BusinessDomain, version: BusinessDomainVersion}
     */
    public function handle(array $attributes): array
    {
        $input = [
            'code' => trim((string) ($attributes['code'] ?? '')),
            'name' => trim((string) ($attributes['name'] ?? '')),
            'description' => isset($attributes['description']) ? trim((string) $attributes['description']) : null,
            'version' => trim((string) ($attributes['version'] ?? '1.0.0')),
            'release_notes' => isset($attributes['release_notes']) ? trim((string) $attributes['release_notes']) : null,
        ];

        $validated = Validator::make($input, [
            'code' => ['required', 'string', 'max:50', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', 'unique:business_domains,code'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'version' => ['required', 'string', 'max:30'],
            'release_notes' => ['nullable', 'string'],
        ])->validate();

        if ($validated['name'] === '' || $validated['version'] === '') {
            throw ValidationException::withMessages([
                'name' => 'Le nom du domaine et le numéro de sa première version sont obligatoires.',
            ]);
        }

        $validated['description'] = $validated['description'] !== '' ? $validated['description'] : null;
        $validated['release_notes'] = $validated['release_notes'] !== '' ? $validated['release_notes'] : null;

        return DB::transaction(function () use ($validated): array {
            $domain = BusinessDomain::query()->create([
                'code' => $validated['code'],
                'name' => $validated['name'],
                'description' => $validated['description'],
                'is_active' => true,
            ]);

            $version = $domain->versions()->create([
                'version' => $validated['version'],
                'status' => BusinessDomainVersion::STATUS_DRAFT,
                'is_default_for_new_stores' => false,
                'release_notes' => $validated['release_notes'],
                'published_at' => null,
            ]);

            return ['domain' => $domain->refresh(), 'version' => $version->refresh()];
        }, 3);
    }
}
