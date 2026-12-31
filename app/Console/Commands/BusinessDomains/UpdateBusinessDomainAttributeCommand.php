<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Services\BusinessDomains\SaveDraftAttributeTemplate;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use JsonException;

class UpdateBusinessDomainAttributeCommand extends Command
{
    protected $signature = 'myshop:domain:attribute:update
        {domain : Code technique du domaine}
        {version : Numéro de version en brouillon}
        {attribute : Identifiant de la caractéristique}
        {--code= : Nouveau code}
        {--name= : Nouveau nom}
        {--description= : Nouvelle description}
        {--clear-description : Effacer la description}
        {--type= : Nouveau type de donnée}
        {--unit= : Nouvelle unité pour measurement}
        {--clear-unit : Supprimer l’unité}
        {--options= : Nouvelle liste d’options JSON}
        {--clear-options : Supprimer les options}
        {--active : Activer la caractéristique}
        {--inactive : Désactiver la caractéristique}
        {--yes : Confirmer sans demander d’approbation interactive}';

    protected $description = 'Modifier une caractéristique appartenant à une version brouillon';

    public function handle(SaveDraftAttributeTemplate $attributes): int
    {
        $version = $this->resolveDraftVersion();
        if ($version === null) {
            return self::FAILURE;
        }

        $attribute = $version->attributeTemplates()->whereKey($this->argument('attribute'))->first();
        if ($attribute === null) {
            $this->error('Cette caractéristique n’appartient pas à la version indiquée.');

            return self::FAILURE;
        }

        if ($this->option('active') && $this->option('inactive')) {
            $this->error('Choisis --active ou --inactive, pas les deux.');

            return self::FAILURE;
        }

        if ($this->option('unit') !== null && $this->option('clear-unit')) {
            $this->error('Choisis --unit ou --clear-unit, pas les deux.');

            return self::FAILURE;
        }

        if ($this->option('options') !== null && $this->option('clear-options')) {
            $this->error('Choisis --options ou --clear-options, pas les deux.');

            return self::FAILURE;
        }

        $changes = [];
        foreach (['code', 'name', 'description'] as $field) {
            if ($this->option($field) !== null) {
                $changes[$field] = trim((string) $this->option($field));
            }
        }

        if ($this->option('clear-description')) {
            $changes['description'] = null;
        }

        if ($this->option('type') !== null) {
            $type = trim((string) $this->option('type'));
            if (! in_array($type, AttributeTemplate::TYPES, true)) {
                $this->error('Type invalide. Types autorisés : '.implode(', ', AttributeTemplate::TYPES).'.');

                return self::FAILURE;
            }
            $changes['data_type'] = $type;
        }

        if ($this->option('unit') !== null) {
            $changes['unit_code'] = trim((string) $this->option('unit'));
        } elseif ($this->option('clear-unit')) {
            $changes['unit_code'] = null;
        }

        try {
            if ($this->option('options') !== null) {
                $changes['options'] = $this->decodeOptions((string) $this->option('options'));
            } elseif ($this->option('clear-options')) {
                $changes['options'] = null;
            }
        } catch (JsonException) {
            $this->error('Les options doivent être un tableau JSON valide.');

            return self::FAILURE;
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

        $this->line(sprintf('Caractéristique ciblée : %s (#%d).', $attribute->name, $attribute->id));
        if (! $this->confirmOperation('Enregistrer les modifications de cette caractéristique ?')) {
            return self::SUCCESS;
        }

        try {
            $updated = $attributes->update($attribute, $changes);
        } catch (ValidationException $exception) {
            $this->displayValidationErrors($exception);

            return self::FAILURE;
        }

        $this->info(sprintf('Caractéristique mise à jour : %s (#%d).', $updated->name, $updated->id));
        $this->line('Type : '.$updated->data_type.' | Unité : '.($updated->unit_code ?: '—'));
        $this->line('État : '.($updated->is_active ? 'Active' : 'Inactive'));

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
            $this->error('Les caractéristiques ne peuvent être modifiées que dans une version en brouillon.');

            return null;
        }

        return $version;
    }

    /** @return array<int, array{value: string, label: string}> */
    private function decodeOptions(string $json): array
    {
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($decoded) || ! array_is_list($decoded)) {
            throw new JsonException('Options JSON must be a list.');
        }

        return $decoded;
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
        $this->error('La caractéristique n’a pas été modifiée.');

        foreach ($exception->errors() as $messages) {
            foreach ($messages as $message) {
                $this->line(' - '.$message);
            }
        }
    }
}
