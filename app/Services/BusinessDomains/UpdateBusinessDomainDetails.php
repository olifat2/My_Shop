<?php

namespace App\Services\BusinessDomains;

use App\Models\BusinessDomain;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class UpdateBusinessDomainDetails
{
    /** @param array<string, mixed> $changes */
    public function handle(BusinessDomain $domain, array $changes): BusinessDomain
    {
        if ($changes === []) {
            throw ValidationException::withMessages(['domain' => 'Aucune modification n’a été fournie.']);
        }

        if (array_key_exists('name', $changes)) {
            $changes['name'] = trim((string) $changes['name']);
        }
        if (array_key_exists('description', $changes) && $changes['description'] !== null) {
            $changes['description'] = trim((string) $changes['description']);
            if ($changes['description'] === '') {
                $changes['description'] = null;
            }
        }

        $validated = Validator::make($changes, [
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
        ])->validate();

        return DB::transaction(function () use ($domain, $validated): BusinessDomain {
            $lockedDomain = BusinessDomain::query()->lockForUpdate()->findOrFail($domain->getKey());
            $lockedDomain->fill($validated);
            $lockedDomain->save();

            return $lockedDomain->refresh();
        }, 3);
    }
}
