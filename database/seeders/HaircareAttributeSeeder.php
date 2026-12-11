<?php

namespace Database\Seeders;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Models\CategoryTemplate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HaircareAttributeSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $domain = BusinessDomain::query()->where('code', 'haircare')->firstOrFail();
            $version = BusinessDomainVersion::query()
                ->where('business_domain_id', $domain->id)
                ->where('version', '1.0.0')
                ->firstOrFail();

            // Published configurations are immutable: a seeder rerun must not alter them.
            if ($version->status !== BusinessDomainVersion::STATUS_DRAFT) {
                return;
            }

            $definitions = $this->definitions();
            $attributes = [];

            foreach ($definitions as $definition) {
                $attributes[$definition['code']] = AttributeTemplate::updateOrCreate(
                    [
                        'business_domain_version_id' => $version->id,
                        'code' => $definition['code'],
                    ],
                    $definition
                );
            }

            $categories = CategoryTemplate::query()
                ->where('business_domain_version_id', $version->id)
                ->where('is_assignable', true)
                ->get()
                ->keyBy('code');

            $this->assertExpectedCategoriesExist($categories->keys()->all());

            foreach ($this->categoryMap() as $categoryCode => $attributeCodes) {
                $category = $categories->get($categoryCode);

                foreach ($attributeCodes as $order => [$attributeCode, $scope, $required]) {
                    CategoryAttributeTemplate::updateOrCreate(
                        [
                            'category_template_id' => $category->id,
                            'attribute_template_id' => $attributes[$attributeCode]->id,
                        ],
                        [
                            'business_domain_version_id' => $version->id,
                            'value_scope' => $scope,
                            'is_required' => $required,
                            'sort_order' => $order + 1,
                        ]
                    );
                }
            }
        });
    }

    private function definitions(): array
    {
        return [
            [
                'code' => 'fiber_nature',
                'name' => 'Nature de la fibre',
                'description' => 'Nature de la matière constituant la mèche, l’extension ou le postiche.',
                'data_type' => AttributeTemplate::TYPE_SINGLE_SELECT,
                'unit_code' => null,
                'options' => [
                    ['value' => 'human_hair', 'label' => 'Cheveux humains'],
                    ['value' => 'synthetic', 'label' => 'Fibre synthétique'],
                    ['value' => 'mixed', 'label' => 'Mélange'],
                    ['value' => 'unconfirmed', 'label' => 'Non confirmé'],
                ],
                'is_active' => true,
            ],
            [
                'code' => 'packaging_claim',
                'name' => 'Mention d’emballage',
                'description' => 'Mention commerciale reproduite telle qu’elle apparaît sur l’emballage.',
                'data_type' => AttributeTemplate::TYPE_TEXT,
                'unit_code' => null,
                'options' => null,
                'is_active' => true,
            ],
            [
                'code' => 'texture_style',
                'name' => 'Texture / style',
                'description' => 'Texture ou style annoncé pour une variante commercialisée de mèches ou d’extensions.',
                'data_type' => AttributeTemplate::TYPE_SINGLE_SELECT,
                'unit_code' => null,
                'options' => [
                    ['value' => 'body_wave', 'label' => 'Body Wave'],
                    ['value' => 'loose_wave', 'label' => 'Loose Wave'],
                    ['value' => 'jerry_curl', 'label' => 'Jerry Curl'],
                    ['value' => 'yaki', 'label' => 'Yaki'],
                    ['value' => 'kinky', 'label' => 'Kinky'],
                    ['value' => 'curly', 'label' => 'Curly'],
                    ['value' => 'straight', 'label' => 'Straight'],
                    ['value' => 'other', 'label' => 'Autre'],
                ],
                'is_active' => true,
            ],
            [
                'code' => 'color_code',
                'name' => 'Couleur / code couleur',
                'description' => 'Couleur ou code couleur imprimé sur l’emballage, par exemple T1B/27#.',
                'data_type' => AttributeTemplate::TYPE_TEXT,
                'unit_code' => null,
                'options' => null,
                'is_active' => true,
            ],
            [
                'code' => 'length',
                'name' => 'Longueur',
                'description' => 'Longueur de l’unité commercialisée, normalisée en pouces.',
                'data_type' => AttributeTemplate::TYPE_MEASUREMENT,
                'unit_code' => 'in',
                'options' => null,
                'is_active' => true,
            ],
            [
                'code' => 'net_weight',
                'name' => 'Poids net',
                'description' => 'Poids net indiqué par le fabricant ou mesuré pour l’unité commercialisée, lorsque disponible.',
                'data_type' => AttributeTemplate::TYPE_MEASUREMENT,
                'unit_code' => 'g',
                'options' => null,
                'is_active' => true,
            ],
            [
                'code' => 'accessory_material',
                'name' => 'Matière de l’accessoire',
                'description' => 'Matière déclarée ou observée pour un accessoire capillaire.',
                'data_type' => AttributeTemplate::TYPE_TEXT,
                'unit_code' => null,
                'options' => null,
                'is_active' => true,
            ],
            [
                'code' => 'size_label',
                'name' => 'Taille',
                'description' => 'Taille commerciale indiquée pour l’accessoire.',
                'data_type' => AttributeTemplate::TYPE_TEXT,
                'unit_code' => null,
                'options' => null,
                'is_active' => true,
            ],
            [
                'code' => 'pieces_per_pack',
                'name' => 'Nombre de pièces par paquet',
                'description' => 'Nombre de pièces ou d’éléments inclus dans une unité commercialisée.',
                'data_type' => AttributeTemplate::TYPE_INTEGER,
                'unit_code' => null,
                'options' => null,
                'is_active' => true,
            ],
            [
                'code' => 'target_hair_types',
                'name' => 'Types de cheveux ciblés',
                'description' => 'Types de cheveux explicitement visés par les indications du produit.',
                'data_type' => AttributeTemplate::TYPE_MULTI_SELECT,
                'unit_code' => null,
                'options' => [
                    ['value' => 'natural', 'label' => 'Cheveux naturels'],
                    ['value' => 'relaxed', 'label' => 'Cheveux défrisés'],
                    ['value' => 'dry', 'label' => 'Cheveux secs'],
                    ['value' => 'damaged', 'label' => 'Cheveux abîmés'],
                    ['value' => 'all_types', 'label' => 'Tous types de cheveux'],
                ],
                'is_active' => true,
            ],
            [
                'code' => 'application_area',
                'name' => 'Zone d’application',
                'description' => 'Zone d’application mentionnée par le fabricant.',
                'data_type' => AttributeTemplate::TYPE_SINGLE_SELECT,
                'unit_code' => null,
                'options' => [
                    ['value' => 'hair', 'label' => 'Cheveux'],
                    ['value' => 'scalp', 'label' => 'Cuir chevelu'],
                    ['value' => 'hair_and_scalp', 'label' => 'Cheveux et cuir chevelu'],
                    ['value' => 'extensions', 'label' => 'Mèches / extensions'],
                ],
                'is_active' => true,
            ],
            [
                'code' => 'advertised_benefits',
                'name' => 'Bénéfices annoncés',
                'description' => 'Bénéfices commerciaux annoncés par le fabricant, sans les présenter comme prouvés.',
                'data_type' => AttributeTemplate::TYPE_MULTI_SELECT,
                'unit_code' => null,
                'options' => [
                    ['value' => 'hydration', 'label' => 'Hydratation'],
                    ['value' => 'nourishment', 'label' => 'Nutrition'],
                    ['value' => 'shine', 'label' => 'Brillance'],
                    ['value' => 'hold', 'label' => 'Fixation'],
                    ['value' => 'anti_breakage', 'label' => 'Anti-casse'],
                    ['value' => 'fortifying', 'label' => 'Fortifiant / densifiant annoncé'],
                    ['value' => 'smoothing', 'label' => 'Lissage / douceur'],
                    ['value' => 'curl_definition', 'label' => 'Définition des boucles'],
                ],
                'is_active' => true,
            ],
            [
                'code' => 'volume',
                'name' => 'Volume',
                'description' => 'Volume de l’unité commercialisée, normalisé en millilitres.',
                'data_type' => AttributeTemplate::TYPE_MEASUREMENT,
                'unit_code' => 'ml',
                'options' => null,
                'is_active' => true,
            ],
            [
                'code' => 'relaxer_strength',
                'name' => 'Force du défrisant',
                'description' => 'Force ou intensité explicitement indiquée par le fabricant.',
                'data_type' => AttributeTemplate::TYPE_SINGLE_SELECT,
                'unit_code' => null,
                'options' => [
                    ['value' => 'mild', 'label' => 'Mild'],
                    ['value' => 'regular', 'label' => 'Regular'],
                    ['value' => 'super', 'label' => 'Super'],
                ],
                'is_active' => true,
            ],
            [
                'code' => 'hold_strength',
                'name' => 'Force de fixation',
                'description' => 'Niveau de fixation annoncé pour le produit coiffant.',
                'data_type' => AttributeTemplate::TYPE_SINGLE_SELECT,
                'unit_code' => null,
                'options' => [
                    ['value' => 'light', 'label' => 'Légère'],
                    ['value' => 'medium', 'label' => 'Moyenne'],
                    ['value' => 'strong', 'label' => 'Forte'],
                    ['value' => 'extra_strong', 'label' => 'Très forte'],
                ],
                'is_active' => true,
            ],
        ];
    }

    /**
     * Mapping of final categories to their attributes.
     * Each tuple contains [attribute code, value scope, required].
     */
    private function categoryMap(): array
    {
        $map = [];

        $extensionCategories = [
            'meches-pour-crochet',
            'tissages-sur-trame',
            'fibres-et-meches-a-tresser',
            'postiches',
        ];

        foreach ($extensionCategories as $categoryCode) {
            $map[$categoryCode] = [
                ['fiber_nature', 'product', true],
                ['packaging_claim', 'product', false],
                ['texture_style', 'variant', false],
                ['color_code', 'variant', false],
                ['length', 'variant', false],
                ['net_weight', 'variant', false],
            ];
        }

        // A retail pack may disclose its number of pieces independently of its length.
        $map['fibres-et-meches-a-tresser'][] = ['pieces_per_pack', 'variant', false];

        $accessoryCategories = [
            'bonnets-et-filets',
            'accessoires-coiffure-pose',
        ];

        foreach ($accessoryCategories as $categoryCode) {
            $map[$categoryCode] = [
                ['accessory_material', 'product', false],
                ['color_code', 'variant', false],
                ['size_label', 'variant', false],
                ['pieces_per_pack', 'variant', false],
            ];
        }

        $commonHairProductAttributes = [
            ['target_hair_types', 'product', false],
            ['application_area', 'product', false],
            ['advertised_benefits', 'product', false],
            ['volume', 'variant', false],
            ['net_weight', 'variant', false],
        ];

        $standardProductCategories = [
            'shampoings',
            'apres-shampoings-conditionneurs',
            'cremes-nourrissantes-hair-food',
            'huiles-et-serums-capillaires',
            'soins-cuir-chevelu-fortifiants',
        ];

        foreach ($standardProductCategories as $categoryCode) {
            $map[$categoryCode] = $commonHairProductAttributes;
        }

        $map['cremes-defrisantes-relaxers'] = [
            ['target_hair_types', 'product', false],
            ['application_area', 'product', false],
            ['advertised_benefits', 'product', false],
            ['relaxer_strength', 'product', false],
            ['volume', 'variant', false],
            ['net_weight', 'variant', false],
        ];

        $stylingCategories = [
            'gels-coiffants',
            'mousses-coiffantes',
            'laques-et-fixateurs',
        ];

        foreach ($stylingCategories as $categoryCode) {
            $map[$categoryCode] = [
                ['target_hair_types', 'product', false],
                ['application_area', 'product', false],
                ['advertised_benefits', 'product', false],
                ['hold_strength', 'product', false],
                ['volume', 'variant', false],
                ['net_weight', 'variant', false],
            ];
        }

        // net_weight is deliberately available here too, as validated in the catalogue review.
        $map['sprays-brillance-glossifiants'] = [
            ['target_hair_types', 'product', false],
            ['application_area', 'product', false],
            ['advertised_benefits', 'product', false],
            ['volume', 'variant', false],
            ['net_weight', 'variant', false],
        ];

        return $map;
    }

    private function assertExpectedCategoriesExist(array $existingCodes): void
    {
        $missing = array_diff(array_keys($this->categoryMap()), $existingCodes);

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'category_templates' => 'Catégories finales manquantes dans le domaine capillaire : '.implode(', ', $missing),
            ]);
        }
    }
}
