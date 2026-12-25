<?php

namespace App\Services\BusinessDomains;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class DeprecateBusinessDomainVersion
{
    public function handle(BusinessDomainVersion $version, string $reason): BusinessDomainVersion
    {
        $validated = Validator::make([
            'reason' => trim($reason),
        ], [
            'reason' => ['required', 'string', 'max:2000'],
        ])->validate();

        return DB::transaction(function () use ($version, $validated): BusinessDomainVersion {
            $domain = BusinessDomain::query()
                ->whereKey($version->business_domain_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedVersion = BusinessDomainVersion::query()
                ->where('business_domain_id', $domain->id)
                ->whereKey($version->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedVersion->status !== BusinessDomainVersion::STATUS_PUBLISHED) {
                throw ValidationException::withMessages([
                    'status' => 'Seule une version publiée peut être dépréciée.',
                ]);
            }

            if ($lockedVersion->is_default_for_new_stores && $domain->is_active) {
                throw ValidationException::withMessages([
                    'is_default_for_new_stores' => 'Cette version est encore la version par défaut. Publiez une autre version puis définissez-la par défaut avant de déprécier celle-ci.',
                ]);
            }

            $hasAnotherPublishedVersion = BusinessDomainVersion::query()
                ->where('business_domain_id', $domain->id)
                ->where('status', BusinessDomainVersion::STATUS_PUBLISHED)
                ->where('id', '<>', $lockedVersion->getKey())
                ->exists();

            if ($domain->is_active && ! $hasAnotherPublishedVersion) {
                throw ValidationException::withMessages([
                    'version' => 'Impossible de déprécier la dernière version publiée d’un domaine actif. Publiez une version de remplacement ou désactivez d’abord le domaine.',
                ]);
            }

            $lockedVersion->markDepreciationAsValidated();
            $lockedVersion->status = BusinessDomainVersion::STATUS_DEPRECATED;
            $lockedVersion->is_default_for_new_stores = false;
            $lockedVersion->deprecation_reason = $validated['reason'];
            $lockedVersion->deprecated_at = now();
            $lockedVersion->save();

            return $lockedVersion->fresh()->loadCount('stores');
        }, 3);
    }
}
