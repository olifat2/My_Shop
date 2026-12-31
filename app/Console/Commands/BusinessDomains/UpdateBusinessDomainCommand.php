<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\BusinessDomain;
use App\Services\BusinessDomains\UpdateBusinessDomainDetails;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class UpdateBusinessDomainCommand extends Command
{
    protected $signature = 'myshop:domain:update
        {domain : Code technique du domaine}
        {--name= : Nouveau nom affiché}
        {--description= : Nouvelle description}
        {--clear-description : Effacer la description}
        {--yes : Confirmer sans demander d’approbation interactive}';

    protected $description = 'Modifier le nom ou la description d’un domaine métier';

    public function handle(UpdateBusinessDomainDetails $updater): int
    {
        $domain = BusinessDomain::query()->where('code', $this->argument('domain'))->first();
        if ($domain === null) {
            $this->error('Aucun domaine ne possède le code indiqué.');

            return self::FAILURE;
        }
        if ($this->option('description') !== null && $this->option('clear-description')) {
            $this->error('Choisis --description ou --clear-description, pas les deux.');

            return self::FAILURE;
        }

        $changes = [];
        if ($this->option('name') !== null) {
            $changes['name'] = $this->option('name');
        }
        if ($this->option('description') !== null) {
            $changes['description'] = $this->option('description');
        } elseif ($this->option('clear-description')) {
            $changes['description'] = null;
        }
        if ($changes === []) {
            $this->error('Aucune modification fournie. Utilise --name, --description ou --clear-description.');

            return self::FAILURE;
        }
        if (! $this->confirmOperation('Enregistrer les modifications du domaine « '.$domain->code.' » ?')) {
            return self::SUCCESS;
        }

        try {
            $updated = $updater->handle($domain, $changes);
        } catch (ValidationException $exception) {
            $this->error('Le domaine n’a pas été modifié.');
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->line(' - '.$message);
                }
            }

            return self::FAILURE;
        }

        $this->info(sprintf('Domaine mis à jour : %s (%s).', $updated->name, $updated->code));

        return self::SUCCESS;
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
