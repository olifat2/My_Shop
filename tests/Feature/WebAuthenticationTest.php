<?php

namespace Tests\Feature;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\Store;
use App\Models\StoreUser;
use App\Models\User;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_opening_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_login_with_valid_credentials_opens_the_only_active_store(): void
    {
        [$user, $store] = $this->makeManagerWithStore();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Strong-Password-123',
        ])->assertRedirect('/stores/resolve');

        $this->assertAuthenticatedAs($user);
        $this->get('/stores/resolve')->assertRedirect('/dashboard');
        $this->assertSame((string) $store->id, (string) session('active_store_id'));
        $this->get('/dashboard')->assertOk()->assertSee($store->name);
    }

    public function test_invalid_credentials_do_not_authenticate_user(): void
    {
        $user = User::factory()->create(['password' => 'Strong-Password-123']);

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'incorrect',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_authenticated_user_without_an_active_store_sees_unavailable_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/stores/resolve')
            ->assertRedirect('/stores/unavailable');

        $this->actingAs($user)->get('/stores/unavailable')
            ->assertOk()
            ->assertSee('Aucune boutique accessible');
    }

    public function test_user_with_multiple_active_stores_must_choose_one(): void
    {
        [$user, $first] = $this->makeManagerWithStore('Boutique Alpha');
        [, $second] = $this->makeManagerWithStore('Boutique Bêta', $user);

        $this->actingAs($user)->get('/stores/resolve')
            ->assertOk()
            ->assertSee($first->name)
            ->assertSee($second->name);

        $this->post('/stores/select', ['store_id' => $second->id])
            ->assertRedirect('/dashboard');

        $this->get('/dashboard')->assertOk()->assertSee($second->name);
    }

    public function test_user_cannot_select_another_users_store(): void
    {
        [$user] = $this->makeManagerWithStore('Boutique privée');
        [, $otherStore] = $this->makeManagerWithStore('Boutique d’autrui');

        $this->actingAs($user)->post('/stores/select', ['store_id' => $otherStore->id])
            ->assertForbidden();
    }

    public function test_access_is_revoked_when_store_or_membership_becomes_inactive(): void
    {
        [$user, $store] = $this->makeManagerWithStore();

        $this->actingAs($user);
        session(['active_store_id' => $store->id]);

        StoreUser::query()
            ->where('store_id', $store->id)
            ->where('user_id', $user->id)
            ->update(['is_active' => false]);

        $this->get('/dashboard')->assertRedirect('/stores/resolve');
        $this->assertNull(session('active_store_id'));
    }

    public function test_logout_invalidates_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }

    private function makeManagerWithStore(string $name = 'Boutique test', ?User $existingUser = null): array
    {
        $user = $existingUser ?? User::factory()->create([
            'password' => 'Strong-Password-123',
        ]);

        $domain = BusinessDomain::query()->create([
            'code' => 'test-domain-'.uniqid(),
            'name' => 'Domaine test',
            'is_active' => true,
        ]);

        $version = BusinessDomainVersion::query()->create([
            'business_domain_id' => $domain->id,
            'version' => '1.0.0',
            'status' => BusinessDomainVersion::STATUS_DRAFT,
            'is_default_for_new_stores' => false,
            'published_at' => null,
        ]);
        $version->categoryTemplates()->create([
            'code' => 'products',
            'name' => 'Produits',
            'slug' => 'products',
            'is_assignable' => true,
            'is_active' => true,
        ]);
        $version = app(PublishBusinessDomainVersion::class)->handle($version);

        $store = Store::query()->create([
            'business_domain_version_id' => $version->id,
            'name' => $name,
            'slug' => 'store-'.uniqid(),
            'currency_code' => 'XOF',
            'is_active' => true,
        ]);

        StoreUser::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => StoreUser::ROLE_MANAGER,
            'is_active' => true,
        ]);

        return [$user, $store];
    }
}
