<?php

namespace App\Services\BusinessDomains;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SetDefaultBusinessDomainVersion
{
    /**
     * Promote an already published version for new stores.
     *
     * The domain lock serializes this operation with publication and other
     * default-version changes for the same domain.
     */
    public function handle(BusinessDomainVersion $version): BusinessDomainVersion
    {
        return DB::transaction(function () use ($version): BusinessDomainVersion {
            $domain = BusinessDomain::query()
                ->whereKey($version->business_domain_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedVersion = BusinessDomainVersion::query()
                ->where('business_domain_id', $domain->id)
                ->whereKey($version->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $domain->is_active) {
                throw ValidationException::withMessages([
                    'business_domain_id' => 'Un domaine inactif ne peut pas recevoir de version par défaut.',
                ]);
            }

            if ($lockedVersion->status !== BusinessDomainVersion::STATUS_PUBLISHED) {
                throw ValidationException::withMessages([
                    'status' => 'Seule une version déjà publiée peut devenir la version par défaut.',
                ]);
            }

            if ($lockedVersion->is_default_for_new_stores) {
                return $lockedVersion->fresh();
            }

            BusinessDomainVersion::query()
                ->where('business_domain_id', $domain->id)
                ->where('is_default_for_new_stores', true)
                ->update(['is_default_for_new_stores' => false]);

            $lockedVersion->is_default_for_new_stores = true;
            $lockedVersion->save();

            return $lockedVersion->fresh();
        }, 3);
    }
}
