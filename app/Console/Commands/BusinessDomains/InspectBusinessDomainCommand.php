<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use Illuminate\Console\Command;

class InspectBusinessDomainCommand extends Command
{
    protected $signature = 'myshop:domain:inspect {domain : Code technique du domaine}';

    protected $description = 'Afficher les informations et les versions d’un domaine métier';

    public function handle(): int
    {
        $code = trim((string) $this->argument('domain'));
        $domain = BusinessDomain::query()->where('code', $code)->with('defaultVersion')->first();
        if ($domain === null) {
            $this->error("Aucun domaine ne possède le code « {$code} ».");

            return self::FAILURE;
        }

        $versions = BusinessDomainVersion::query()
            ->where('business_domain_id', $domain->id)
            ->withCount(['stores', 'categoryTemplates', 'attributeTemplates', 'categoryAttributeTemplates'])
            ->orderBy('created_at')->orderBy('id')->get();

        $this->newLine();
        $this->info(sprintf('DOMAINE — %s (%s)', $domain->name, $domain->code));
        $this->table(['Propriété', 'Valeur'], [
            ['Identifiant', $domain->id],
            ['État', $domain->is_active ? 'Actif' : 'Inactif'],
            ['Description', $domain->description ?: '—'],
            ['Version par défaut', $domain->defaultVersion?->version ?? '—'],
            ['Créé le', $domain->created_at?->format('d/m/Y H:i') ?? '—'],
            ['Mis à jour le', $domain->updated_at?->format('d/m/Y H:i') ?? '—'],
        ]);

        $this->newLine();
        $this->info(sprintf('VERSIONS (%d)', $versions->count()));
        if ($versions->isEmpty()) {
            $this->warn('Aucune version n’est enregistrée pour ce domaine.');
        } else {
            $this->table(
                ['ID', 'Version', 'Statut', 'Par défaut', 'Catégories', 'Caractéristiques', 'Associations', 'Boutiques', 'Publiée le'],
                $versions->map(fn (BusinessDomainVersion $version): array => [
                    $version->id, $version->version, $this->formatStatus($version->status),
                    $version->is_default_for_new_stores ? 'Oui' : 'Non',
                    $version->category_templates_count, $version->attribute_templates_count,
                    $version->category_attribute_templates_count, $version->stores_count,
                    $version->published_at?->format('d/m/Y H:i') ?? '—',
                ])->all(),
            );
        }

        if ($domain->is_active && $domain->defaultVersion === null) {
            $this->warn('Domaine actif sans version par défaut : aucune nouvelle boutique ne peut être provisionnée.');
        } elseif (! $domain->is_active) {
            $this->comment('Domaine inactif : les boutiques existantes restent rattachées à leur version, mais aucune nouvelle boutique ne peut l’utiliser.');
        }

        return self::SUCCESS;
    }

    private function formatStatus(string $status): string
    {
        return match ($status) {
            BusinessDomainVersion::STATUS_DRAFT => 'Brouillon',
            BusinessDomainVersion::STATUS_PUBLISHED => 'Publiée',
            BusinessDomainVersion::STATUS_DEPRECATED => 'Dépréciée',
            default => 'Inconnu',
        };
    }
}
