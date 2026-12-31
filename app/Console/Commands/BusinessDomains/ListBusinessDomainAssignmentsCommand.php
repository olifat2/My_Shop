<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use Illuminate\Console\Command;

class ListBusinessDomainAssignmentsCommand extends Command
{
    protected $signature = 'myshop:domain:assignments
        {domain : Code technique du domaine}
        {version : Numéro de version à consulter}';

    protected $description = 'Lister les associations catégories-caractéristiques d’une version';

    public function handle(): int
    {
        $version = $this->resolveVersion();
        if ($version === null) {
            return self::FAILURE;
        }

        $assignments = CategoryAttributeTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->with([
                'categoryTemplate:id,code,name,is_active,is_assignable',
                'attributeTemplate:id,code,name,data_type,is_active',
            ])
            ->orderBy('category_template_id')
            ->orderBy('sort_order')
            ->orderBy('attribute_template_id')
            ->get();

        $this->newLine();
        $this->info(sprintf(
            'ASSOCIATIONS — %s (%s), version %s [%s]',
            $version->domain->name,
            $version->domain->code,
            $version->version,
            $this->formatStatus($version),
        ));

        if ($assignments->isEmpty()) {
            $this->warn('Aucune association n’est enregistrée dans cette version.');
        } else {
            $this->table(
                ['ID', 'ID catégorie', 'Catégorie', 'ID caractéristique', 'Caractéristique', 'Type', 'Portée', 'Obligatoire', 'Ordre', 'État'],
                $assignments->map(function (CategoryAttributeTemplate $assignment): array {
                    $category = $assignment->categoryTemplate;
                    $attribute = $assignment->attributeTemplate;

                    return [
                        $assignment->id,
                        $assignment->category_template_id,
                        $category?->name ?? 'Introuvable',
                        $assignment->attribute_template_id,
                        $attribute?->name ?? 'Introuvable',
                        $attribute?->data_type ?? '—',
                        $assignment->value_scope === CategoryAttributeTemplate::SCOPE_VARIANT ? 'Variante' : 'Produit',
                        $assignment->is_required ? 'Oui' : 'Non',
                        $assignment->sort_order,
                        ($category?->is_active && $attribute?->is_active) ? 'Active' : 'Élément inactif',
                    ];
                })->all(),
            );
        }

        $this->newLine();
        $this->info(sprintf('Total : %d association(s).', $assignments->count()));

        if ($version->status !== BusinessDomainVersion::STATUS_DRAFT) {
            $this->comment('Consultation uniquement : cette version n’est pas un brouillon.');
        } else {
            $this->comment('Les modifications sont réservées aux versions en brouillon.');
        }

        return self::SUCCESS;
    }

    private function resolveVersion(): ?BusinessDomainVersion
    {
        $domain = BusinessDomain::query()->where('code', trim((string) $this->argument('domain')))->first();
        if ($domain === null) {
            $this->error('Aucun domaine ne possède le code indiqué.');

            return null;
        }

        $version = $domain->versions()->where('version', trim((string) $this->argument('version')))->first();
        if ($version === null) {
            $this->error('Cette version n’existe pas dans le domaine indiqué.');

            return null;
        }

        return $version->load('domain');
    }

    private function formatStatus(BusinessDomainVersion $version): string
    {
        return match ($version->status) {
            BusinessDomainVersion::STATUS_DRAFT => 'Brouillon',
            BusinessDomainVersion::STATUS_PUBLISHED => 'Publiée',
            BusinessDomainVersion::STATUS_DEPRECATED => 'Dépréciée',
            default => 'Inconnu',
        };
    }
}
