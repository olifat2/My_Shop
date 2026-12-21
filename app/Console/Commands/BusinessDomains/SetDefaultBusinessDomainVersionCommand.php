<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Services\BusinessDomains\SetDefaultBusinessDomainVersion;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class SetDefaultBusinessDomainVersionCommand extends Command
{
    protected $signature = 'myshop:domain:set-default
        {domain? : Code technique du domaine (ex. haircare)}
        {version? : Numéro de version déjà publiée (ex. 1.0.0)}
        {--yes : Confirmer sans demander d’approbation interactive}';

    protected $description = 'Définir une version déjà publiée comme référence des nouvelles boutiques.';

    public function handle(SetDefaultBusinessDomainVersion $setter): int
    {
        $domain = $this->resolveDomain();

        if ($domain === null) {
            return self::FAILURE;
        }

        $versionNumber = $this->argument('version') ?? $this->choosePublishedVersion($domain);

        if ($versionNumber === null) {
            return self::FAILURE;
        }

        $version = $domain->versions()
            ->where('version', $versionNumber)
            ->first();

        if ($version === null) {
            $this->error("La version {$versionNumber} n’existe pas dans le domaine {$domain->code}.");

            return self::FAILURE;
        }

        if ($version->status !== BusinessDomainVersion::STATUS_PUBLISHED) {
            $this->error('Seule une version déjà publiée peut devenir la version par défaut.');

            return self::FAILURE;
        }

        if ($version->is_default_for_new_stores) {
            $this->info("La version {$domain->code} {$version->version} est déjà la version par défaut.");

            return self::SUCCESS;
        }

        if (! $this->option('yes')) {
            if (! $this->input->isInteractive()) {
                $this->error('Confirme l’opération avec --yes en mode non interactif.');

                return self::FAILURE;
            }

            if (! $this->confirm(
                "Définir {$domain->code} version {$version->version} par défaut pour les nouvelles boutiques ?",
                false
            )) {
                $this->comment('Opération annulée.');

                return self::SUCCESS;
            }
        }

        try {
            $defaultVersion = $setter->handle($version);
        } catch (ValidationException $exception) {
            $this->error('Impossible de modifier la version par défaut.');

            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->line(' - '.$message);
                }
            }

            return self::FAILURE;
        }

        $this->info(
            "La version {$domain->code} {$defaultVersion->version} est maintenant la version par défaut."
        );

        return self::SUCCESS;
    }

    private function resolveDomain(): ?BusinessDomain
    {
        $domainCode = $this->argument('domain');

        if ($domainCode !== null) {
            $domain = BusinessDomain::query()->where('code', $domainCode)->first();

            if ($domain === null) {
                $this->error("Aucun domaine ne possède le code {$domainCode}.");
            }

            return $domain;
        }

        if (! $this->input->isInteractive()) {
            $this->error('Indique le code du domaine en mode non interactif.');

            return null;
        }

        $domains = BusinessDomain::query()
            ->where('is_active', true)
            ->whereHas('versions', function (Builder $query): void {
                $query->where('status', BusinessDomainVersion::STATUS_PUBLISHED);
            })
            ->orderBy('code')
            ->get();

        if ($domains->isEmpty()) {
            $this->error('Aucun domaine actif ne possède de version publiée.');

            return null;
        }

        $domainCode = $this->choice(
            'Choisis le domaine métier',
            $domains->pluck('code')->all()
        );

        return $domains->firstWhere('code', $domainCode);
    }

    private function choosePublishedVersion(BusinessDomain $domain): ?string
    {
        if (! $this->input->isInteractive()) {
            $this->error('Indique le numéro de version en mode non interactif.');

            return null;
        }

        $versions = $domain->versions()
            ->where('status', BusinessDomainVersion::STATUS_PUBLISHED)
            ->orderBy('version')
            ->pluck('version')
            ->all();

        if ($versions === []) {
            $this->error("Le domaine {$domain->code} ne possède aucune version publiée.");

            return null;
        }

        return $this->choice('Choisis la version à définir par défaut', $versions);
    }
}
