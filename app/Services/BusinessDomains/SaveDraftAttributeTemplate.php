<?php

namespace App\Services\BusinessDomains;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomainVersion;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SaveDraftAttributeTemplate
{
    /**
     * Create an attribute inside a draft business domain version.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(BusinessDomainVersion|int $version, array $attributes): AttributeTemplate
    {
        $versionId = $version instanceof BusinessDomainVersion
            ? (int) $version->getKey()
            : $version;

        return DB::transaction(function () use ($versionId, $attributes): AttributeTemplate {
            $draftVersion = $this->lockDraftVersion($versionId);
            $validated = $this->validateAttributes($attributes, $versionId);

            $attribute = $draftVersion->attributeTemplates()->create($validated);

            return $attribute->refresh();
        }, 3);
    }

    /**
     * Update an attribute while keeping it attached to its original version.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(AttributeTemplate|int $attribute, array $attributes): AttributeTemplate
    {
        $attributeId = $attribute instanceof AttributeTemplate
            ? (int) $attribute->getKey()
            : $attribute;

        $persistedAttribute = AttributeTemplate::query()->findOrFail($attributeId);
        $versionId = (int) $persistedAttribute->business_domain_version_id;

        return DB::transaction(function () use ($attributeId, $versionId, $attributes): AttributeTemplate {
            $draftVersion = $this->lockDraftVersion($versionId);

            $lockedAttribute = AttributeTemplate::query()
                ->where('business_domain_version_id', $draftVersion->id)
                ->lockForUpdate()
                ->findOrFail($attributeId);

            if ($attributes === []) {
                throw ValidationException::withMessages([
                    'attribute' => 'Aucune modification de caractéristique n’a été fournie.',
                ]);
            }

            // Validate the complete resulting state, not only the submitted patch.
            $current = [
                'code' => $lockedAttribute->code,
                'name' => $lockedAttribute->name,
                'description' => $lockedAttribute->description,
                'data_type' => $lockedAttribute->data_type,
                'unit_code' => $lockedAttribute->unit_code,
                'options' => $lockedAttribute->options,
                'is_active' => $lockedAttribute->is_active,
            ];
            $validated = $this->validateAttributes(
                array_replace($current, $attributes),
                $versionId,
                $attributeId
            );

            $lockedAttribute->fill($validated);
            $lockedAttribute->save();

            return $lockedAttribute->refresh();
        }, 3);
    }

    /**
     * Deactivate an attribute without deleting historical references.
     */
    public function deactivate(AttributeTemplate|int $attribute): AttributeTemplate
    {
        return $this->update($attribute, ['is_active' => false]);
    }

    private function lockDraftVersion(int $versionId): BusinessDomainVersion
    {
        $version = BusinessDomainVersion::query()
            ->lockForUpdate()
            ->findOrFail($versionId);

        if ($version->status !== BusinessDomainVersion::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'business_domain_version_id' => 'Seule une version en brouillon peut recevoir des modifications de caractéristiques.',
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
        ?int $attributeId = null,
    ): array {
        $codeRule = Rule::unique('attribute_templates', 'code')->where(
            static function (Builder $query) use ($versionId): void {
                $query->where('business_domain_version_id', $versionId);
            }
        );

        if ($attributeId !== null) {
            $codeRule->ignore($attributeId);
        }

        $rules = [
            'code' => ['required', 'string', 'max:80', $codeRule],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
            'data_type' => ['required', 'string', Rule::in(AttributeTemplate::TYPES)],
            'unit_code' => ['sometimes', 'nullable', 'string', 'max:20'],
            'options' => ['sometimes', 'nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
        ];

        $validated = Validator::make($attributes, $rules)->validate();

        // AttributeTemplate's model events enforce the type/unit/options contract
        // again at persistence time, including writes made outside this service.
        return $validated;
    }
}
