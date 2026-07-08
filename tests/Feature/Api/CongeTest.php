<?php

namespace Tests\Feature\Api;

use App\Models\Conge;
use App\Models\Employe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CongeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private string $token;
    private Employe $employe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');
        $this->token = $this->admin->createToken('test-token')->plainTextToken;
        $this->employe = Employe::factory()->create();
    }

    public function test_can_list_conges(): void
    {
        Conge::factory(3)->for($this->employe)->create();

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
                         ->getJson('/api/conges');

        $response->assertStatus(200);
    }

    public function test_can_create_conge(): void
    {
        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
                         ->postJson('/api/conges', [
                             'employe_id' => $this->employe->id,
                             'type' => 'annuel',
                             'date_debut' => '2025-01-10',
                             'date_fin' => '2025-01-15',
                             'motif' => 'Vacances',
                         ]);

        $response->assertStatus(201)
                 ->assertJsonPath('duree', 6);
    }

    public function test_can_approve_conge(): void
    {
        $conge = Conge::factory()->for($this->employe)->create([
            'statut' => 'en_attente',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
                         ->putJson("/api/conges/{$conge->id}/status", [
                             'statut' => 'approuve',
                         ]);

        $response->assertStatus(200)
                 ->assertJsonPath('statut', 'approuve');
    }

    public function test_can_reject_conge(): void
    {
        $conge = Conge::factory()->for($this->employe)->create([
            'statut' => 'en_attente',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
                         ->putJson("/api/conges/{$conge->id}/status", [
                             'statut' => 'refuse',
                         ]);

        $response->assertStatus(200)
                 ->assertJsonPath('statut', 'refuse');
    }

    public function test_cannot_create_conge_with_past_end_date(): void
    {
        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
                         ->postJson('/api/conges', [
                             'employe_id' => $this->employe->id,
                             'type' => 'annuel',
                             'date_debut' => '2025-01-15',
                             'date_fin' => '2025-01-10',
                         ]);

        $response->assertStatus(422);
    }
}
