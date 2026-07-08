<?php

namespace Tests\Feature\Api;

use App\Models\Departement;
use App\Models\Employe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);
        $this->artisan('db:seed', ['--class' => 'DepartementSeeder']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');
        $this->token = $this->admin->createToken('test-token')->plainTextToken;
    }

    public function test_can_list_employes(): void
    {
        Employe::factory(3)->create();

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
                         ->getJson('/api/employes');

        $response->assertStatus(200)
                 ->assertJsonCount(3, 'data');
    }

    public function test_can_create_employe(): void
    {
        $departement = Departement::first();

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
                         ->postJson('/api/employes', [
                             'matricule' => 'EMP001',
                             'nom' => 'Doe',
                             'prenom' => 'John',
                             'email' => 'john.doe@sonatel.sn',
                             'poste' => 'Développeur',
                             'date_embauche' => '2024-01-15',
                             'departement_id' => $departement->id,
                             'type_contrat' => 'CDI',
                             'salaire_base' => 500000,
                         ]);

        $response->assertStatus(201);

        $this->assertEquals('EMP001', $response['data']['matricule'] ?? $response['matricule'] ?? null);
    }

    public function test_can_show_employe(): void
    {
        $employe = Employe::factory()->create();

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
                         ->getJson("/api/employes/{$employe->id}");

        $response->assertStatus(200)
                 ->assertJsonPath('data.id', $employe->id);
    }

    public function test_can_update_employe(): void
    {
        $employe = Employe::factory()->create();

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
                         ->putJson("/api/employes/{$employe->id}", [
                             'poste' => 'Lead Développeur',
                         ]);

        $response->assertStatus(200)
                 ->assertJsonPath('data.poste', 'Lead Développeur');
    }

    public function test_cannot_create_duplicate_matricule(): void
    {
        Employe::factory()->create(['matricule' => 'EMP001']);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
                         ->postJson('/api/employes', [
                             'matricule' => 'EMP001',
                             'nom' => 'Doe',
                             'prenom' => 'Jane',
                             'email' => 'jane.doe@sonatel.sn',
                             'poste' => 'Designer',
                             'date_embauche' => '2024-01-15',
                         ]);

        $response->assertStatus(422);
    }

    public function test_can_filter_employes_by_statut(): void
    {
        Employe::factory()->create(['statut' => 'actif']);
        Employe::factory()->create(['statut' => 'conge']);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
                         ->getJson('/api/employes?statut=actif');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
    }

    public function test_can_search_employes(): void
    {
        Employe::factory()->create(['nom' => 'Diop']);
        Employe::factory()->create(['nom' => 'Fall']);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
                         ->getJson('/api/employes?search=Diop');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
    }
}
