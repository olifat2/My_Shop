<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Services\BusinessDomains\SaveDraftCategoryAttributeAssignment;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class UpdateBusinessDomainAssignmentCommand extends Command
{
    protected $signature = 'myshop:domain:assignment:update
        {domain : Code technique du domaine}
        {version : Numéro de version en brouillon}
        {assignment : Identifiant de l’association}
        {--scope= : Nouvelle portée (product ou variant)}
        {--required : Rendre obligatoire}
        {--optional : Rendre facultatif}
        {--sort= : Nouvel ordre d’affichage}
        {--yes : Confirmer sans demander d’approbation interactive}';

    protected $description = 'Modifier les paramètres d’une association dans un brouillon';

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

        $assignment = CategoryAttributeTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->with(['categoryTemplate', 'attributeTemplate'])
            ->find($this->argument('assignment'));

        if ($assignment === null) {
            $this->error('Cette association n’appartient pas à la version indiquée.');

            return self::FAILURE;
        }

        $changes = [];
        if ($this->option('scope') !== null) {
            $scope = trim((string) $this->option('scope'));
            if (! in_array($scope, [CategoryAttributeTemplate::SCOPE_PRODUCT, CategoryAttributeTemplate::SCOPE_VARIANT], true)) {
                $this->error('La portée doit être product ou variant.');

                return self::FAILURE;
            }
            $changes['value_scope'] = $scope;
        }

        if ($this->option('required')) {
            $changes['is_required'] = true;
        } elseif ($this->option('optional')) {
            $changes['is_required'] = false;
        }

        if ($this->option('sort') !== null) {
            $sortOrder = filter_var($this->option('sort'), FILTER_VALIDATE_INT);
            if ($sortOrder === false || $sortOrder < 0) {
                $this->error('L’ordre doit être un entier positif ou nul.');

                return self::FAILURE;
            }
            $changes['sort_order'] = $sortOrder;
        }

        if ($changes === []) {
            $this->error('Aucune modification fournie. Utilise --scope, --required, --optional ou --sort.');

            return self::FAILURE;
        }

        $this->line(sprintf(
            'Association #%d : %s ← %s',
            $assignment->id,
            $assignment->categoryTemplate?->name ?? 'Catégorie inconnue',
            $assignment->attributeTemplate?->name ?? 'Caractéristique inconnue',
        ));

        if (! $this->confirmOperation('Enregistrer les nouveaux paramètres de cette association ?')) {
            return self::SUCCESS;
        }

        try {
            $updated = $assignments->update($assignment, $changes);
        } catch (ValidationException $exception) {
            $this->displayValidationErrors($exception);

            return self::FAILURE;
        }

        $this->info(sprintf('Association mise à jour : #%d.', $updated->id));
        $this->line(sprintf(
            'Portée : %s | Obligatoire : %s | Ordre : %d',
            $updated->value_scope,
            $updated->is_required ? 'Oui' : 'Non',
            $updated->sort_order,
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
        $this->error('L’association n’a pas été modifiée.');
        foreach ($exception->errors() as $messages) {
            foreach ($messages as $message) {
                $this->line(' - '.$message);
            }
        }
    }
}
