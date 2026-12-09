<?php

namespace Database\Seeders;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryTemplate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HaircareDomainSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $domain = BusinessDomain::firstOrCreate(
                ['code' => 'haircare'],
                [
                    'name' => 'Mèches et produits capillaires',
                    'description' => 'Domaine métier dédié aux mèches, extensions, accessoires et produits capillaires.',
                    'is_active' => true,
                ]
            );

            $version = BusinessDomainVersion::firstOrCreate(
                [
                    'business_domain_id' => $domain->id,
                    'version' => '1.0.0',
                ],
                [
                    'status' => BusinessDomainVersion::STATUS_DRAFT,
                    'is_default_for_new_stores' => false,
                    'release_notes' => 'Configuration initiale du domaine capillaire.',
                ]
            );

            // A published/deprecated version must never be altered by a seeder rerun.
            if ($version->status !== BusinessDomainVersion::STATUS_DRAFT) {
                return;
            }

            $families = [
                [
                    'code' => 'meches-et-extensions',
                    'name' => 'Mèches et extensions',
                    'children' => [
                        ['code' => 'meches-pour-crochet', 'name' => 'Mèches pour crochet (Crochet Braids)'],
                        ['code' => 'tissages-sur-trame', 'name' => 'Tissages sur trame (Weaves)'],
                        ['code' => 'fibres-et-meches-a-tresser', 'name' => 'Fibres et mèches à tresser'],
                        ['code' => 'postiches', 'name' => 'Postiches'],
                    ],
                ],
                [
                    'code' => 'accessoires-capillaires',
                    'name' => 'Accessoires capillaires',
                    'children' => [
                        ['code' => 'bonnets-et-filets', 'name' => 'Bonnets et filets'],
                        ['code' => 'accessoires-coiffure-pose', 'name' => 'Accessoires de coiffure et de pose'],
                    ],
                ],
                [
                    'code' => 'lavage-et-nettoyage',
                    'name' => 'Lavage et nettoyage',
                    'children' => [
                        ['code' => 'shampoings', 'name' => 'Shampoings'],
                    ],
                ],
                [
                    'code' => 'soins-et-conditionnement',
                    'name' => 'Soins et conditionnement',
                    'children' => [
                        ['code' => 'apres-shampoings-conditionneurs', 'name' => 'Après-shampoings et conditionneurs'],
                        ['code' => 'cremes-nourrissantes-hair-food', 'name' => 'Crèmes nourrissantes et Hair Food'],
                        ['code' => 'huiles-et-serums-capillaires', 'name' => 'Huiles et sérums capillaires'],
                        ['code' => 'soins-cuir-chevelu-fortifiants', 'name' => 'Soins du cuir chevelu et fortifiants'],
                    ],
                ],
                [
                    'code' => 'defrisage-et-traitements-chimiques',
                    'name' => 'Défrisage et traitements chimiques',
                    'children' => [
                        ['code' => 'cremes-defrisantes-relaxers', 'name' => 'Crèmes défrisantes / Relaxers'],
                    ],
                ],
                [
                    'code' => 'coiffage-et-fixation',
                    'name' => 'Coiffage et fixation',
                    'children' => [
                        ['code' => 'gels-coiffants', 'name' => 'Gels coiffants'],
                        ['code' => 'mousses-coiffantes', 'name' => 'Mousses coiffantes'],
                        ['code' => 'laques-et-fixateurs', 'name' => 'Laques et fixateurs'],
                    ],
                ],
                [
                    'code' => 'finition-et-brillance',
                    'name' => 'Finition et brillance',
                    'children' => [
                        ['code' => 'sprays-brillance-glossifiants', 'name' => 'Sprays de brillance et glossifiants'],
                    ],
                ],
            ];

            foreach ($families as $familyOrder => $familyData) {
                $root = CategoryTemplate::updateOrCreate(
                    [
                        'business_domain_version_id' => $version->id,
                        'code' => $familyData['code'],
                    ],
                    [
                        'parent_id' => null,
                        'name' => $familyData['name'],
                        'slug' => $familyData['code'],
                        'description' => null,
                        'sort_order' => $familyOrder + 1,
                        'is_assignable' => false,
                        'is_active' => true,
                    ]
                );

                foreach ($familyData['children'] as $childOrder => $childData) {
                    CategoryTemplate::updateOrCreate(
                        [
                            'business_domain_version_id' => $version->id,
                            'code' => $childData['code'],
                        ],
                        [
                            'parent_id' => $root->id,
                            'name' => $childData['name'],
                            'slug' => $childData['code'],
                            'description' => null,
                            'sort_order' => $childOrder + 1,
                            'is_assignable' => true,
                            'is_active' => true,
                        ]
                    );
                }
            }
        });
    }
}
