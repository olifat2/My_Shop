<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\BusinessDomain;
use App\Services\BusinessDomains\SetBusinessDomainActiveStatus;
use Illuminate\Console\Command;

class DeactivateBusinessDomainCommand extends Command
{
    protected $signature = 'myshop:domain:deactivate
        {domain : Code technique du domaine}
        {--yes : Confirmer sans demander d’approbation interactive}';

    protected $description = 'Désactiver un domaine métier sans modifier ses versions ni ses boutiques existantes';

    public function handle(SetBusinessDomainActiveStatus $status): int
    {
        $domain = BusinessDomain::query()->where('code', $this->argument('domain'))->first();
        if ($domain === null) {
            $this->error('Aucun domaine ne possède le code indiqué.');

            return self::FAILURE;
        }
        if (! $domain->is_active) {
            $this->info(sprintf('Le domaine « %s » est déjà inactif.', $domain->code));

            return self::SUCCESS;
        }
        if (! $this->confirmOperation(sprintf('Désactiver le domaine « %s » ? Les nouvelles boutiques ne pourront plus l’utiliser.', $domain->code))) {
            return self::SUCCESS;
        }

        $deactivated = $status->handle($domain, false);
        $this->info(sprintf('Domaine désactivé : %s (%s).', $deactivated->name, $deactivated->code));
        $this->comment('Les versions, leur éventuelle version par défaut et les boutiques déjà créées restent inchangées.');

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
