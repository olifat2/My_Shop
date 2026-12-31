<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Services\BusinessDomains\SaveDraftAttributeTemplate;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use JsonException;

class CreateBusinessDomainAttributeCommand extends Command
{
    protected $signature = 'myshop:domain:attribute:create
        {domain : Code technique du domaine}
        {version : Numéro de version en brouillon}
        {code : Code unique de la caractéristique}
        {name : Nom affiché de la caractéristique}
        {type : Type (text, integer, decimal, boolean, single_select, multi_select, measurement)}
        {--description= : Description facultative}
        {--unit= : Unité obligatoire pour le type measurement}
        {--options= : Options JSON pour single_select ou multi_select}
        {--inactive : Créer la caractéristique inactive}
        {--yes : Confirmer sans demander d’approbation interactive}';

    protected $description = 'Créer une caractéristique dans une version brouillon d’un domaine métier';

    public function handle(SaveDraftAttributeTemplate $attributes): int
    {
        $version = $this->resolveDraftVersion();

        if ($version === null) {
            return self::FAILURE;
        }

        $type = trim((string) $this->argument('type'));
        if (! in_array($type, AttributeTemplate::TYPES, true)) {
            $this->error('Type invalide. Types autorisés : '.implode(', ', AttributeTemplate::TYPES).'.');

            return self::FAILURE;
        }

        $unit = $this->option('unit');
        if ($type === AttributeTemplate::TYPE_MEASUREMENT && (! is_string($unit) || trim($unit) === '')) {
            $this->error('Le type measurement exige une unité avec --unit.');

            return self::FAILURE;
        }

        if ($type !== AttributeTemplate::TYPE_MEASUREMENT && $unit !== null) {
            $this->error('L’option --unit est réservée au type measurement.');

            return self::FAILURE;
        }

        try {
            $options = $this->decodeOptions($this->option('options'));
        } catch (JsonException) {
            $this->error('Les options doivent être un tableau JSON valide.');

            return self::FAILURE;
        }

        $isChoiceType = in_array($type, [AttributeTemplate::TYPE_SINGLE_SELECT, AttributeTemplate::TYPE_MULTI_SELECT], true);
        if ($isChoiceType && ($options === null || $options === [])) {
            $this->error('Les types single_select et multi_select exigent des options JSON non vides.');

            return self::FAILURE;
        }

        if (! $isChoiceType && $options !== null) {
            $this->error('L’option --options est réservée aux types single_select et multi_select.');

            return self::FAILURE;
        }

        $payload = [
            'code' => trim((string) $this->argument('code')),
            'name' => trim((string) $this->argument('name')),
            'data_type' => $type,
            'description' => $this->option('description'),
            'unit_code' => is_string($unit) ? trim($unit) : null,
            'options' => $options,
            'is_active' => ! (bool) $this->option('inactive'),
        ];

        if (! $this->confirmOperation(sprintf(
            'Créer la caractéristique « %s » dans %s %s ?',
            $payload['name'],
            $version->domain->code,
            $version->version,
        ))) {
            return self::SUCCESS;
        }

        try {
            $attribute = $attributes->create($version, $payload);
        } catch (ValidationException $exception) {
            $this->displayValidationErrors($exception);

            return self::FAILURE;
        }

        $this->info(sprintf('Caractéristique créée : %s (#%d).', $attribute->name, $attribute->id));
        $this->line('Code : '.$attribute->code.' | Type : '.$attribute->data_type);
        $this->line('Unité : '.($attribute->unit_code ?: '—'));
        $this->line('État : '.($attribute->is_active ? 'Active' : 'Inactive'));
        $this->line('Nombre d’options : '.count($attribute->options ?? []));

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

        return $version->load('domain');
    }

    /** @return array<int, array{value: string, label: string}>|null */
    private function decodeOptions(?string $json): ?array
    {
        if ($json === null) {
            return null;
        }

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
        $this->error('La caractéristique n’a pas été enregistrée.');

        foreach ($exception->errors() as $messages) {
            foreach ($messages as $message) {
                $this->line(' - '.$message);
            }
        }
    }
}
