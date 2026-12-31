<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Models\CategoryTemplate;
use App\Services\BusinessDomains\SaveDraftCategoryAttributeAssignment;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class CreateBusinessDomainAssignmentCommand extends Command
{
    protected $signature = 'myshop:domain:assignment:create
        {domain : Code technique du domaine}
        {version : Numéro de version en brouillon}
        {category : Identifiant de la catégorie}
        {attribute : Identifiant de la caractéristique}
        {--scope=product : Portée de la valeur (product ou variant)}
        {--required : Rendre la caractéristique obligatoire}
        {--optional : Rendre la caractéristique facultative}
        {--sort=0 : Ordre d’affichage, entier positif ou nul}
        {--yes : Confirmer sans demander d’approbation interactive}';

    protected $description = 'Associer une caractéristique à une catégorie dans un brouillon';

    public function handle(SaveDraftCategoryAttributeAssignment $assignments): int
    {
        $version = $this->resolveDraftVersion();
        if ($version === null) {
            return self::FAILURE;
        }

        if ($this->option('required') && $this->option('optional')) {
            $this->error('Choisis --required ou --optional, pas les deux.');

            return self::FAILURE;
        }

        $category = $version->categoryTemplates()->find($this->argument('category'));
        $attribute = $version->attributeTemplates()->find($this->argument('attribute'));

        if (! $category instanceof CategoryTemplate) {
            $this->error('Cette catégorie n’appartient pas à la version indiquée.');

            return self::FAILURE;
        }

        if (! $attribute instanceof AttributeTemplate) {
            $this->error('Cette caractéristique n’appartient pas à la version indiquée.');

            return self::FAILURE;
        }

        $scope = trim((string) $this->option('scope'));
        if (! in_array($scope, [CategoryAttributeTemplate::SCOPE_PRODUCT, CategoryAttributeTemplate::SCOPE_VARIANT], true)) {
            $this->error('La portée doit être product ou variant.');

            return self::FAILURE;
        }

        $sortOrder = filter_var($this->option('sort'), FILTER_VALIDATE_INT);
        if ($sortOrder === false || $sortOrder < 0) {
            $this->error('L’ordre doit être un entier positif ou nul.');

            return self::FAILURE;
        }

        $required = (bool) $this->option('required');
        if (! $this->confirmOperation(sprintf(
            'Associer « %s » à « %s » (%s, %s, ordre %d) ?',
            $attribute->name,
            $category->name,
            $scope,
            $required ? 'obligatoire' : 'facultatif',
            $sortOrder,
        ))) {
            return self::SUCCESS;
        }

        try {
            $assignment = $assignments->assign($category, $attribute, [
                'value_scope' => $scope,
                'is_required' => $required,
                'sort_order' => $sortOrder,
            ]);
        } catch (ValidationException $exception) {
            $this->displayValidationErrors($exception);

            return self::FAILURE;
        }

        $this->info(sprintf('Association créée : #%d.', $assignment->id));
        $this->line(sprintf(
            'Catégorie : %s (#%d) | Caractéristique : %s (#%d)',
            $category->name,
            $category->id,
            $attribute->name,
            $attribute->id,
        ));
        $this->line(sprintf(
            'Portée : %s | Obligatoire : %s | Ordre : %d',
            $assignment->value_scope,
            $assignment->is_required ? 'Oui' : 'Non',
            $assignment->sort_order,
        ));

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
            $this->error('Les associations ne peuvent être modifiées que dans une version en brouillon.');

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

    private function displayValidationErrors(ValidationException $exception): void
    {
        $this->error('L’association n’a pas été créée.');
        foreach ($exception->errors() as $messages) {
            foreach ($messages as $message) {
                $this->line(' - '.$message);
            }
        }
    }
}
