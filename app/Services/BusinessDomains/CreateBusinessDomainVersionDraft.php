<?php

namespace App\Services\BusinessDomains;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Models\CategoryTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CreateBusinessDomainVersionDraft
{
    public function handle(
        BusinessDomain $domain,
        string $versionNumber,
        BusinessDomainVersion $sourceVersion,
        ?string $releaseNotes = null,
    ): BusinessDomainVersion {
        $validated = Validator::make([
            'version' => trim($versionNumber),
            'release_notes' => $releaseNotes,
        ], [
            'version' => ['required', 'string', 'max:30'],
            'release_notes' => ['nullable', 'string'],
        ])->validate();

        return DB::transaction(function () use ($domain, $sourceVersion, $validated): BusinessDomainVersion {
            $lockedDomain = BusinessDomain::query()
                ->whereKey($domain->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedDomain === null) {
                throw ValidationException::withMessages([
                    'business_domain_id' => 'Le domaine métier sélectionné est introuvable.',
                ]);
            }

            $versionAlreadyExists = $lockedDomain->versions()
                ->where('version', $validated['version'])
                ->exists();

            if ($versionAlreadyExists) {
                throw ValidationException::withMessages([
                    'version' => 'Cette version existe déjà pour le domaine sélectionné.',
                ]);
            }

            $lockedSourceVersion = BusinessDomainVersion::query()
                ->whereKey($sourceVersion->getKey())
                ->where('business_domain_id', $lockedDomain->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedSourceVersion === null) {
                throw ValidationException::withMessages([
                    'source_version' => 'La version source doit appartenir au domaine sélectionné.',
                ]);
            }

            if ($lockedSourceVersion->status !== BusinessDomainVersion::STATUS_PUBLISHED) {
                throw ValidationException::withMessages([
                    'source_version' => 'Seule une version publiée peut servir de base à une nouvelle version.',
                ]);
            }

            $notes = isset($validated['release_notes'])
                ? trim($validated['release_notes'])
                : null;

            $draftVersion = $lockedDomain->versions()->create([
                'version' => $validated['version'],
                'status' => BusinessDomainVersion::STATUS_DRAFT,
                'is_default_for_new_stores' => false,
                'release_notes' => $notes !== '' ? $notes : null,
                'published_at' => null,
            ]);

            $categoryIds = $this->copyCategories($lockedSourceVersion, $draftVersion);
            $attributeIds = $this->copyAttributes($lockedSourceVersion, $draftVersion);

            $this->copyCategoryAttributeAssignments(
                $lockedSourceVersion,
                $draftVersion,
                $categoryIds,
                $attributeIds,
            );

            return $draftVersion->refresh();
        }, 3);
    }

    /**
     * @return array<int, int> Maps source category IDs to draft category IDs.
     */
    private function copyCategories(
        BusinessDomainVersion $sourceVersion,
        BusinessDomainVersion $draftVersion,
    ): array {
        $sourceCategories = CategoryTemplate::query()
            ->where('business_domain_version_id', $sourceVersion->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $categoryIds = [];

        foreach ($sourceCategories->filter(
            fn (CategoryTemplate $category): bool => $category->parent_id === null
        ) as $sourceCategory) {
            $draftCategory = CategoryTemplate::query()->create([
                'business_domain_version_id' => $draftVersion->id,
                'parent_id' => null,
                'code' => $sourceCategory->code,
                'name' => $sourceCategory->name,
                'slug' => $sourceCategory->slug,
                'description' => $sourceCategory->description,
                'sort_order' => $sourceCategory->sort_order,
                'is_assignable' => $sourceCategory->is_assignable,
                'is_active' => $sourceCategory->is_active,
            ]);

            $categoryIds[(int) $sourceCategory->id] = (int) $draftCategory->id;
        }

        foreach ($sourceCategories->filter(
            fn (CategoryTemplate $category): bool => $category->parent_id !== null
        ) as $sourceCategory) {
            $parentId = $categoryIds[(int) $sourceCategory->parent_id] ?? null;

            if ($parentId === null) {
                throw ValidationException::withMessages([
                    'categories' => 'La hiérarchie source contient une catégorie parente qui ne peut pas être copiée.',
                ]);
            }

            $draftCategory = CategoryTemplate::query()->create([
                'business_domain_version_id' => $draftVersion->id,
                'parent_id' => $parentId,
                'code' => $sourceCategory->code,
                'name' => $sourceCategory->name,
                'slug' => $sourceCategory->slug,
                'description' => $sourceCategory->description,
                'sort_order' => $sourceCategory->sort_order,
                'is_assignable' => $sourceCategory->is_assignable,
                'is_active' => $sourceCategory->is_active,
            ]);

            $categoryIds[(int) $sourceCategory->id] = (int) $draftCategory->id;
        }

        return $categoryIds;
    }

    /**
     * @return array<int, int> Maps source attribute IDs to draft attribute IDs.
     */
    private function copyAttributes(
        BusinessDomainVersion $sourceVersion,
        BusinessDomainVersion $draftVersion,
    ): array {
        $sourceAttributes = AttributeTemplate::query()
            ->where('business_domain_version_id', $sourceVersion->id)
            ->orderBy('id')
            ->get();

        $attributeIds = [];

        foreach ($sourceAttributes as $sourceAttribute) {
            $draftAttribute = AttributeTemplate::query()->create([
                'business_domain_version_id' => $draftVersion->id,
                'code' => $sourceAttribute->code,
                'name' => $sourceAttribute->name,
                'description' => $sourceAttribute->description,
                'data_type' => $sourceAttribute->data_type,
                'unit_code' => $sourceAttribute->unit_code,
                'options' => $sourceAttribute->options,
                'is_active' => $sourceAttribute->is_active,
            ]);

            $attributeIds[(int) $sourceAttribute->id] = (int) $draftAttribute->id;
        }

        return $attributeIds;
    }

    /**
     * @param  array<int, int>  $categoryIds
     * @param  array<int, int>  $attributeIds
     */
    private function copyCategoryAttributeAssignments(
        BusinessDomainVersion $sourceVersion,
        BusinessDomainVersion $draftVersion,
        array $categoryIds,
        array $attributeIds,
    ): void {
        $sourceAssignments = CategoryAttributeTemplate::query()
            ->where('business_domain_version_id', $sourceVersion->id)
            ->orderBy('category_template_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        foreach ($sourceAssignments as $sourceAssignment) {
            $categoryId = $categoryIds[(int) $sourceAssignment->category_template_id] ?? null;
            $attributeId = $attributeIds[(int) $sourceAssignment->attribute_template_id] ?? null;

            if ($categoryId === null || $attributeId === null) {
                throw ValidationException::withMessages([
                    'assignments' => 'Une association source référence une catégorie ou une caractéristique qui ne peut pas être copiée.',
                ]);
            }

            CategoryAttributeTemplate::query()->create([
                'business_domain_version_id' => $draftVersion->id,
                'category_template_id' => $categoryId,
                'attribute_template_id' => $attributeId,
                'value_scope' => $sourceAssignment->value_scope,
                'is_required' => $sourceAssignment->is_required,
                'sort_order' => $sourceAssignment->sort_order,
            ]);
        }
    }
}
