<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\BusinessDomain;
use App\Services\BusinessDomains\SetBusinessDomainActiveStatus;
use Illuminate\Console\Command;

class ActivateBusinessDomainCommand extends Command
{
    protected $signature = 'myshop:domain:activate
        {domain : Code technique du domaine}
        {--yes : Confirmer sans demander d’approbation interactive}';

    protected $description = 'Activer un domaine métier';

    public function handle(SetBusinessDomainActiveStatus $status): int
    {
        $domain = BusinessDomain::query()->where('code', $this->argument('domain'))->first();
        if ($domain === null) {
            $this->error('Aucun domaine ne possède le code indiqué.');

            return self::FAILURE;
        }
        if ($domain->is_active) {
            $this->info(sprintf('Le domaine « %s » est déjà actif.', $domain->code));

            return self::SUCCESS;
        }
        if (! $this->confirmOperation(sprintf('Activer le domaine « %s » ?', $domain->code))) {
            return self::SUCCESS;
        }

        $activated = $status->handle($domain, true);
        $this->info(sprintf('Domaine activé : %s (%s).', $activated->name, $activated->code));
        if ($activated->defaultVersion === null) {
            $this->warn('Aucune version par défaut n’est définie. Les nouvelles boutiques resteront indisponibles jusqu’à la publication d’une version et à sa désignation par défaut.');
        } else {
            $this->line('Version par défaut : '.$activated->defaultVersion->version);
            $this->comment('Les nouvelles boutiques peuvent de nouveau utiliser ce domaine.');
        }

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
