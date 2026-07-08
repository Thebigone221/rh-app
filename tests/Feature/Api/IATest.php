<?php

namespace Tests\Feature\Api;

use App\Models\Employe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IATest extends TestCase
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

    public function test_can_predict_turnover(): void
    {
        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
                         ->postJson('/api/ia/predict/turnover', [
                             'employe_id' => $this->employe->id,
                         ]);

        $response->assertStatus(200)
                 ->assertJsonStructure(['employe_id', 'type_prediction', 'valeur']);
    }

    public function test_can_predict_performance(): void
    {
        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
                         ->postJson('/api/ia/predict/performance', [
                             'employe_id' => $this->employe->id,
                         ]);

        $response->assertStatus(200)
                 ->assertJsonStructure(['employe_id', 'type_prediction', 'valeur']);
    }

    public function test_can_access_chatbot(): void
    {
        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
                         ->postJson('/api/ia/chatbot', [
                             'message' => 'Comment faire une demande de congé ?',
                         ]);

        $response->assertStatus(200)
                 ->assertJsonStructure(['reponse', 'intention']);
    }

    public function test_can_access_dashboard(): void
    {
        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
                         ->getJson('/api/ia/analytics/dashboard');

        $response->assertStatus(200)
                 ->assertJsonStructure(['total_employes', 'employes_actifs']);
    }
}
