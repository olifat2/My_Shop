<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_and_update_profile(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'firstname' => 'Alice',
        ]);

        $this->actingAs($admin)
            ->get('/admin/profil')
            ->assertOk();

        $this->actingAs($admin)
            ->put('/admin/profil', [
                'firstname' => 'Alix',
                'lastname' => 'Admin',
                'email' => 'alix-admin@myshop.local',
                'phone' => '0700000001',
            ])
            ->assertRedirect(route('admin.profile.show'));

        $this->assertSame('Alix', $admin->refresh()->firstname);
    }

    public function test_client_cannot_view_admin_profile(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        Client::create(['user_id' => $client->id]);

        $this->actingAs($client)
            ->get('/admin/profil')
            ->assertForbidden();
    }
}
