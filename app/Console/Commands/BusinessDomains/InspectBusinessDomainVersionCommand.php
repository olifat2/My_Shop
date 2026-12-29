<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use Illuminate\Console\Command;

class InspectBusinessDomainVersionCommand extends Command
{
    protected $signature = 'myshop:domain:version:inspect
        {domain : Code technique du domaine (ex. haircare)}
        {version : Numéro de version à examiner (ex. 1.1.0)}';

    protected $description = 'Afficher les catégories, caractéristiques et associations d’une version de domaine métier';

    public function handle(): int
    {
        $domainCode = trim((string) $this->argument('domain'));
        $domain = BusinessDomain::query()
            ->where('code', $domainCode)
            ->first();

        if ($domain === null) {
            $this->error("Aucun domaine ne possède le code « {$domainCode} ».");

            return self::FAILURE;
        }

        $versionNumber = trim((string) $this->argument('version'));
        $version = $domain->versions()
            ->where('version', $versionNumber)
            ->first();

        if ($version === null) {
            $this->error("La version {$versionNumber} n’existe pas dans le domaine {$domain->code}.");

            return self::FAILURE;
        }

        $categories = $version->categoryTemplates()
            ->with('parent:id,code,name')
            ->orderByRaw('CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('parent_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $attributes = $version->attributeTemplates()
            ->orderBy('code')
            ->get();

        $assignments = $version->categoryAttributeTemplates()
            ->with([
                'categoryTemplate:id,code,name,is_active,is_assignable',
                'attributeTemplate:id,code,name,data_type,is_active',
            ])
            ->orderBy('category_template_id')
            ->orderBy('sort_order')
            ->orderBy('attribute_template_id')
            ->get();

        $status = match ($version->status) {
            BusinessDomainVersion::STATUS_DRAFT => 'Brouillon',
            BusinessDomainVersion::STATUS_PUBLISHED => 'Publiée',
            BusinessDomainVersion::STATUS_DEPRECATED => 'Dépréciée',
            default => 'Inconnu ('.$version->status.')',
        };

        $this->newLine();
        $this->info('DÉTAIL DE LA VERSION DU DOMAINE');
        $this->table(
            ['Information', 'Valeur'],
            [
                ['Domaine', $domain->name],
                ['Code du domaine', $domain->code],
                ['État du domaine', $domain->is_active ? 'Actif' : 'Inactif'],
                ['Version', $version->version],
                ['Statut', $status],
                ['Version par défaut', $version->is_default_for_new_stores ? 'Oui' : 'Non'],
                ['Publiée le', $version->published_at?->format('d/m/Y H:i') ?? '—'],
                ['Dépréciée le', $version->deprecated_at?->format('d/m/Y H:i') ?? '—'],
            ],
        );

        $this->newLine();
        $this->info(sprintf('CATÉGORIES (%d)', $categories->count()));

        if ($categories->isEmpty()) {
            $this->line('Aucune catégorie dans cette version.');
        } else {
            $this->table(
                ['ID', 'Parent', 'Code', 'Nom', 'Active', 'Sélectionnable', 'Ordre'],
                $categories->map(fn ($category): array => [
                    $category->id,
                    $category->parent?->name
                        ? sprintf('%s (#%d)', $category->parent->name, $category->parent_id)
                        : '—',
                    $category->code,
                    $category->name,
                    $category->is_active ? 'Oui' : 'Non',
                    $category->is_assignable ? 'Oui' : 'Non',
                    $category->sort_order,
                ])->all(),
            );
        }

        $this->newLine();
        $this->info(sprintf('CARACTÉRISTIQUES (%d)', $attributes->count()));

        if ($attributes->isEmpty()) {
            $this->line('Aucune caractéristique dans cette version.');
        } else {
            $this->table(
                ['ID', 'Code', 'Nom', 'Type', 'Unité', 'Options', 'Active'],
                $attributes->map(fn ($attribute): array => [
                    $attribute->id,
                    $attribute->code,
                    $attribute->name,
                    $attribute->data_type,
                    $attribute->unit_code ?: '—',
                    $this->formatOptions($attribute->options),
                    $attribute->is_active ? 'Oui' : 'Non',
                ])->all(),
            );
        }

        $this->newLine();
        $this->info(sprintf('ASSOCIATIONS (%d)', $assignments->count()));

        if ($assignments->isEmpty()) {
            $this->line('Aucune association dans cette version.');
        } else {
            $this->table(
                [
                    'ID',
                    'Catégorie',
                    'Caractéristique',
                    'Application',
                    'Obligatoire',
                    'Ordre',
                ],
                $assignments->map(fn (CategoryAttributeTemplate $assignment): array => [
                    $assignment->id,
                    $assignment->categoryTemplate
                        ? sprintf('%s (#%d)', $assignment->categoryTemplate->name, $assignment->category_template_id)
                        : sprintf('Catégorie #%d introuvable', $assignment->category_template_id),
                    $assignment->attributeTemplate
                        ? sprintf('%s (#%d)', $assignment->attributeTemplate->name, $assignment->attribute_template_id)
                        : sprintf('Caractéristique #%d introuvable', $assignment->attribute_template_id),
                    $assignment->value_scope === CategoryAttributeTemplate::SCOPE_VARIANT ? 'Variante' : 'Produit',
                    $assignment->is_required ? 'Oui' : 'Non',
                    $assignment->sort_order,
                ])->all(),
            );
        }

        $this->newLine();
        $this->info(sprintf(
            'Résumé : %d catégorie(s), %d caractéristique(s), %d association(s).',
            $categories->count(),
            $attributes->count(),
            $assignments->count(),
        ));

        if ($version->status !== BusinessDomainVersion::STATUS_DRAFT) {
            $this->comment('Consultation uniquement : cette version n’est pas un brouillon et ne peut pas être modifiée.');
        } else {
            $this->comment('Cette version est un brouillon. Ses éléments peuvent être modifiés avec les services de gestion existants.');
        }

        return self::SUCCESS;
    }

    /** @param array<int, array<string, mixed>>|null $options */
    private function formatOptions(?array $options): string
    {
        if ($options === null || $options === []) {
            return '—';
        }

        return collect($options)
            ->map(function (array $option): string {
                $value = (string) ($option['value'] ?? '');
                $label = (string) ($option['label'] ?? '');

                return $value === $label ? $label : $value.' = '.$label;
            })
            ->implode('; ');
    }
}
