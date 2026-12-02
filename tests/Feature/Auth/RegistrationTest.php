<?php

namespace Tests\Feature\Auth;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertOk();
    }

    public function test_public_registration_always_creates_a_client(): void
    {
        $response = $this->post('/register', [
            'firstname' => 'Jean',
            'lastname' => 'Dupont',
            'email' => 'jean@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $user = User::where('email', 'jean@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('client', $user->role);
        $this->assertTrue(Client::where('user_id', $user->id)->exists());
        $response->assertRedirect(route('client.accueil'));
    }
}
