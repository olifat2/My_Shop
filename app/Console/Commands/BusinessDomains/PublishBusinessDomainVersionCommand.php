<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use App\Services\BusinessDomains\ValidateBusinessDomainVersion;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class PublishBusinessDomainVersionCommand extends Command
{
    protected $signature = 'myshop:domain:publish
        {domain? : Code technique du domaine (ex. haircare)}
        {version? : Numéro de version (ex. 1.0.0)}
        {--default : Définir cette version par défaut pour les nouvelles boutiques}
        {--yes : Confirmer sans demander d\'approbation interactive}
    ';

    protected $description = 'Valider puis publier une version brouillon de domaine métier';

    /**
     * Execute the console command.
     */
    public function handle(
        ValidateBusinessDomainVersion $validator,
        PublishBusinessDomainVersion $publisher,
    ): int {
        $domain = $this->resolveDomain();

        if ($domain === null) {
            return self::FAILURE;
        }

        $versionNumber = $this->argument('version') ?? $this->chooseDraftVersion($domain);

        if ($versionNumber === null) {
            return self::FAILURE;
        }

        $version = $domain->versions()
            ->where('version', $versionNumber)
            ->first();

        if ($version === null) {
            $this->error("La version {$versionNumber} n'existe pas dans le domaine {$domain->code}.");

            return self::FAILURE;
        }

        if ($version->status !== BusinessDomainVersion::STATUS_DRAFT) {
            $this->error('Seule une version en brouillon peut être publiée.');

            return self::FAILURE;
        }

        $validation = $validator->handle($version);

        $this->displayValidationReport($validation->counts, $validation->warnings);

        if (! $validation->isValid) {
            $this->error('Publication refusée : la configuration ne respecte pas les règles du domaine.');

            foreach ($validation->errors as $error) {
                $this->line(' - '.$error);
            }

            return self::FAILURE;
        }

        if (! $this->option('yes')) {
            if (! $this->input->isInteractive()) {
                $this->error('Confirme l\'opération avec --yes en mode non interactif.');

                return self::FAILURE;
            }

            if (! $this->confirm(
                "Publier {$domain->code} version {$version->version} ?",
                false
            )) {
                $this->comment('Publication annulée.');

                return self::SUCCESS;
            }
        }

        try {
            $published = $publisher->handle($version, (bool) $this->option('default'));
        } catch (ValidationException $exception) {
            $this->displayValidationException($exception);

            return self::FAILURE;
        }

        $this->info("La version {$domain->code} {$published->version} est publiée.");

        if ($published->is_default_for_new_stores) {
            $this->info('Elle est également la version par défaut pour les nouvelles boutiques.');
        }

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
            ->whereHas('versions', function (Builder $query): void {
                $query->where('status', BusinessDomainVersion::STATUS_DRAFT);
            })
            ->orderBy('code')
            ->get();

        if ($domains->isEmpty()) {
            $this->error('Aucun domaine ne possède de version en brouillon à publier.');

            return null;
        }

        $domainCode = $this->choice(
            'Choisis le domaine métier',
            $domains->pluck('code')->all()
        );

        return $domains->firstWhere('code', $domainCode);
    }

    private function chooseDraftVersion(BusinessDomain $domain): ?string
    {
        if (! $this->input->isInteractive()) {
            $this->error('Indique le numéro de version en mode non interactif.');

            return null;
        }

        $versions = $domain->versions()
            ->where('status', BusinessDomainVersion::STATUS_DRAFT)
            ->orderBy('version')
            ->pluck('version')
            ->all();

        if ($versions === []) {
            $this->error("Le domaine {$domain->code} ne possède aucune version en brouillon.");

            return null;
        }

        return $this->choice('Choisis la version à publier', $versions);
    }

    /** @param array<string, int> $counts
     * @param  list<string>  $warnings
     */
    private function displayValidationReport(array $counts, array $warnings): void
    {
        $this->newLine();
        $this->info('Rapport de validation');
        $this->table(
            ['Élément', 'Nombre'],
            [
                ['Catégories', $counts['categories_total'] ?? 0],
                ['Catégories actives', $counts['categories_active'] ?? 0],
                ['Catégories sélectionnables', $counts['categories_selectable'] ?? 0],
                ['Caractéristiques actives', $counts['attributes_active'] ?? 0],
                ['Associations actives', $counts['assignments_active'] ?? 0],
            ]
        );

        foreach ($warnings as $warning) {
            $this->warn('Avertissement : '.$warning);
        }

        if ($warnings === []) {
            $this->info('Aucun avertissement.');
        }
    }

    private function displayValidationException(ValidationException $exception): void
    {
        $this->error('La publication a été refusée.');

        foreach ($exception->errors() as $messages) {
            foreach ($messages as $message) {
                $this->line(' - '.$message);
            }
        }
    }
}
