<?php

namespace App\Services\IAService;

use Illuminate\Support\Facades\Http;

class PredictionService
{
    protected string $baseUrl;
    protected AIAssistantService $assistant;

    public function __construct()
    {
        $this->baseUrl = env('IA_SERVICE_URL', 'http://127.0.0.1:8001');
        $this->assistant = new AIAssistantService;
    }

    public function predictTurnover(array $data): array
    {
        try {
            $response = Http::timeout(10)->post("{$this->baseUrl}/predict/turnover", $data);
            if ($response->successful()) return $response->json();
        } catch (\Exception $e) {}

        return [
            'employe_id' => $data['employe_id'] ?? null,
            'score_turnover' => null,
            'niveau_risque' => null,
            'facteurs_risque' => [],
            'recommandations' => [],
            'message' => 'Service IA indisponible. Le score de turnover sera calculé automatiquement une fois le service reconnecté.',
        ];
    }

    public function predictPerformance(array $data): array
    {
        try {
            $response = Http::timeout(10)->post("{$this->baseUrl}/predict/performance", $data);
            if ($response->successful()) return $response->json();
        } catch (\Exception $e) {}

        return [
            'employe_id' => $data['employe_id'] ?? null,
            'score_performance_predit' => null,
            'niveau' => null,
            'suggestions' => [],
            'message' => 'Service IA indisponible. La prédiction de performance sera disponible une fois le service reconnecté.',
        ];
    }

    public function matchCV(string $cvText, string $offreDescription, array $competences): array
    {
        try {
            $response = Http::timeout(10)->post("{$this->baseUrl}/match/cv", [
                'cv_text' => $cvText,
                'offre_description' => $offreDescription,
                'competences_requises' => $competences,
            ]);
            if ($response->successful()) return $response->json();
        } catch (\Exception $e) {}

        return $this->assistant->handle("Recrutement : matching CV pour '{$offreDescription}'");
    }

    public function chatbot(string $message, ?string $contexte = null): array
    {
        // First try LLM
        $llm = new LLMService;
        $result = $llm->handle($message, $contexte);

        if (($result['provider'] ?? '') !== 'none') {
            return $result;
        }

        // Fallback: rule-based
        $result = $this->assistant->handle($message);

        if ($result['confiance'] >= 0.9) {
            return $result;
        }

        try {
            $response = Http::timeout(15)->post("{$this->baseUrl}/chatbot", [
                'message' => $message,
                'contexte' => $contexte,
            ]);
            if ($response->successful()) return $response->json();
        } catch (\Exception $e) {}

        return $result;
    }

    public function dashboard(): array
    {
        try {
            $response = Http::timeout(10)->get("{$this->baseUrl}/analytics/dashboard");
            if ($response->successful()) return $response->json();
        } catch (\Exception $e) {}

        return [
            'total_predictions' => 0,
            'turnover_moyen' => null,
            'performance_moyenne' => null,
            'employes_risque_eleve' => null,
            'tendances' => ['turnover' => 'non disponible', 'performance' => 'non disponible'],
        ];
    }
}
