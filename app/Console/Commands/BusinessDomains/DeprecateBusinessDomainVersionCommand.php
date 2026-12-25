<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Services\BusinessDomains\DeprecateBusinessDomainVersion;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class DeprecateBusinessDomainVersionCommand extends Command
{
    protected $signature = 'myshop:domain:deprecate
        {domain : Code technique du domaine (ex. haircare)}
        {version : Numéro de version publiée (ex. 1.0.0)}
        {--reason= : Motif obligatoire de la dépréciation}
        {--yes : Confirmer sans demander d’approbation interactive}';

    protected $description = 'Déprécier une version publiée qui n’est plus destinée aux nouvelles boutiques';

    public function handle(DeprecateBusinessDomainVersion $deprecator): int
    {
        $domainCode = trim((string) $this->argument('domain'));
        $domain = BusinessDomain::query()->where('code', $domainCode)->first();

        if ($domain === null) {
            $this->error("Aucun domaine ne possède le code « {$domainCode} ».");

            return self::FAILURE;
        }

        $versionNumber = trim((string) $this->argument('version'));
        $version = $domain->versions()->where('version', $versionNumber)->first();

        if ($version === null) {
            $this->error("La version {$versionNumber} n’existe pas dans le domaine {$domain->code}.");

            return self::FAILURE;
        }

        if ($version->status !== BusinessDomainVersion::STATUS_PUBLISHED) {
            $this->error('Seule une version publiée peut être dépréciée.');

            return self::FAILURE;
        }

        $reason = trim((string) ($this->option('reason') ?? ''));

        if ($reason === '') {
            if (! $this->input->isInteractive()) {
                $this->error('Le motif est obligatoire. Fournis-le avec --reason="Motif de dépréciation".');

                return self::FAILURE;
            }

            $reason = trim((string) $this->ask('Motif de dépréciation'));

            if ($reason === '') {
                $this->error('Le motif de dépréciation ne peut pas être vide.');

                return self::FAILURE;
            }
        }

        $storeCount = $version->stores()->count();

        if ($version->is_default_for_new_stores && $domain->is_active) {
            $this->error('Cette version est encore la version par défaut. Définis d’abord une autre version publiée par défaut avec myshop:domain:set-default.');

            return self::FAILURE;
        }

        if ($storeCount > 0) {
            $this->warn(sprintf(
                '%d boutique(s) utilisent déjà cette version. Elles resteront rattachées à celle-ci ; aucune migration automatique ne sera effectuée.',
                $storeCount,
            ));
        }

        if (! $this->option('yes')) {
            if (! $this->input->isInteractive()) {
                $this->error('Confirme l’opération avec --yes en mode non interactif.');

                return self::FAILURE;
            }

            if (! $this->confirm(
                "Déprécier {$domain->code} version {$version->version} ? Cette action est irréversible.",
                false,
            )) {
                $this->comment('Dépréciation annulée.');

                return self::SUCCESS;
            }
        }

        try {
            $deprecated = $deprecator->handle($version, $reason);
        } catch (ValidationException $exception) {
            $this->error('La version n’a pas été dépréciée.');

            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->line(' - '.$message);
                }
            }

            return self::FAILURE;
        }

        $this->info("La version {$domain->code} {$deprecated->version} est maintenant dépréciée.");
        $this->line('Date : '.$deprecated->deprecated_at?->format('d/m/Y H:i'));
        $this->line('Motif : '.$deprecated->deprecation_reason);
        $this->line('Boutiques déjà rattachées : '.(int) $deprecated->stores_count);
        $this->comment('Les boutiques existantes conservent cette version. Elle ne peut plus être attribuée à de nouvelles boutiques.');

        return self::SUCCESS;
    }
}
