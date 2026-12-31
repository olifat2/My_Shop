<?php

namespace App\Console\Commands\BusinessDomains;

use App\Services\BusinessDomains\CreateBusinessDomain;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class CreateBusinessDomainCommand extends Command
{
    protected $signature = 'myshop:domain:create
        {code : Code technique minuscule (ex. haircare)}
        {name : Nom affiché du domaine}
        {--initial-version=1.0.0 : Numéro de la première version en brouillon}
        {--description= : Description du domaine}
        {--notes= : Notes de préparation de la première version}
        {--yes : Confirmer sans demander d’approbation interactive}';

    protected $description = 'Créer un domaine métier curaté avec sa première version en brouillon';

    public function handle(CreateBusinessDomain $creator): int
    {
        $payload = [
            'code' => (string) $this->argument('code'),
            'name' => (string) $this->argument('name'),
            'version' => (string) $this->option('initial-version'),
            'description' => $this->option('description'),
            'release_notes' => $this->option('notes'),
        ];

        if (! $this->option('yes')) {
            if (! $this->input->isInteractive()) {
                $this->error('Confirme la création avec --yes en mode non interactif.');

                return self::FAILURE;
            }

            if (! $this->confirm(sprintf(
                'Créer le domaine « %s » avec la première version brouillon %s ?',
                $payload['code'],
                $payload['version'],
            ), false)) {
                $this->comment('Création annulée.');

                return self::SUCCESS;
            }
        }

        try {
            $result = $creator->handle($payload);
        } catch (ValidationException $exception) {
            $this->error('Le domaine n’a pas été créé.');

            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->line(' - '.$message);
                }
            }

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Domaine créé : %s (%s), identifiant #%d.',
            $result['domain']->name,
            $result['domain']->code,
            $result['domain']->id,
        ));
        $this->line(sprintf(
            'Première version : %s — Brouillon (#%d).',
            $result['version']->version,
            $result['version']->id,
        ));
        $this->line('État du domaine : Actif.');
        $this->comment('Le domaine ne sera pas disponible pour créer des boutiques avant la publication d’une version et sa désignation comme version par défaut.');

        return self::SUCCESS;
    }
}
