<?php

namespace App\Services\BusinessDomains;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Models\CategoryTemplate;

class ValidateBusinessDomainVersion
{
    /**
     * Validate a domain version without modifying it.
     *
     * Custom attributes are optional because products always have common
     * fields (name, brand, description and variant price). Missing custom
     * attributes therefore generate warnings, not publication blockers.
     */
    public function handle(BusinessDomainVersion|int $version): BusinessDomainVersionValidationResult
    {
        $submittedVersion = $version instanceof BusinessDomainVersion ? $version : null;
        $versionId = $submittedVersion !== null
            ? (int) $submittedVersion->getKey()
            : $version;

        $version = BusinessDomainVersion::query()->findOrFail($versionId);

        // Preserve pending identity edits on a caller-supplied model so a
        // draft cannot be published based on stale persisted metadata.
        if ($submittedVersion !== null && $submittedVersion->isDirty('version')) {
            $version->version = $submittedVersion->version;
        }
        if ($submittedVersion !== null && $submittedVersion->isDirty('business_domain_id')) {
            $version->business_domain_id = $submittedVersion->business_domain_id;
        }

        $version->load('domain');

        $errors = [];
        $warnings = [];
        $domain = $version->domain;

        if ($domain === null) {
            $errors[] = 'Le domaine métier associé à cette version est introuvable.';
        } else {
            if (! $domain->is_active) {
                $errors[] = 'Le domaine métier est inactif : cette version ne peut pas être publiée.';
            }
            if (! is_string($domain->code) || trim($domain->code) === '') {
                $errors[] = 'Le domaine doit posséder un code technique non vide.';
            }
            if (! is_string($domain->name) || trim($domain->name) === '') {
                $errors[] = 'Le domaine doit posséder un nom non vide.';
            }
        }

        if (! is_string($version->version) || trim($version->version) === '') {
            $errors[] = 'La version doit posséder un identifiant non vide.';
        }

        $categories = CategoryTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->keyBy(fn (CategoryTemplate $category): int => (int) $category->id);

        $activeCategories = $categories->filter(
            fn (CategoryTemplate $category): bool => $category->is_active
        );

        $activeChildrenByParent = [];
        foreach ($activeCategories as $category) {
            if ($category->parent_id !== null) {
                $activeChildrenByParent[(int) $category->parent_id][] = $category;
            }
        }

        if ($activeCategories->isEmpty()) {
            $errors[] = 'La version doit contenir au moins une catégorie active.';
        }

        $selectableCategories = $activeCategories->filter(
            fn (CategoryTemplate $category): bool => $category->is_assignable
        );

        if ($selectableCategories->isEmpty()) {
            $errors[] = 'La version doit proposer au moins une catégorie active sélectionnable pour les produits.';
        }

        foreach ($activeCategories as $category) {
            $label = sprintf(
                'La catégorie « %s » (ID %d)',
                trim((string) $category->name) !== '' ? $category->name : '(sans nom)',
                $category->id
            );

            if (! is_string($category->code) || trim($category->code) === '') {
                $errors[] = "{$label} doit posséder un code non vide.";
            }
            if (! is_string($category->name) || trim($category->name) === '') {
                $errors[] = "Une catégorie active doit posséder un nom non vide (ID {$category->id}).";
            }
            if (! is_string($category->slug) || trim($category->slug) === '') {
                $errors[] = "{$label} doit posséder un identifiant URL non vide.";
            }
            if ((int) $category->sort_order < 0) {
                $errors[] = "{$label} possède un ordre d'affichage négatif.";
            }

            $activeChildren = $activeChildrenByParent[(int) $category->id] ?? [];

            if ($category->parent_id === null) {
                if ($activeChildren !== [] && $category->is_assignable) {
                    $errors[] = "{$label} possède des sous-catégories actives et ne peut donc pas être sélectionnable.";
                }
                if ($activeChildren === [] && ! $category->is_assignable) {
                    $errors[] = "{$label} est une famille sans sous-catégorie active et n'est pas sélectionnable.";
                }

                continue;
            }

            $parent = $categories->get((int) $category->parent_id);
            if ($parent === null) {
                $errors[] = "{$label} référence une catégorie parente absente de cette version.";

                continue;
            }
            if (! $parent->is_active) {
                $errors[] = "{$label} est active alors que sa catégorie parente est inactive.";
            }
            if ($parent->parent_id !== null) {
                $errors[] = "{$label} dépasse la profondeur de catégories autorisée (deux niveaux).";
            }
            if ($parent->is_assignable) {
                $errors[] = "{$label} dépend d'une catégorie parente qui est elle-même sélectionnable.";
            }
            if (! $category->is_assignable) {
                $errors[] = "{$label} est une sous-catégorie active mais n'est pas sélectionnable.";
            }
        }

        $attributes = AttributeTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->keyBy(fn (AttributeTemplate $attribute): int => (int) $attribute->id);

        $activeAttributes = $attributes->filter(
            fn (AttributeTemplate $attribute): bool => $attribute->is_active
        );

        if ($activeAttributes->isEmpty()) {
            $warnings[] = 'Aucune caractéristique personnalisée active n’est définie. Les produits pourront néanmoins utiliser leurs champs communs (nom, marque, description et variantes/prix).';
        }

        foreach ($activeAttributes as $attribute) {
            $label = sprintf(
                'La caractéristique « %s » (ID %d)',
                trim((string) $attribute->name) !== '' ? $attribute->name : '(sans nom)',
                $attribute->id
            );

            if (! is_string($attribute->code) || trim($attribute->code) === '') {
                $errors[] = "{$label} doit posséder un code non vide.";
            }
            if (! is_string($attribute->name) || trim($attribute->name) === '') {
                $errors[] = "Une caractéristique active doit posséder un nom non vide (ID {$attribute->id}).";
            }
            if (! in_array($attribute->data_type, AttributeTemplate::TYPES, true)) {
                $errors[] = "{$label} utilise un type de donnée non pris en charge.";

                continue;
            }

            if ($attribute->data_type === AttributeTemplate::TYPE_MEASUREMENT) {
                if (! is_string($attribute->unit_code) || trim($attribute->unit_code) === '') {
                    $errors[] = "{$label} est une mesure sans unité.";
                }
            } elseif ($attribute->unit_code !== null) {
                $errors[] = "{$label} possède une unité alors que son type n'est pas une mesure.";
            }

            if ($attribute->isChoiceType()) {
                $options = $attribute->options;
                if (! is_array($options) || $options === [] || ! array_is_list($options)) {
                    $errors[] = "{$label} doit proposer une liste d'options non vide et correctement structurée.";

                    continue;
                }

                $seenValues = [];
                foreach ($options as $option) {
                    if (! is_array($option)
                        || ! isset($option['value'], $option['label'])
                        || ! is_string($option['value'])
                        || trim($option['value']) === ''
                        || ! is_string($option['label'])
                        || trim($option['label']) === '') {
                        $errors[] = "{$label} contient une option sans code ou libellé valide.";

                        continue;
                    }
                    if (in_array($option['value'], $seenValues, true)) {
                        $errors[] = "{$label} contient plusieurs options avec le même code « {$option['value']} ».";

                        continue;
                    }
                    $seenValues[] = $option['value'];
                }
            } elseif ($attribute->options !== null) {
                $errors[] = "{$label} possède des options alors que son type ne prend pas de liste de choix.";
            }
        }

        $assignments = CategoryAttributeTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->orderBy('category_template_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $assignedAttributeIds = [];
        $categoriesWithAssignments = [];
        $validActiveAssignmentCount = 0;

        foreach ($assignments as $assignment) {
            $category = $categories->get((int) $assignment->category_template_id);

            // Associations d'une catégorie inactive : elles ne sont pas utilisées.
            if ($category !== null && ! $category->is_active) {
                continue;
            }
            if ($category === null) {
                $errors[] = "L'association de caractéristique ID {$assignment->id} référence une catégorie absente.";

                continue;
            }
            if (! $category->is_assignable) {
                $errors[] = "Une caractéristique est associée à la catégorie non sélectionnable « {$category->name} ».";
            }

            $attribute = $attributes->get((int) $assignment->attribute_template_id);
            if ($attribute === null) {
                $errors[] = "L'association ID {$assignment->id} référence une caractéristique absente.";

                continue;
            }
            if (! $attribute->is_active) {
                $errors[] = "La catégorie « {$category->name} » est associée à la caractéristique inactive « {$attribute->name} ».";

                continue;
            }
            if (! in_array($assignment->value_scope, [
                CategoryAttributeTemplate::SCOPE_PRODUCT,
                CategoryAttributeTemplate::SCOPE_VARIANT,
            ], true)) {
                $errors[] = "L'association ID {$assignment->id} possède un niveau d'application invalide.";

                continue;
            }
            if ((int) $assignment->sort_order < 0) {
                $errors[] = "L'association ID {$assignment->id} possède un ordre d'affichage négatif.";
            }

            $assignedAttributeIds[(int) $attribute->id] = true;
            $categoriesWithAssignments[(int) $category->id] = true;
            $validActiveAssignmentCount++;
        }

        foreach ($selectableCategories as $category) {
            if (! isset($categoriesWithAssignments[(int) $category->id])) {
                $warnings[] = "La catégorie « {$category->name} » ne possède aucune caractéristique personnalisée active.";
            }
        }
        foreach ($activeAttributes as $attribute) {
            if (! isset($assignedAttributeIds[(int) $attribute->id])) {
                $warnings[] = "La caractéristique « {$attribute->name} » n'est associée à aucune catégorie active.";
            }
        }

        return new BusinessDomainVersionValidationResult(
            isValid: $errors === [],
            errors: array_values(array_unique($errors)),
            warnings: array_values(array_unique($warnings)),
            counts: [
                'categories_total' => $categories->count(),
                'categories_active' => $activeCategories->count(),
                'categories_selectable' => $selectableCategories->count(),
                'attributes_total' => $attributes->count(),
                'attributes_active' => $activeAttributes->count(),
                'assignments_total' => $assignments->count(),
                'assignments_active' => $validActiveAssignmentCount,
            ],
        );
    }
}
