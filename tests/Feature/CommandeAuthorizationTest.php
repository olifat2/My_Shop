<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Commande;
use App\Models\StatutCommande;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommandeAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_cannot_view_another_client_order(): void
    {
        $owner = User::factory()->create(['role' => 'client']);
        $ownerClient = Client::create(['user_id' => $owner->id]);

        $other = User::factory()->create(['role' => 'client']);
        $otherClient = Client::create(['user_id' => $other->id]);

        $status = StatutCommande::create(['nom' => 'en_attente']);

        $order = Commande::create([
            'reference' => 'CMD-AUTORIZATION-TEST',
            'client_id' => $ownerClient->id,
            'statut_id' => $status->id,
            'total' => 1000,
        ]);

        $this->actingAs($other)
            ->get("/client/orders/{$order->id}")
            ->assertNotFound();
    }

    public function test_client_can_view_their_own_order(): void
    {
        $owner = User::factory()->create(['role' => 'client']);
        $ownerClient = Client::create(['user_id' => $owner->id]);
        $status = StatutCommande::create(['nom' => 'en_attente']);

        $order = Commande::create([
            'reference' => 'CMD-OWN-TEST',
            'client_id' => $ownerClient->id,
            'statut_id' => $status->id,
            'total' => 1000,
        ]);

        $this->actingAs($owner)
            ->get("/client/orders/{$order->id}")
            ->assertOk();
    }
}
