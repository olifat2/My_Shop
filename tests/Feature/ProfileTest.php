<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_profile_is_displayed(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        Client::create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get('/client/profil')
            ->assertOk();
    }

    public function test_client_profile_can_be_updated(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        Client::create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->put('/client/profil', [
            'firstname' => 'Nouveau',
            'lastname' => 'Nom',
            'email' => 'nouveau@example.com',
        ]);

        $response->assertRedirect(route('client.profile.show'));
        $this->assertSame('Nouveau', $user->refresh()->firstname);
    }
}
