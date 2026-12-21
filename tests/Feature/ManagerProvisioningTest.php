<?php

namespace Tests\Feature;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\StoreUser;
use App\Models\User;
use App\Services\Stores\CreateStore;
use App\Services\Users\ProvisionManagerAndStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ManagerProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_provisioning_creates_user_store_and_active_manager_membership_atomically(): void
    {
        $version = $this->makeDefaultPublishedVersion();

        $result = app(ProvisionManagerAndStore::class)->handle($this->provisioningAttributes($version));

        $this->assertDatabaseHas('users', [
            'id' => $result['user']->id,
            'name' => 'Awa Manager',
            'email' => 'awa@example.com',
        ]);
        $this->assertTrue(Hash::check('Strong-Password-123', $result['user']->fresh()->password));

        $this->assertDatabaseHas('stores', [
            'id' => $result['store']->id,
            'business_domain_version_id' => $version->id,
            'name' => 'Boutique Awa',
            'slug' => 'boutique-awa',
            'currency_code' => 'XOF',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('store_users', [
            'store_id' => $result['store']->id,
            'user_id' => $result['user']->id,
            'role' => StoreUser::ROLE_MANAGER,
            'is_active' => true,
        ]);

        $this->assertSame(1, $result['store']->categories()->count());
    }

    public function test_email_is_normalized_and_existing_accounts_are_rejected_case_insensitively(): void
    {
        $version = $this->makeDefaultPublishedVersion();
        User::factory()->create(['email' => 'already-used@example.com']);

        $attributes = $this->provisioningAttributes($version);
        $attributes['email'] = 'ALREADY-USED@EXAMPLE.COM';

        try {
            app(ProvisionManagerAndStore::class)->handle($attributes);
            $this->fail('Un e-mail déjà utilisé ne doit pas créer un second compte.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('email', $exception->errors());
            $this->assertDatabaseCount('users', 1);
            $this->assertDatabaseCount('stores', 0);
        }
    }

    public function test_only_a_published_default_version_for_an_active_domain_can_be_used(): void
    {
        $domain = BusinessDomain::query()->create([
            'code' => 'test-domain-non-default',
            'name' => 'Domaine test',
            'is_active' => true,
        ]);

        $version = $domain->versions()->create([
            'version' => '1.0.0',
        ]);
        $version->categoryTemplates()->create([
            'code' => 'products',
            'name' => 'Produits',
            'slug' => 'produits',
            'is_assignable' => true,
            'is_active' => true,
        ]);
        $version->status = BusinessDomainVersion::STATUS_PUBLISHED;
        $version->published_at = now();
        $version->save();

        $attributes = $this->provisioningAttributes($version);

        try {
            app(ProvisionManagerAndStore::class)->handle($attributes);
            $this->fail('Une version non définie par défaut ne doit pas servir à ce parcours.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('business_domain_version_id', $exception->errors());
            $this->assertDatabaseCount('users', 0);
            $this->assertDatabaseCount('stores', 0);
        }
    }

    public function test_user_creation_is_rolled_back_when_store_creation_fails(): void
    {
        $version = $this->makeDefaultPublishedVersion();
        $existingManager = User::factory()->create();

        app(CreateStore::class)->handle($existingManager, [
            'business_domain_version_id' => $version->id,
            'name' => 'Boutique existante',
            'slug' => 'slug-deja-pris',
        ]);

        $attributes = $this->provisioningAttributes($version);
        $attributes['store_slug'] = 'slug-deja-pris';

        try {
            app(ProvisionManagerAndStore::class)->handle($attributes);
            $this->fail('La création doit échouer lorsque le slug est déjà utilisé.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('slug', $exception->errors());
            $this->assertDatabaseCount('users', 1);
            $this->assertDatabaseCount('stores', 1);
            $this->assertDatabaseCount('store_users', 1);
        }
    }

    private function makeDefaultPublishedVersion(): BusinessDomainVersion
    {
        $domain = BusinessDomain::query()->create([
            'code' => 'test-domain-'.uniqid(),
            'name' => 'Domaine test',
            'is_active' => true,
        ]);

        $version = $domain->versions()->create([
            'version' => '1.0.0',
        ]);
        $version->categoryTemplates()->create([
            'code' => 'products',
            'name' => 'Produits',
            'slug' => 'produits',
            'sort_order' => 1,
            'is_assignable' => true,
            'is_active' => true,
        ]);

        $version->status = BusinessDomainVersion::STATUS_PUBLISHED;
        $version->published_at = now();
        $version->is_default_for_new_stores = true;
        $version->save();

        return $version->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function provisioningAttributes(BusinessDomainVersion $version): array
    {
        return [
            'name' => 'Awa Manager',
            'email' => 'AWA@EXAMPLE.COM',
            'password' => 'Strong-Password-123',
            'business_domain_version_id' => $version->id,
            'store_name' => 'Boutique Awa',
            'store_slug' => 'Boutique Awa',
            'store_description' => 'Boutique de démonstration.',
            'currency_code' => 'XOF',
        ];
    }
}
