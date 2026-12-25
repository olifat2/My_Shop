<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ListBusinessDomainVersionsCommand extends Command
{
    protected $signature = 'myshop:domain:versions
        {domain? : Code technique du domaine (ex. haircare)}';

    protected $description = 'Lister les versions des domaines métier et leur état actuel';

    public function handle(): int
    {
        $domainCode = $this->argument('domain');
        $domain = null;

        if (is_string($domainCode) && trim($domainCode) !== '') {
            $domain = BusinessDomain::query()
                ->where('code', trim($domainCode))
                ->first();

            if ($domain === null) {
                $this->error(sprintf('Aucun domaine ne possède le code « %s ».', $domainCode));

                return self::FAILURE;
            }
        }

        $versionsQuery = BusinessDomainVersion::query()
            ->with('domain:id,code,name,is_active')
            ->withCount('stores');

        if ($domain !== null) {
            $versionsQuery->where('business_domain_id', $domain->id);
        }

        $versions = $versionsQuery
            ->orderBy('business_domain_id')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        if ($versions->isEmpty()) {
            $message = $domain === null
                ? 'Aucune version de domaine métier n’est enregistrée.'
                : sprintf('Aucune version n’est enregistrée pour le domaine « %s ».', $domain->code);

            $this->info($message);

            return self::SUCCESS;
        }

        $rows = $versions->map(function (BusinessDomainVersion $version): array {
            $status = match ($version->status) {
                BusinessDomainVersion::STATUS_DRAFT => 'Brouillon',
                BusinessDomainVersion::STATUS_PUBLISHED => 'Publiée',
                BusinessDomainVersion::STATUS_DEPRECATED => 'Dépréciée',
                default => 'Inconnu ('.$version->status.')',
            };

            return [
                sprintf('%s (%s)', $version->domain->name, $version->domain->code),
                $version->domain->is_active ? 'Actif' : 'Inactif',
                $version->version,
                $status,
                $version->is_default_for_new_stores ? 'Oui' : 'Non',
                $version->published_at?->format('d/m/Y H:i') ?? '—',
                $version->deprecated_at?->format('d/m/Y H:i') ?? '—',
                $version->deprecation_reason !== null ? Str::limit($version->deprecation_reason, 70) : '—',
                (string) $version->stores_count,
            ];
        })->all();

        $this->table(
            [
                'Domaine',
                'État du domaine',
                'Version',
                'Statut de la version',
                'Par défaut',
                'Publiée le',
                'Dépréciée le',
                'Motif de dépréciation',
                'Boutiques liées',
            ],
            $rows,
        );

        $counts = $versions->countBy('status');

        $this->newLine();
        $this->info(sprintf(
            '%d version(s) : %d publiée(s), %d brouillon(s), %d dépréciée(s).',
            $versions->count(),
            (int) ($counts[BusinessDomainVersion::STATUS_PUBLISHED] ?? 0),
            (int) ($counts[BusinessDomainVersion::STATUS_DRAFT] ?? 0),
            (int) ($counts[BusinessDomainVersion::STATUS_DEPRECATED] ?? 0),
        ));

        if ($domain !== null && ! $domain->is_active) {
            $this->warn('Ce domaine est inactif : aucune nouvelle boutique ne peut être créée à partir de ses versions.');
        }

        return self::SUCCESS;
    }
}
