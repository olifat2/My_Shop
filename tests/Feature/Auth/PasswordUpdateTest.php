<?php

namespace Tests\Feature\Auth;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_client_can_logout(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        Client::create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_password_is_hashed(): void
    {
        $user = User::factory()->create();

        $this->assertTrue(Hash::check('password', $user->password));
    }
}
