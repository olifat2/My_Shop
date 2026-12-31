<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Services\BusinessDomains\SaveDraftAttributeTemplate;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class DeactivateBusinessDomainAttributeCommand extends Command
{
    protected $signature = 'myshop:domain:attribute:deactivate
        {domain : Code technique du domaine}
        {version : Numéro de version en brouillon}
        {attribute : Identifiant de la caractéristique}
        {--yes : Confirmer sans demander d’approbation interactive}';

    protected $description = 'Désactiver une caractéristique d’un brouillon sans la supprimer';

    public function handle(SaveDraftAttributeTemplate $attributes): int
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
            $this->error('Seule une version en brouillon peut être modifiée.');

            return self::FAILURE;
        }

        $attribute = $version->attributeTemplates()->whereKey($this->argument('attribute'))->first();
        if ($attribute === null) {
            $this->error('Cette caractéristique n’appartient pas à la version indiquée.');

            return self::FAILURE;
        }

        if (! $attribute->is_active) {
            $this->info(sprintf('La caractéristique %s (#%d) est déjà inactive.', $attribute->name, $attribute->id));

            return self::SUCCESS;
        }

        if (! $this->option('yes')) {
            if (! $this->input->isInteractive()) {
                $this->error('Confirme l’opération avec --yes en mode non interactif.');

                return self::FAILURE;
            }

            if (! $this->confirm(sprintf('Désactiver la caractéristique « %s » (#%d) ?', $attribute->name, $attribute->id), false)) {
                $this->comment('Opération annulée.');

                return self::SUCCESS;
            }
        }

        try {
            $updated = $attributes->deactivate($attribute);
        } catch (ValidationException $exception) {
            $this->error('La caractéristique n’a pas été désactivée.');
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->line(' - '.$message);
                }
            }

            return self::FAILURE;
        }

        $this->info(sprintf('Caractéristique désactivée : %s (#%d).', $updated->name, $updated->id));
        $this->comment('La caractéristique et ses associations sont conservées ; aucune suppression physique n’a été effectuée.');

        $assignmentCount = $attribute->categoryAssignments()->count();
        if ($assignmentCount > 0) {
            $this->warn(sprintf(
                '%d association(s) restent enregistrées. Elles seront conservées pour l’historique, mais la caractéristique inactive ne doit plus être proposée dans les formulaires.',
                $assignmentCount,
            ));
        }

        return self::SUCCESS;
    }
}
