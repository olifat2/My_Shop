<?php

namespace App\Console\Commands\BusinessDomains;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ListBusinessDomainAttributesCommand extends Command
{
    protected $signature = 'myshop:domain:attributes
        {domain : Code technique du domaine (ex. haircare)}
        {version : Numéro de version à consulter (ex. 1.1.0)}';

    protected $description = 'Lister les caractéristiques d’une version de domaine métier';

    public function handle(): int
    {
        $domainCode = trim((string) $this->argument('domain'));
        $domain = BusinessDomain::query()->where('code', $domainCode)->first();

        if ($domain === null) {
            $this->error("Aucun domaine ne possède le code « {$domainCode} ».");

            return self::FAILURE;
        }

        $versionNumber = trim((string) $this->argument('version'));
        $version = $domain->versions()->where('version', $versionNumber)->first();

        if ($version === null) {
            $this->error("La version {$versionNumber} n’existe pas dans le domaine {$domain->code}.");

            return self::FAILURE;
        }

        $attributes = AttributeTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->withCount('categoryAssignments')
            ->with(['categoryAssignments.categoryTemplate:id,code,name'])
            ->orderBy('code')
            ->get();

        $this->newLine();
        $this->info(sprintf(
            'CARACTÉRISTIQUES — %s (%s), version %s [%s]',
            $domain->name,
            $domain->code,
            $version->version,
            $this->formatVersionStatus($version),
        ));

        if ($attributes->isEmpty()) {
            $this->warn('Aucune caractéristique n’est enregistrée dans cette version.');
        } else {
            $this->table(
                ['ID', 'Code', 'Nom', 'Type', 'Unité', 'Options', 'Active', 'Associations', 'Catégories'],
                $attributes->map(fn (AttributeTemplate $attribute): array => [
                    $attribute->id,
                    $attribute->code,
                    $attribute->name,
                    $attribute->data_type,
                    $attribute->unit_code ?: '—',
                    $this->formatOptions($attribute->options),
                    $attribute->is_active ? 'Oui' : 'Non',
                    $attribute->category_assignments_count,
                    $attribute->categoryAssignments
                        ->map(fn ($assignment): string => $assignment->categoryTemplate?->name ?? 'Catégorie introuvable')
                        ->unique()
                        ->implode(', ') ?: '—',
                ])->all(),
            );
        }

        $activeCount = $attributes->where('is_active', true)->count();
        $inactiveCount = $attributes->count() - $activeCount;
        $unassignedCount = $attributes->filter(fn (AttributeTemplate $attribute): bool => $attribute->category_assignments_count === 0)->count();

        $this->newLine();
        $this->info(sprintf(
            'Résumé : %d caractéristique(s), %d active(s), %d inactive(s), %d sans association.',
            $attributes->count(),
            $activeCount,
            $inactiveCount,
            $unassignedCount,
        ));

        if ($version->status !== BusinessDomainVersion::STATUS_DRAFT) {
            $this->comment('Consultation uniquement : cette version n’est pas un brouillon.');
        } else {
            $this->comment('Cette commande est en lecture seule. Les modifications sont réservées aux versions en brouillon.');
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
