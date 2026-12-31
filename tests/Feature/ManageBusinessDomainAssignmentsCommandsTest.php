<?php

namespace Tests\Feature;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Models\CategoryTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManageBusinessDomainAssignmentsCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_lists_assignments_for_a_version(): void
    {
        [$version, $category, $attribute] = $this->makeFixture();
        $assignment = $this->makeAssignment(
            $version,
            $category,
            $attribute,
            [
                'value_scope' => CategoryAttributeTemplate::SCOPE_VARIANT,
            ]
        );

        $this->artisan('myshop:domain:assignments', [
            'domain' => $version->domain->code,
            'version' => $version->version,
        ])
            ->expectsOutputToContain('ASSOCIATIONS')
            ->expectsOutputToContain('Perruques')
            ->expectsOutputToContain('Type de cheveux')
            ->expectsOutputToContain((string) $assignment->id)
            ->expectsOutputToContain('Variante')
            ->assertExitCode(0);
    }

    public function test_command_creates_an_assignment_with_scope_required_and_order(): void
    {
        [$version, $category, $attribute] = $this->makeFixture();

        $this->artisan('myshop:domain:assignment:create', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'category' => $category->id,
            'attribute' => $attribute->id,
            '--scope' => 'variant',
            '--required' => true,
            '--sort' => 4,
            '--yes' => true,
        ])
            ->expectsOutputToContain('Association créée')
            ->assertExitCode(0);

        $this->assertDatabaseHas('category_attribute_templates', [
            'business_domain_version_id' => $version->id,
            'category_template_id' => $category->id,
            'attribute_template_id' => $attribute->id,
            'value_scope' => CategoryAttributeTemplate::SCOPE_VARIANT,
            'is_required' => true,
            'sort_order' => 4,
        ]);
    }

    public function test_command_uses_product_optional_defaults(): void
    {
        [$version, $category, $attribute] = $this->makeFixture();

        $this->artisan('myshop:domain:assignment:create', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'category' => $category->id,
            'attribute' => $attribute->id,
            '--yes' => true,
        ])->assertExitCode(0);

        $this->assertDatabaseHas('category_attribute_templates', [
            'business_domain_version_id' => $version->id,
            'category_template_id' => $category->id,
            'attribute_template_id' => $attribute->id,
            'value_scope' => CategoryAttributeTemplate::SCOPE_PRODUCT,
            'is_required' => false,
            'sort_order' => 0,
        ]);
    }

    public function test_command_updates_assignment_settings(): void
    {
        [$version, $category, $attribute] = $this->makeFixture();
        $assignment = $this->makeAssignment($version, $category, $attribute);

        $this->artisan('myshop:domain:assignment:update', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'assignment' => $assignment->id,
            '--scope' => 'variant',
            '--required' => true,
            '--sort' => 8,
            '--yes' => true,
        ])
            ->expectsOutputToContain('Association mise à jour')
            ->assertExitCode(0);

        $this->assertDatabaseHas('category_attribute_templates', [
            'id' => $assignment->id,
            'value_scope' => CategoryAttributeTemplate::SCOPE_VARIANT,
            'is_required' => true,
            'sort_order' => 8,
        ]);
    }

    public function test_command_can_make_assignment_optional(): void
    {
        [$version, $category, $attribute] = $this->makeFixture();
        $assignment = $this->makeAssignment($version, $category, $attribute, ['is_required' => true]);

        $this->artisan('myshop:domain:assignment:update', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'assignment' => $assignment->id,
            '--optional' => true,
            '--yes' => true,
        ])->assertExitCode(0);

        $this->assertDatabaseHas('category_attribute_templates', [
            'id' => $assignment->id,
            'is_required' => false,
        ]);
    }

    public function test_command_unassigns_without_deleting_category_or_attribute(): void
    {
        [$version, $category, $attribute] = $this->makeFixture();
        $assignment = $this->makeAssignment($version, $category, $attribute);

        $this->artisan('myshop:domain:assignment:unassign', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'assignment' => $assignment->id,
            '--yes' => true,
        ])
            ->expectsOutputToContain('retirée du brouillon')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('category_attribute_templates', ['id' => $assignment->id]);
        $this->assertDatabaseHas('category_templates', ['id' => $category->id]);
        $this->assertDatabaseHas('attribute_templates', ['id' => $attribute->id]);
    }

    public function test_commands_refuse_to_modify_published_versions(): void
    {
        [$version, $category, $attribute] = $this->makeFixture();
        $assignment = $this->makeAssignment($version, $category, $attribute);
        $version->forceFill([
            'status' => BusinessDomainVersion::STATUS_PUBLISHED,
            'published_at' => now(),
        ])->saveQuietly();

        $this->artisan('myshop:domain:assignment:update', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'assignment' => $assignment->id,
            '--required' => true,
            '--yes' => true,
        ])
            ->expectsOutputToContain('brouillon')
            ->assertExitCode(1);

        $this->artisan('myshop:domain:assignment:unassign', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'assignment' => $assignment->id,
            '--yes' => true,
        ])->assertExitCode(1);

        $this->assertDatabaseHas('category_attribute_templates', ['id' => $assignment->id]);
    }

    public function test_create_command_rejects_duplicate_and_invalid_targets(): void
    {
        [$version, $category, $attribute] = $this->makeFixture();
        $this->makeAssignment($version, $category, $attribute);

        $this->artisan('myshop:domain:assignment:create', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'category' => $category->id,
            'attribute' => $attribute->id,
            '--yes' => true,
        ])
            ->expectsOutputToContain('déjà associée')
            ->assertExitCode(1);

        $this->artisan('myshop:domain:assignment:create', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'category' => $category->id,
            'attribute' => $attribute->id,
            '--scope' => 'warehouse',
            '--yes' => true,
        ])->assertExitCode(1);
    }

    private function makeFixture(): array
    {
        static $sequence = 0;
        $sequence++;

        $domain = BusinessDomain::query()->create([
            'code' => 'assignment-cli-' . $sequence,
            'name' => 'Domaine test associations ' . $sequence,
            'is_active' => true,
        ]);
        $version = $domain->versions()->create([
            'version' => '1.1.0',
            'status' => BusinessDomainVersion::STATUS_DRAFT,
            'is_default_for_new_stores' => false,
        ]);
        $category = $version->categoryTemplates()->create([
            'code' => 'wigs',
            'name' => 'Perruques',
            'slug' => 'perruques-' . $sequence,
            'is_assignable' => true,
            'is_active' => true,
        ]);
        $attribute = $version->attributeTemplates()->create([
            'code' => 'hair_type',
            'name' => 'Type de cheveux',
            'data_type' => AttributeTemplate::TYPE_TEXT,
            'is_active' => true,
        ]);

        return [$version, $category, $attribute];
    }

    private function makeAssignment(
        BusinessDomainVersion $version,
        CategoryTemplate $category,
        AttributeTemplate $attribute,
        array $overrides = [],
    ): CategoryAttributeTemplate {
        return $version->categoryAttributeTemplates()->create(array_replace([
            'category_template_id' => $category->id,
            'attribute_template_id' => $attribute->id,
            'value_scope' => CategoryAttributeTemplate::SCOPE_PRODUCT,
            'is_required' => false,
            'sort_order' => 0,
        ], $overrides));
    }
}
