<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    public function test_client_profile_updates_delivery_address(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        $client = Client::create(['user_id' => $user->id]);

        $this->actingAs($user)->put('/client/profil', [
            'firstname' => 'Nouveau',
            'lastname' => 'Nom',
            'email' => 'nouveau@example.com',
            'phone' => '0700000000',
            'address_line' => '12 rue de la Boutique',
            'city' => 'Abidjan',
            'postal_code' => '00100',
        ]);

        $this->assertSame('12 rue de la Boutique', $client->refresh()->address_line);
        $this->assertSame('Abidjan', $client->city);
        $this->assertSame('0700000000', $user->refresh()->phone);
    }

    public function test_profile_update_cannot_change_role(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        Client::create(['user_id' => $user->id]);

        $this->actingAs($user)->put('/client/profil', [
            'firstname' => 'Nouveau',
            'lastname' => 'Nom',
            'email' => 'nouveau@example.com',
            'role' => 'admin',
        ]);

        $this->assertSame('client', $user->refresh()->role);
    }

    public function test_client_profile_accepts_profile_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'client']);
        Client::create(['user_id' => $user->id]);

        $this->actingAs($user)->put('/client/profil', [
            'firstname' => 'Nouveau',
            'lastname' => 'Nom',
            'email' => 'nouveau@example.com',
            'imgProfil' => UploadedFile::fake()->create('profil.jpg', 100, 'image/jpeg'),
        ]);

        $this->assertNotNull($user->refresh()->imgProfil);
        Storage::disk('public')->assertExists($user->imgProfil);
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
