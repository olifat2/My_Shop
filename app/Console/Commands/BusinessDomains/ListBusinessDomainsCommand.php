<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use Illuminate\Console\Command;

class ListBusinessDomainsCommand extends Command
{
    protected $signature = 'myshop:domains';

    protected $description = 'Lister les domaines métier et leur disponibilité pour les nouvelles boutiques';

    public function handle(): int
    {
        $domains = BusinessDomain::query()
            ->with([
                'defaultVersion:id,business_domain_id,version,status',
                'versions' => fn ($query) => $query->select('id', 'business_domain_id', 'version', 'status', 'is_default_for_new_stores'),
            ])
            ->orderBy('code')
            ->get();

        if ($domains->isEmpty()) {
            $this->info('Aucun domaine métier n’est enregistré.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Code', 'Nom', 'État', 'Versions', 'Publiées', 'Brouillons', 'Dépréciées', 'Par défaut', 'Nouvelles boutiques'],
            $domains->map(function (BusinessDomain $domain): array {
                $published = $domain->versions->where('status', BusinessDomainVersion::STATUS_PUBLISHED)->count();
                $drafts = $domain->versions->where('status', BusinessDomainVersion::STATUS_DRAFT)->count();
                $deprecated = $domain->versions->where('status', BusinessDomainVersion::STATUS_DEPRECATED)->count();
                $defaultVersion = $domain->defaultVersion;
                $canProvision = $domain->is_active && $defaultVersion !== null
                    && $defaultVersion->status === BusinessDomainVersion::STATUS_PUBLISHED;

                return [
                    $domain->id, $domain->code, $domain->name,
                    $domain->is_active ? 'Actif' : 'Inactif',
                    $domain->versions->count(), $published, $drafts, $deprecated,
                    $defaultVersion?->version ?? '—', $canProvision ? 'Disponible' : 'Indisponible',
                ];
            })->all(),
        );

        $activeCount = $domains->where('is_active', true)->count();
        $this->newLine();
        $this->info(sprintf('%d domaine(s) : %d actif(s), %d inactif(s).', $domains->count(), $activeCount, $domains->count() - $activeCount));

        return self::SUCCESS;
    }
}
