<?php

namespace App\Services\BusinessDomains;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PublishBusinessDomainVersion
{
    /**
     * Publish a draft version and optionally make it the default for new stores.
     * The old default is cleared in the same transaction before the new one is set.
     */
    public function handle(
        BusinessDomainVersion $version,
        bool $makeDefaultForNewStores = false
    ): BusinessDomainVersion {
        return DB::transaction(function () use ($version, $makeDefaultForNewStores): BusinessDomainVersion {
            $domain = BusinessDomain::query()
                ->whereKey($version->business_domain_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedVersion = BusinessDomainVersion::query()
                ->where('business_domain_id', $domain->id)
                ->whereKey($version->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedVersion->status !== BusinessDomainVersion::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => 'Seule une version en brouillon peut être publiée.',
                ]);
            }

            if ($makeDefaultForNewStores && ! $domain->is_active) {
                throw ValidationException::withMessages([
                    'business_domain_id' => 'Un domaine inactif ne peut pas recevoir de version par défaut.',
                ]);
            }

            if ($makeDefaultForNewStores) {
                BusinessDomainVersion::query()
                    ->where('business_domain_id', $domain->id)
                    ->where('is_default_for_new_stores', true)
                    ->update(['is_default_for_new_stores' => false]);
            }

            $lockedVersion->status = BusinessDomainVersion::STATUS_PUBLISHED;
            $lockedVersion->published_at = now();
            $lockedVersion->is_default_for_new_stores = $makeDefaultForNewStores;
            $lockedVersion->save();

            return $lockedVersion->fresh();
        });
    }
}
