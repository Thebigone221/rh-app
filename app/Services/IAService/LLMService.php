<?php

namespace App\Services\IAService;

use Illuminate\Support\Facades\Http;

class LLMService
{
    protected string $provider;
    protected string $apiKey;
    protected string $model;
    protected string $endpoint;
    protected AIAssistantService $fallback;

    public function __construct()
    {
        $this->provider = config('services.llm.provider', 'none');
        $this->apiKey = config('services.llm.api_key', '');
        $this->model = config('services.llm.model', 'gemini-2.0-flash');
        $this->fallback = new AIAssistantService;

        $this->endpoint = match ($this->provider) {
            'openai' => 'https://api.openai.com/v1/chat/completions',
            'groq' => 'https://api.groq.com/openai/v1/chat/completions',
            'gemini' => 'https://generativelanguage.googleapis.com/v1beta/models/' . $this->model . ':generateContent',
            'ollama' => config('services.llm.ollama_url', 'http://127.0.0.1:11434') . '/v1/chat/completions',
            default => '',
        };
    }

    public function handle(string $message, ?string $contexte = null): array
    {
        if ($this->provider === 'none' || empty($this->endpoint)) {
            return $this->fallback->handle($message);
        }

        try {
            if ($this->provider === 'gemini') {
                return $this->callGemini($message, $contexte);
            }

            $systemPrompt = "Tu es un assistant RH expert pour Sonatel (opérateur télécom sénégalais). "
                . "Réponds en français, sois concis (max 200 mots), professionnel et utile. "
                . "Tu aides les gestionnaires RH avec les congés, paie, employés, recrutement, formations, etc.\n\n"
                . ($contexte ? "Contexte : $contexte\n\n" : "")
                . "Si l'utilisateur demande une action concrète (créer, générer, approuver, etc.), "
                . "réponds avec les instructions précises mais indique que tu ne peux pas encore exécuter l'action toi-même.";

            $response = Http::timeout(30)->withHeaders([
                'Authorization' => $this->provider !== 'ollama' ? "Bearer {$this->apiKey}" : '',
                'Content-Type' => 'application/json',
            ])->post($this->endpoint, [
                'model' => $this->model,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $message],
                ],
                'temperature' => 0.7,
                'max_tokens' => 500,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $reponse = $data['choices'][0]['message']['content'] ?? '';

                return [
                    'reponse' => $reponse,
                    'intention' => 'llm',
                    'confiance' => 0.95,
                    'provider' => $this->provider,
                ];
            }

            return $this->fallback->handle($message);

        } catch (\Exception $e) {
            return $this->fallback->handle($message);
        }
    }

    protected function callGemini(string $message, ?string $contexte = null): array
    {
        $systemInstruction = "Tu es un assistant RH expert pour Sonatel (opérateur télécom sénégalais). "
            . "Réponds en français, sois concis (max 200 mots), professionnel et utile. "
            . "Tu aides les gestionnaires RH avec les congés, paie, employés, recrutement, formations, etc.\n\n"
            . ($contexte ? "Contexte : $contexte\n\n" : "")
            . "Si l'utilisateur demande une action concrète (créer, générer, approuver, etc.), "
            . "réponds avec les instructions précises mais indique que tu ne peux pas encore exécuter l'action toi-même.";

        $response = Http::timeout(30)->withHeaders([
            'Content-Type' => 'application/json',
        ])->post($this->endpoint . '?key=' . $this->apiKey, [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $message],
                    ],
                ],
            ],
            'system_instruction' => [
                'parts' => [
                    ['text' => $systemInstruction],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.7,
                'maxOutputTokens' => 500,
            ],
        ]);

        if ($response->successful()) {
            $data = $response->json();
            $reponse = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';

            return [
                'reponse' => $reponse,
                'intention' => 'llm',
                'confiance' => 0.95,
                'provider' => 'gemini',
            ];
        }

        return $this->fallback->handle($message);
    }
}
