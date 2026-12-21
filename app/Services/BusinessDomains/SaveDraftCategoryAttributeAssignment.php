<?php

namespace App\Services\BusinessDomains;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Models\CategoryTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SaveDraftCategoryAttributeAssignment
{
    /**
     * Attach an active attribute to an active, selectable category in a draft.
     *
     * @param  array<string, mixed>  $settings
     */
    public function assign(
        CategoryTemplate|int $category,
        AttributeTemplate|int $attribute,
        array $settings = [],
    ): CategoryAttributeTemplate {
        $categoryId = $category instanceof CategoryTemplate
            ? (int) $category->getKey()
            : $category;
        $attributeId = $attribute instanceof AttributeTemplate
            ? (int) $attribute->getKey()
            : $attribute;

        $categorySnapshot = CategoryTemplate::query()->findOrFail($categoryId);
        $versionId = (int) $categorySnapshot->business_domain_version_id;

        return DB::transaction(function () use ($categoryId, $attributeId, $versionId, $settings): CategoryAttributeTemplate {
            $version = $this->lockDraftVersion($versionId);
            [$lockedCategory, $lockedAttribute] = $this->lockEligibleTargets(
                $version,
                $categoryId,
                $attributeId
            );

            $alreadyAssigned = CategoryAttributeTemplate::query()
                ->where('business_domain_version_id', $version->id)
                ->where('category_template_id', $lockedCategory->id)
                ->where('attribute_template_id', $lockedAttribute->id)
                ->exists();

            if ($alreadyAssigned) {
                throw ValidationException::withMessages([
                    'attribute_template_id' => 'Cette caractéristique est déjà associée à cette catégorie.',
                ]);
            }

            $validated = $this->validateSettings($settings);

            $assignment = $version->categoryAttributeTemplates()->create([
                'category_template_id' => $lockedCategory->id,
                'attribute_template_id' => $lockedAttribute->id,
                ...$validated,
            ]);

            return $assignment->refresh();
        }, 3);
    }

    /**
     * Change assignment settings without changing its category or attribute.
     *
     * @param  array<string, mixed>  $settings
     */
    public function update(
        CategoryAttributeTemplate|int $assignment,
        array $settings,
    ): CategoryAttributeTemplate {
        $assignmentId = $assignment instanceof CategoryAttributeTemplate
            ? (int) $assignment->getKey()
            : $assignment;

        $snapshot = CategoryAttributeTemplate::query()->findOrFail($assignmentId);
        $versionId = (int) $snapshot->business_domain_version_id;

        return DB::transaction(function () use ($assignmentId, $versionId, $settings): CategoryAttributeTemplate {
            $version = $this->lockDraftVersion($versionId);

            $lockedAssignment = CategoryAttributeTemplate::query()
                ->where('business_domain_version_id', $version->id)
                ->lockForUpdate()
                ->findOrFail($assignmentId);

            [$lockedCategory, $lockedAttribute] = $this->lockEligibleTargets(
                $version,
                (int) $lockedAssignment->category_template_id,
                (int) $lockedAssignment->attribute_template_id
            );

            if ($settings === []) {
                throw ValidationException::withMessages([
                    'assignment' => 'Aucun paramètre de l’association n’a été fourni.',
                ]);
            }

            $current = [
                'value_scope' => $lockedAssignment->value_scope,
                'is_required' => $lockedAssignment->is_required,
                'sort_order' => $lockedAssignment->sort_order,
            ];
            $validated = $this->validateSettings(array_replace($current, $settings));

            $lockedAssignment->fill($validated);
            $lockedAssignment->save();

            return $lockedAssignment->refresh();
        }, 3);
    }

    /**
     * Remove an association from a draft. The category and attribute remain.
     */
    public function unassign(CategoryAttributeTemplate|int $assignment): void
    {
        $assignmentId = $assignment instanceof CategoryAttributeTemplate
            ? (int) $assignment->getKey()
            : $assignment;

        $snapshot = CategoryAttributeTemplate::query()->findOrFail($assignmentId);
        $versionId = (int) $snapshot->business_domain_version_id;

        DB::transaction(function () use ($assignmentId, $versionId): void {
            $version = $this->lockDraftVersion($versionId);

            $lockedAssignment = CategoryAttributeTemplate::query()
                ->where('business_domain_version_id', $version->id)
                ->lockForUpdate()
                ->findOrFail($assignmentId);

            $lockedAssignment->delete();
        }, 3);
    }

    private function lockDraftVersion(int $versionId): BusinessDomainVersion
    {
        $version = BusinessDomainVersion::query()
            ->lockForUpdate()
            ->findOrFail($versionId);

        if ($version->status !== BusinessDomainVersion::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'business_domain_version_id' => 'Seule une version en brouillon peut recevoir des modifications d’associations.',
            ]);
        }

        return $version;
    }

    /**
     * @return array{0: CategoryTemplate, 1: AttributeTemplate}
     */
    private function lockEligibleTargets(
        BusinessDomainVersion $version,
        int $categoryId,
        int $attributeId,
    ): array {
        $category = CategoryTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->lockForUpdate()
            ->find($categoryId);

        if ($category === null) {
            throw ValidationException::withMessages([
                'category_template_id' => 'La catégorie doit appartenir à la version brouillon sélectionnée.',
            ]);
        }

        $attribute = AttributeTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->lockForUpdate()
            ->find($attributeId);

        if ($attribute === null) {
            throw ValidationException::withMessages([
                'attribute_template_id' => 'La caractéristique doit appartenir à la même version brouillon que la catégorie.',
            ]);
        }

        if (! $category->is_active) {
            throw ValidationException::withMessages([
                'category_template_id' => 'Une caractéristique ne peut être associée qu’à une catégorie active.',
            ]);
        }

        if (! $category->is_assignable) {
            throw ValidationException::withMessages([
                'category_template_id' => 'Une caractéristique ne peut être associée qu’à une catégorie finale sélectionnable.',
            ]);
        }

        if (! $attribute->is_active) {
            throw ValidationException::withMessages([
                'attribute_template_id' => 'Une caractéristique inactive ne peut pas être associée à une catégorie.',
            ]);
        }

        return [$category, $attribute];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array{value_scope: string, is_required: bool, sort_order: int}
     */
    private function validateSettings(array $settings): array
    {
        $input = array_replace([
            'value_scope' => CategoryAttributeTemplate::SCOPE_PRODUCT,
            'is_required' => false,
            'sort_order' => 0,
        ], $settings);

        return Validator::make($input, [
            'value_scope' => [
                'required',
                'string',
                Rule::in([
                    CategoryAttributeTemplate::SCOPE_PRODUCT,
                    CategoryAttributeTemplate::SCOPE_VARIANT,
                ]),
            ],
            'is_required' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
        ])->validate();
    }
}
