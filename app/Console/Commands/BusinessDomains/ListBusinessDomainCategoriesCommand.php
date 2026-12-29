<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Models\CategoryTemplate;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ListBusinessDomainCategoriesCommand extends Command
{
    protected $signature = 'myshop:domain:categories
        {domain : Code technique du domaine (ex. haircare)}
        {version : Numéro de version à consulter (ex. 1.1.0)}';

    protected $description = 'Lister les catégories d’une version de domaine métier';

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

        $categories = CategoryTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->with('parent:id,code,name')
            ->orderByRaw('CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('parent_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $this->newLine();
        $this->info(sprintf(
            'CATÉGORIES — %s (%s), version %s [%s]',
            $domain->name,
            $domain->code,
            $version->version,
            $this->formatVersionStatus($version),
        ));

        if ($categories->isEmpty()) {
            $this->warn('Aucune catégorie n’est enregistrée dans cette version.');
        } else {
            $this->table(
                ['ID', 'Parent', 'Code', 'Nom', 'Slug', 'Active', 'Sélectionnable', 'Ordre'],
                $categories->map(fn (CategoryTemplate $category): array => [
                    $category->id,
                    $category->parent === null
                        ? '—'
                        : sprintf('%s (#%d)', $category->parent->name, $category->parent_id),
                    $category->code,
                    $category->name,
                    $category->slug,
                    $category->is_active ? 'Oui' : 'Non',
                    $category->is_assignable ? 'Oui' : 'Non',
                    $category->sort_order,
                ])->all(),
            );
        }

        $categoryIds = $categories->pluck('id');

        $assignments = CategoryAttributeTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->whereIn('category_template_id', $categoryIds)
            ->with([
                'categoryTemplate:id,code,name',
                'attributeTemplate:id,code,name,data_type,is_active',
            ])
            ->orderBy('category_template_id')
            ->orderBy('sort_order')
            ->orderBy('attribute_template_id')
            ->get();

        $this->newLine();
        $this->info(sprintf('CARACTÉRISTIQUES ASSOCIÉES (%d)', $assignments->count()));

        if ($assignments->isEmpty()) {
            $this->line('Aucune caractéristique n’est associée aux catégories de cette version.');
        } else {
            $this->table(
                ['ID association', 'ID catégorie', 'Catégorie', 'ID caractéristique', 'Caractéristique', 'Type', 'Application', 'Obligatoire', 'Ordre', 'Active'],
                $assignments->map(function (CategoryAttributeTemplate $assignment): array {
                    $category = $assignment->categoryTemplate;
                    $attribute = $assignment->attributeTemplate;

                    return [
                        $assignment->id,
                        $assignment->category_template_id,
                        $category?->name ?? 'Catégorie introuvable',
                        $assignment->attribute_template_id,
                        $attribute?->name ?? 'Caractéristique introuvable',
                        $attribute?->data_type ?? '—',
                        $assignment->value_scope === CategoryAttributeTemplate::SCOPE_VARIANT
                            ? 'Variante'
                            : 'Produit',
                        $assignment->is_required ? 'Oui' : 'Non',
                        $assignment->sort_order,
                        $attribute?->is_active ? 'Oui' : 'Non',
                    ];
                })->all(),
            );
        }

        $unassignedAttributes = AttributeTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->whereDoesntHave('categoryAssignments', function ($query) use ($version): void {
                $query->where('business_domain_version_id', $version->id);
            })
            ->orderBy('code')
            ->get();

        $this->newLine();
        $this->info(sprintf('CARACTÉRISTIQUES NON ASSOCIÉES (%d)', $unassignedAttributes->count()));

        if ($unassignedAttributes->isEmpty()) {
            $this->line('Toutes les caractéristiques sont associées à au moins une catégorie.');
        } else {
            $this->table(
                ['ID', 'Code', 'Nom', 'Type', 'Unité', 'Options', 'Active'],
                $unassignedAttributes->map(fn (AttributeTemplate $attribute): array => [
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
        $this->info(sprintf(
            'Résumé : %d catégorie(s), %d association(s), %d caractéristique(s) non associée(s).',
            $categories->count(),
            $assignments->count(),
            $unassignedAttributes->count(),
        ));

        if ($version->status !== BusinessDomainVersion::STATUS_DRAFT) {
            $this->comment('Consultation uniquement : cette version n’est pas un brouillon.');
        } else {
            $this->comment('Cette commande est en lecture seule. Les modifications seront réservées aux versions en brouillon.');
        }

        return self::SUCCESS;
    }

    private function formatVersionStatus(BusinessDomainVersion $version): string
    {
        return match ($version->status) {
            BusinessDomainVersion::STATUS_DRAFT => 'Brouillon',
            BusinessDomainVersion::STATUS_PUBLISHED => 'Publiée',
            BusinessDomainVersion::STATUS_DEPRECATED => 'Dépréciée',
            default => 'Inconnu',
        };
    }

    /** @param array<int, array<string, mixed>>|null $options */
    private function formatOptions(?array $options): string
    {
        if ($options === null || $options === []) {
            return '—';
        }

        return Str::limit(collect($options)->map(function (array $option): string {
            $value = (string) ($option['value'] ?? '');
            $label = (string) ($option['label'] ?? '');

            return $value === $label ? $label : $value.' = '.$label;
        })->implode('; '), 60);
    }
}
