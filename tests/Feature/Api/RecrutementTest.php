<?php

namespace Tests\Feature\Api;

use App\Models\OffreRecrutement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class RecrutementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');
        $this->token = $this->admin->createToken('test-token')->plainTextToken;
    }

    public function test_can_list_offres(): void
    {
        OffreRecrutement::factory(3)->create();

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
                         ->getJson('/api/offres');

        $response->assertStatus(200);
    }

    public function test_can_create_offre(): void
    {
        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
                         ->postJson('/api/offres', [
                             'titre' => 'Développeur Laravel',
                             'description' => 'Nous recherchons un développeur Laravel expérimenté',
                             'type_contrat' => 'CDI',
                             'experience_requise' => '3-5 ans',
                             'competences_requises' => ['PHP', 'Laravel', 'MySQL'],
                             'salaire_propose' => 800000,
                         ]);

        $response->assertStatus(201)
                 ->assertJsonPath('titre', 'Développeur Laravel');
    }

    public function test_can_show_offre(): void
    {
        $offre = OffreRecrutement::factory()->create();

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
                         ->getJson("/api/offres/{$offre->id}");

        $response->assertStatus(200)
                 ->assertJsonPath('id', $offre->id);
    }

    public function test_can_update_offre(): void
    {
        $offre = OffreRecrutement::factory()->create();

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
                         ->putJson("/api/offres/{$offre->id}", [
                             'statut' => 'ferme',
                         ]);

        $response->assertStatus(200)
                 ->assertJsonPath('statut', 'ferme');
    }
}
