<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Services\BusinessDomains\SaveDraftCategoryTemplate;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class CreateBusinessDomainCategoryCommand extends Command
{
    protected $signature = 'myshop:domain:category:create
        {domain : Code technique du domaine (ex. haircare)}
        {version : Numéro de version en brouillon (ex. 1.1.0)}
        {code : Code unique de la catégorie dans cette version}
        {name : Nom affiché de la catégorie}
        {slug : Slug unique de la catégorie}
        {--parent= : Identifiant d’une catégorie parente de la même version}
        {--description= : Description facultative}
        {--sort=0 : Ordre d’affichage}
        {--assignable : Autoriser la sélection de cette catégorie pour les produits}
        {--inactive : Créer la catégorie inactive}
        {--yes : Confirmer sans demander d’approbation interactive}';

    protected $description = 'Créer une catégorie dans une version brouillon d’un domaine métier';

    public function handle(SaveDraftCategoryTemplate $categories): int
    {
        $version = $this->resolveDraftVersion();

        if ($version === null) {
            return self::FAILURE;
        }

        $parentId = $this->option('parent');
        if ($parentId !== null && filter_var($parentId, FILTER_VALIDATE_INT) === false) {
            $this->error('L’identifiant de la catégorie parente doit être un entier.');

            return self::FAILURE;
        }

        $sortOrder = filter_var($this->option('sort'), FILTER_VALIDATE_INT);
        if ($sortOrder === false || $sortOrder < 0) {
            $this->error('L’ordre d’affichage doit être un entier positif ou nul.');

            return self::FAILURE;
        }

        $attributes = [
            'code' => trim((string) $this->argument('code')),
            'name' => trim((string) $this->argument('name')),
            'slug' => trim((string) $this->argument('slug')),
            'parent_id' => $parentId === null ? null : (int) $parentId,
            'description' => $this->option('description'),
            'sort_order' => $sortOrder,
            // A child is necessarily a selectable leaf in the current hierarchy model.
            'is_assignable' => $parentId !== null || (bool) $this->option('assignable'),
            'is_active' => ! (bool) $this->option('inactive'),
        ];

        if (! $this->confirmOperation(
            sprintf('Créer la catégorie « %s » dans %s %s ?', $attributes['name'], $version->domain->code, $version->version)
        )) {
            return self::SUCCESS;
        }

        try {
            $category = $categories->create($version, $attributes);
        } catch (ValidationException $exception) {
            $this->displayValidationErrors($exception);

            return self::FAILURE;
        }

        $this->info(sprintf('Catégorie créée : %s (#%d).', $category->name, $category->id));
        $this->line('Version : '.$version->domain->code.' '.$version->version);
        $this->line('Code : '.$category->code.' | Slug : '.$category->slug);
        $this->line('État : '.($category->is_active ? 'Active' : 'Inactive'));
        $this->line('Sélectionnable : '.($category->is_assignable ? 'Oui' : 'Non'));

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

        return $version->load('domain');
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

    private function displayValidationErrors(ValidationException $exception): void
    {
        $this->error('La catégorie n’a pas été enregistrée.');

        foreach ($exception->errors() as $messages) {
            foreach ($messages as $message) {
                $this->line(' - '.$message);
            }
        }
    }
}
