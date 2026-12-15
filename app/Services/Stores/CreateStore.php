<?php

namespace App\Services\Stores;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryTemplate;
use App\Models\Store;
use App\Models\StoreCategory;
use App\Models\StoreUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CreateStore
{
    /**
     * Create a store, its initial manager membership and its local categories
     * as one atomic operation.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $manager, array $attributes): Store
    {
        if (! $manager->exists) {
            throw ValidationException::withMessages([
                'user' => 'La gérante doit correspondre à un compte utilisateur enregistré.',
            ]);
        }

        $validated = Validator::make($attributes, [
            'business_domain_version_id' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:160', 'unique:stores,slug'],
            'description' => ['nullable', 'string'],
        ])->validate();

        return DB::transaction(function () use ($manager, $validated): Store {
            $version = BusinessDomainVersion::query()
                ->whereKey($validated['business_domain_version_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($version->status !== BusinessDomainVersion::STATUS_PUBLISHED) {
                throw ValidationException::withMessages([
                    'business_domain_version_id' => 'La boutique doit être rattachée à une version de domaine publiée.',
                ]);
            }

            $domain = BusinessDomain::query()
                ->whereKey($version->business_domain_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $domain->is_active) {
                throw ValidationException::withMessages([
                    'business_domain_version_id' => 'Le domaine métier est inactif et ne peut pas être attribué à une nouvelle boutique.',
                ]);
            }

            $store = Store::query()->create([
                'business_domain_version_id' => $version->id,
                'name' => $validated['name'],
                'slug' => $validated['slug'],
                'description' => $validated['description'] ?? null,
                'is_active' => true,
            ]);

            StoreUser::query()->create([
                'store_id' => $store->id,
                'user_id' => $manager->getKey(),
                'role' => StoreUser::ROLE_MANAGER,
                'is_active' => true,
            ]);

            $this->copyActiveCategoryTemplates($store, $version->id);

            return $store->load([
                'domainVersion',
                'storeUsers.user',
                'categories.parent',
                'categories.categoryTemplate',
            ]);
        }, 3);
    }

    private function copyActiveCategoryTemplates(Store $store, int $versionId): void
    {
        $templates = CategoryTemplate::query()
            ->where('business_domain_version_id', $versionId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($templates->isEmpty()) {
            throw ValidationException::withMessages([
                'categories' => 'La version de domaine publiée ne possède aucune catégorie active à proposer.',
            ]);
        }

        $templatesById = $templates->keyBy(fn (CategoryTemplate $template): int => (int) $template->id);

        foreach ($templates as $template) {
            if ($template->parent_id === null) {
                continue;
            }

            $parent = $templatesById->get((int) $template->parent_id);

            if ($parent === null) {
                throw ValidationException::withMessages([
                    'categories' => 'Une catégorie active dépend d’une catégorie parente inactive ou absente.',
                ]);
            }

            if ($parent->parent_id !== null || $parent->is_assignable) {
                throw ValidationException::withMessages([
                    'categories' => 'La hiérarchie des catégories modèles dépasse deux niveaux ou possède une famille sélectionnable.',
                ]);
            }

            if (! $template->is_assignable) {
                throw ValidationException::withMessages([
                    'categories' => 'Une catégorie enfant doit être sélectionnable.',
                ]);
            }
        }

        $localIdsByTemplateId = [];

        // Create root categories first, so local children can reference local parents.
        foreach ($templates->whereNull('parent_id') as $template) {
            $local = $this->createLocalCategory($store, $versionId, $template, null);
            $localIdsByTemplateId[(int) $template->id] = (int) $local->id;
        }

        // The validated source hierarchy is at most two levels deep.
        foreach ($templates->whereNotNull('parent_id') as $template) {
            $parentLocalId = $localIdsByTemplateId[(int) $template->parent_id] ?? null;

            if ($parentLocalId === null) {
                throw ValidationException::withMessages([
                    'categories' => 'Impossible de reconstruire la hiérarchie locale des catégories.',
                ]);
            }

            $local = $this->createLocalCategory($store, $versionId, $template, $parentLocalId);
            $localIdsByTemplateId[(int) $template->id] = (int) $local->id;
        }
    }

    private function createLocalCategory(
        Store $store,
        int $versionId,
        CategoryTemplate $template,
        ?int $parentLocalId
    ): StoreCategory {
        return StoreCategory::query()->create([
            'store_id' => $store->id,
            'business_domain_version_id' => $versionId,
            'category_template_id' => $template->id,
            'parent_id' => $parentLocalId,
            'code' => $template->code,
            'name' => $template->name,
            'slug' => $template->slug,
            'description' => $template->description,
            'sort_order' => $template->sort_order,
            'is_assignable' => $template->is_assignable,
            'is_active' => $template->is_active,
        ]);
    }
}
