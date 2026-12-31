<?php

namespace App\Services\BusinessDomains;

use App\Models\BusinessDomain;
use Illuminate\Support\Facades\DB;

class SetBusinessDomainActiveStatus
{
    public function handle(BusinessDomain $domain, bool $active): BusinessDomain
    {
        return DB::transaction(function () use ($domain, $active): BusinessDomain {
            $lockedDomain = BusinessDomain::query()->lockForUpdate()->findOrFail($domain->getKey());
            if ($lockedDomain->is_active !== $active) {
                $lockedDomain->is_active = $active;
                $lockedDomain->save();
            }

            return $lockedDomain->refresh()->load('defaultVersion');
        }, 3);
    }
}
