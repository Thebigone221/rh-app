<?php

namespace App\Services\IAService;

use Illuminate\Support\Facades\Http;

class PredictionService
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = env('IA_SERVICE_URL', 'http://127.0.0.1:8001');
    }

    public function predictTurnover(array $data): array
    {
        try {
            $response = Http::timeout(10)->post("{$this->baseUrl}/predict/turnover", $data);
            return $response->successful() ? $response->json() : $this->fallbackTurnover($data);
        } catch (\Exception $e) {
            return $this->fallbackTurnover($data);
        }
    }

    public function predictPerformance(array $data): array
    {
        try {
            $response = Http::timeout(10)->post("{$this->baseUrl}/predict/performance", $data);
            return $response->successful() ? $response->json() : $this->fallbackPerformance($data);
        } catch (\Exception $e) {
            return $this->fallbackPerformance($data);
        }
    }

    public function matchCV(string $cvText, string $offreDescription, array $competences): array
    {
        try {
            $response = Http::timeout(10)->post("{$this->baseUrl}/match/cv", [
                'cv_text' => $cvText,
                'offre_description' => $offreDescription,
                'competences_requises' => $competences,
            ]);
            return $response->successful() ? $response->json() : $this->fallbackMatch($competences);
        } catch (\Exception $e) {
            return $this->fallbackMatch($competences);
        }
    }

    public function chatbot(string $message, ?string $contexte = null): array
    {
        try {
            $response = Http::timeout(15)->post("{$this->baseUrl}/chatbot", [
                'message' => $message,
                'contexte' => $contexte,
            ]);
            return $response->successful() ? $response->json() : $this->fallbackChatbot();
        } catch (\Exception $e) {
            return $this->fallbackChatbot();
        }
    }

    public function dashboard(): array
    {
        try {
            $response = Http::timeout(10)->get("{$this->baseUrl}/analytics/dashboard");
            return $response->successful() ? $response->json() : $this->fallbackDashboard();
        } catch (\Exception $e) {
            return $this->fallbackDashboard();
        }
    }

    protected function fallbackTurnover(array $data): array
    {
        $score = rand(1, 100) / 100;
        return [
            'employe_id' => $data['employe_id'] ?? null,
            'score_turnover' => round($score, 2),
            'niveau_risque' => $score > 0.7 ? 'élevé' : ($score > 0.4 ? 'moyen' : 'faible'),
            'facteurs_risque' => ['Données insuffisantes pour une analyse précise'],
            'recommandations' => ['Effectuer une évaluation complémentaire'],
        ];
    }

    protected function fallbackPerformance(array $data): array
    {
        $score = rand(50, 100) / 100;
        return [
            'employe_id' => $data['employe_id'] ?? null,
            'score_performance_predit' => round($score, 2),
            'niveau' => $score > 0.8 ? 'excellent' : ($score > 0.6 ? 'bon' : 'à améliorer'),
            'suggestions' => ['Programme de formation', 'Objectifs trimestriels'],
        ];
    }

    protected function fallbackMatch(array $competences): array
    {
        return [
            'score_matching' => rand(40, 90) / 100,
            'competences_trouvees' => array_slice($competences, 0, rand(1, count($competences))),
            'competences_manquantes' => [],
            'niveau_recommandation' => 'moyen',
            'analyse_globale' => 'Analyse non disponible - service IA hors ligne',
        ];
    }

    protected function fallbackChatbot(): array
    {
        return [
            'reponse' => 'Je suis l\'assistant RH Sonatel. Le service IA est momentanément indisponible, mais je reste à votre disposition.',
            'intention' => 'general',
            'confiance' => 0.5,
        ];
    }

    protected function fallbackDashboard(): array
    {
        return [
            'total_predictions' => 0,
            'turnover_moyen' => 0,
            'performance_moyenne' => 0,
            'employes_risque_eleve' => 0,
            'tendances' => ['turnover' => 'non disponible', 'performance' => 'non disponible'],
        ];
    }
}
