<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryTemplate;
use App\Services\BusinessDomains\SaveDraftCategoryTemplate;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class UpdateBusinessDomainCategoryCommand extends Command
{
    protected $signature = 'myshop:domain:category:update
        {domain : Code technique du domaine}
        {version : Numéro de version en brouillon}
        {category : Identifiant de la catégorie}
        {--code= : Nouveau code}
        {--name= : Nouveau nom}
        {--slug= : Nouveau slug}
        {--description= : Nouvelle description}
        {--clear-description : Effacer la description}
        {--parent= : Identifiant de la nouvelle catégorie parente}
        {--make-root : Retirer la catégorie de sa famille parente}
        {--sort= : Nouvel ordre d’affichage}
        {--assignable : Rendre la catégorie sélectionnable}
        {--not-assignable : Rendre la catégorie non sélectionnable}
        {--active : Activer la catégorie}
        {--inactive : Désactiver la catégorie}
        {--yes : Confirmer sans demander d’approbation interactive}';

    protected $description = 'Modifier une catégorie appartenant à une version brouillon';

    public function handle(SaveDraftCategoryTemplate $categories): int
    {
        $version = $this->resolveDraftVersion();
        if ($version === null) {
            return self::FAILURE;
        }

        $category = $version->categoryTemplates()
            ->whereKey($this->argument('category'))
            ->first();

        if ($category === null) {
            $this->error('Cette catégorie n’appartient pas à la version indiquée.');

            return self::FAILURE;
        }

        if ($this->option('assignable') && $this->option('not-assignable')) {
            $this->error('Choisis --assignable ou --not-assignable, pas les deux.');

            return self::FAILURE;
        }

        if ($this->option('active') && $this->option('inactive')) {
            $this->error('Choisis --active ou --inactive, pas les deux.');

            return self::FAILURE;
        }

        if ($this->option('parent') !== null && $this->option('make-root')) {
            $this->error('Choisis --parent ou --make-root, pas les deux.');

            return self::FAILURE;
        }

        $changes = [];
        foreach (['code', 'name', 'slug', 'description'] as $field) {
            if ($this->option($field) !== null) {
                $changes[$field] = trim((string) $this->option($field));
            }
        }

        if ($this->option('clear-description')) {
            $changes['description'] = null;
        }

        if ($this->option('parent') !== null) {
            $parentId = filter_var($this->option('parent'), FILTER_VALIDATE_INT);
            if ($parentId === false) {
                $this->error('L’identifiant de la catégorie parente doit être un entier.');

                return self::FAILURE;
            }
            $changes['parent_id'] = $parentId;
        } elseif ($this->option('make-root')) {
            $changes['parent_id'] = null;
        }

        if ($this->option('sort') !== null) {
            $sortOrder = filter_var($this->option('sort'), FILTER_VALIDATE_INT);
            if ($sortOrder === false || $sortOrder < 0) {
                $this->error('L’ordre d’affichage doit être un entier positif ou nul.');

                return self::FAILURE;
            }
            $changes['sort_order'] = $sortOrder;
        }

        if ($this->option('assignable')) {
            $changes['is_assignable'] = true;
        } elseif ($this->option('not-assignable')) {
            $changes['is_assignable'] = false;
        }

        if ($this->option('active')) {
            $changes['is_active'] = true;
        } elseif ($this->option('inactive')) {
            $changes['is_active'] = false;
        }

        if ($changes === []) {
            $this->error('Aucune modification fournie. Utilise au moins une option.');

            return self::FAILURE;
        }

        if (! $this->confirmOperation(sprintf('Modifier la catégorie #%d (%s) ?', $category->id, $category->name))) {
            return self::SUCCESS;
        }

        try {
            $updated = $categories->update($category, $changes);
        } catch (ValidationException $exception) {
            $this->error('La catégorie n’a pas été modifiée.');
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->line(' - '.$message);
                }
            }

            return self::FAILURE;
        }

        $this->info(sprintf('Catégorie mise à jour : %s (#%d).', $updated->name, $updated->id));

        return self::SUCCESS;
    }

    private function resolveDraftVersion(): ?BusinessDomainVersion
    {
        $domain = BusinessDomain::query()->where('code', $this->argument('domain'))->first();
        if ($domain === null) {
            $this->error('Aucun domaine ne possède le code indiqué.');
            return null;
        }

        $version = $domain->versions()->where('version', $this->argument('version'))->first();
        if ($version === null) {
            $this->error('Cette version n’existe pas dans le domaine indiqué.');
            return null;
        }

        if ($version->status !== BusinessDomainVersion::STATUS_DRAFT) {
            $this->error('Les catégories ne peuvent être modifiées que dans une version en brouillon.');
            return null;
        }

        return $version;
    }

    private function confirmOperation(string $message): bool
    {
        if ($this->option('yes')) {
            return true;
        }

        if (! $this->input->isInteractive()) {
            $this->error('Confirme l’opération avec --yes en mode non interactif.');
            return false;
        }

        return $this->confirm($message, false);
    }
}
