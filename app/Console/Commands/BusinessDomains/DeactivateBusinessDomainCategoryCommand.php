<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Services\BusinessDomains\SaveDraftCategoryTemplate;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class DeactivateBusinessDomainCategoryCommand extends Command
{
    protected $signature = 'myshop:domain:category:deactivate
        {domain : Code technique du domaine}
        {version : Numéro de version en brouillon}
        {category : Identifiant de la catégorie}
        {--yes : Confirmer sans demander d’approbation interactive}';

    protected $description = 'Désactiver une catégorie d’un brouillon sans la supprimer';

    public function handle(SaveDraftCategoryTemplate $categories): int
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

        $category = $version->categoryTemplates()->whereKey($this->argument('category'))->first();
        if ($category === null) {
            $this->error('Cette catégorie n’appartient pas à la version indiquée.');
            return self::FAILURE;
        }

        if (! $category->is_active) {
            $this->info(sprintf('La catégorie %s (#%d) est déjà inactive.', $category->name, $category->id));
            return self::SUCCESS;
        }

        if (! $this->option('yes')) {
            if (! $this->input->isInteractive()) {
                $this->error('Confirme l’opération avec --yes en mode non interactif.');
                return self::FAILURE;
            }

            if (! $this->confirm(sprintf('Désactiver la catégorie « %s » (#%d) ?', $category->name, $category->id), false)) {
                $this->comment('Opération annulée.');
                return self::SUCCESS;
            }
        }

        try {
            $updated = $categories->update($category, ['is_active' => false]);
        } catch (ValidationException $exception) {
            $this->error('La catégorie n’a pas été désactivée.');
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->line(' - '.$message);
                }
            }
            return self::FAILURE;
        }

        $this->info(sprintf('Catégorie désactivée : %s (#%d).', $updated->name, $updated->id));
        $this->comment('La catégorie et ses références sont conservées ; aucune suppression physique n’a été effectuée.');
        if ($category->children()->where('is_active', true)->exists()) {
            $this->warn('Cette catégorie possède encore des sous-catégories actives. Elles n’ont pas été désactivées automatiquement.');
        }
        return self::SUCCESS;
    }
}
