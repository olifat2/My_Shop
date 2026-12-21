<?php

namespace App\Services\BusinessDomains;

use App\Models\BusinessDomainVersion;
use App\Models\CategoryTemplate;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SaveDraftCategoryTemplate
{
    /**
     * Create a category inside a draft business domain version.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(BusinessDomainVersion|int $version, array $attributes): CategoryTemplate
    {
        $versionId = $version instanceof BusinessDomainVersion
            ? (int) $version->getKey()
            : $version;

        return DB::transaction(function () use ($versionId, $attributes): CategoryTemplate {
            $draftVersion = $this->lockDraftVersion($versionId);
            $validated = $this->validateAttributes($attributes, $versionId);

            $category = $draftVersion->categoryTemplates()->create($validated);

            return $category->refresh();
        }, 3);
    }

    /**
     * Update a category without allowing it to leave its business domain version.
     *
     * Deactivation is preferred to physical deletion so category history and
     * references remain intact while a draft is being prepared.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(CategoryTemplate|int $category, array $attributes): CategoryTemplate
    {
        $categoryId = $category instanceof CategoryTemplate
            ? (int) $category->getKey()
            : $category;

        $persistedCategory = CategoryTemplate::query()->findOrFail($categoryId);
        $versionId = (int) $persistedCategory->business_domain_version_id;

        return DB::transaction(function () use ($categoryId, $versionId, $attributes): CategoryTemplate {
            $draftVersion = $this->lockDraftVersion($versionId);

            $lockedCategory = CategoryTemplate::query()
                ->where('business_domain_version_id', $draftVersion->id)
                ->lockForUpdate()
                ->findOrFail($categoryId);

            $validated = $this->validateAttributes($attributes, $versionId, $categoryId);

            if ($validated === []) {
                throw ValidationException::withMessages([
                    'category' => 'Aucune modification de catégorie valide n’a été fournie.',
                ]);
            }

            $lockedCategory->fill($validated);
            $lockedCategory->save();

            return $lockedCategory->refresh();
        }, 3);
    }

    private function lockDraftVersion(int $versionId): BusinessDomainVersion
    {
        $version = BusinessDomainVersion::query()
            ->lockForUpdate()
            ->findOrFail($versionId);

        if ($version->status !== BusinessDomainVersion::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'business_domain_version_id' => 'Seule une version en brouillon peut recevoir des modifications de catégories.',
            ]);
        }

        return $version;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function validateAttributes(
        array $attributes,
        int $versionId,
        ?int $categoryId = null,
    ): array {
        $codeRule = Rule::unique('category_templates', 'code')->where(
            static function (Builder $query) use ($versionId): void {
                $query->where('business_domain_version_id', $versionId);
            }
        );
        $slugRule = Rule::unique('category_templates', 'slug')->where(
            static function (Builder $query) use ($versionId): void {
                $query->where('business_domain_version_id', $versionId);
            }
        );

        if ($categoryId !== null) {
            $codeRule->ignore($categoryId);
            $slugRule->ignore($categoryId);
        }

        $parentRule = Rule::exists('category_templates', 'id')->where(
            static function (Builder $query) use ($versionId): void {
                $query->where('business_domain_version_id', $versionId);
            }
        );

        $presence = $categoryId === null
            ? ['required']
            : ['sometimes', 'required'];

        return Validator::make($attributes, [
            'code' => [...$presence, 'string', 'max:60', $codeRule],
            'name' => [...$presence, 'string', 'max:150'],
            'slug' => [...$presence, 'string', 'max:160', $slugRule],
            'description' => ['sometimes', 'nullable', 'string'],
            'parent_id' => ['sometimes', 'nullable', 'integer', $parentRule],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_assignable' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ])->validate();
    }
}
