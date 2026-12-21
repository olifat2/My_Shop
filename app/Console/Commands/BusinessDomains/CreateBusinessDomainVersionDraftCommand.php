<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Services\BusinessDomains\CreateBusinessDomainVersionDraft;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class CreateBusinessDomainVersionDraftCommand extends Command
{
    protected $signature = 'myshop:domain:version:create
        {domain : Code technique du domaine (ex. haircare)}
        {version : Identifiant de la nouvelle version (ex. 1.1.0)}
        {--from= : Version publiée à utiliser comme base (ex. 1.0.0)}
        {--notes= : Notes de préparation de la nouvelle version}
        {--yes : Confirmer sans demander d\'approbation interactive}';

    protected $description = 'Créer un brouillon en recopiant une version publiée du domaine';

    public function handle(CreateBusinessDomainVersionDraft $creator): int
    {
        $domain = BusinessDomain::query()
            ->where('code', $this->argument('domain'))
            ->first();

        if ($domain === null) {
            $this->error('Aucun domaine ne possède le code indiqué.');

            return self::FAILURE;
        }

        $sourceVersionNumber = $this->option('from');

        if (! is_string($sourceVersionNumber) || trim($sourceVersionNumber) === '') {
            if (! $this->input->isInteractive()) {
                $this->error('Indique une version source avec --from en mode non interactif.');

                return self::FAILURE;
            }

            $publishedVersions = $domain->versions()
                ->where('status', BusinessDomainVersion::STATUS_PUBLISHED)
                ->orderBy('version')
                ->pluck('version')
                ->all();

            if ($publishedVersions === []) {
                $this->error('Ce domaine ne possède aucune version publiée à recopier.');

                return self::FAILURE;
            }

            $sourceVersionNumber = $this->choice(
                'Choisis la version publiée à utiliser comme base',
                $publishedVersions,
            );
        }

        $sourceVersion = $domain->versions()
            ->where('version', trim($sourceVersionNumber))
            ->where('status', BusinessDomainVersion::STATUS_PUBLISHED)
            ->first();

        if ($sourceVersion === null) {
            $this->error('La version source indiquée est introuvable ou n’est pas publiée dans ce domaine.');

            return self::FAILURE;
        }

        if (! $this->option('yes')) {
            if (! $this->input->isInteractive()) {
                $this->error('Confirme la création avec --yes en mode non interactif.');

                return self::FAILURE;
            }

            if (! $this->confirm(
                "Créer le brouillon {$domain->code} {$this->argument('version')} à partir de {$sourceVersion->version} ?",
                false,
            )) {
                $this->comment('Création annulée.');

                return self::SUCCESS;
            }
        }

        try {
            $draft = $creator->handle(
                $domain,
                (string) $this->argument('version'),
                $sourceVersion,
                is_string($this->option('notes')) ? $this->option('notes') : null,
            );
        } catch (ValidationException $exception) {
            $this->error('Impossible de créer le brouillon.');

            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->line(' - '.$message);
                }
            }

            return self::FAILURE;
        }

        $draft->loadCount([
            'categoryTemplates',
            'attributeTemplates',
            'categoryAttributeTemplates',
        ]);

        $this->info("Le brouillon {$domain->code} {$draft->version} a été créé à partir de {$sourceVersion->version}.");
        $this->table(
            ['Élément recopié', 'Nombre'],
            [
                ['Catégories', $draft->category_templates_count],
                ['Caractéristiques', $draft->attribute_templates_count],
                ['Associations', $draft->category_attribute_templates_count],
            ],
        );
        $this->comment('Le brouillon peut maintenant être modifié sans affecter la version publiée.');

        return self::SUCCESS;
    }
}
