<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Services\BusinessDomains\SaveDraftCategoryAttributeAssignment;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class UnassignBusinessDomainAttributeCommand extends Command
{
    protected $signature = 'myshop:domain:assignment:unassign
        {domain : Code technique du domaine}
        {version : Numéro de version en brouillon}
        {assignment : Identifiant de l’association}
        {--yes : Confirmer sans demander d’approbation interactive}';

    protected $description = 'Retirer une association catégorie-caractéristique d’un brouillon';

    public function handle(SaveDraftCategoryAttributeAssignment $assignments): int
    {
        $domain = BusinessDomain::query()->where('code', $this->argument('domain'))->first();
        if ($domain === null) {
            $this->error('Aucun domaine ne possède le code indiqué.');

            return self::FAILURE;
        }

        $version = $domain->versions()->where('version', $this->argument('version'))->first();
        if ($version === null) {
            $this->error('Cette version n’existe pas dans le domaine indiqué.');

            return self::FAILURE;
        }

        if ($version->status !== BusinessDomainVersion::STATUS_DRAFT) {
            $this->error('Une association ne peut être retirée que dans une version en brouillon.');

            return self::FAILURE;
        }

        $assignment = CategoryAttributeTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->with(['categoryTemplate', 'attributeTemplate'])
            ->find($this->argument('assignment'));

        if ($assignment === null) {
            $this->error('Cette association n’appartient pas à la version indiquée.');

            return self::FAILURE;
        }

        $description = sprintf(
            'Retirer l’association #%d : « %s » ← « %s » ?',
            $assignment->id,
            $assignment->categoryTemplate?->name ?? 'Catégorie inconnue',
            $assignment->attributeTemplate?->name ?? 'Caractéristique inconnue',
        );

        if (! $this->option('yes')) {
            if (! $this->input->isInteractive()) {
                $this->error('Confirme l’opération avec --yes en mode non interactif.');

                return self::FAILURE;
            }
            if (! $this->confirm($description, false)) {
                $this->comment('Opération annulée.');

                return self::SUCCESS;
            }
        }

        try {
            $assignments->unassign($assignment);
        } catch (ValidationException $exception) {
            $this->error('L’association n’a pas été retirée.');
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->line(' - '.$message);
                }
            }

            return self::FAILURE;
        }

        $this->info(sprintf('Association #%d retirée du brouillon.', $assignment->id));
        $this->comment('La catégorie et la caractéristique elles-mêmes sont conservées.');
        $this->warn('Le retrait supprime physiquement la ligne d’association ; il ne s’agit pas d’une désactivation historique.');

        return self::SUCCESS;
    }
}
