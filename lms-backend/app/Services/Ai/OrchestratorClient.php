<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class OrchestratorClient
{
    public function __construct(
        protected ?string $baseUrl = null
    ) {
        $this->baseUrl = $this->baseUrl ?: rtrim(config('services.ai_orchestrator.url'), '/');
    }

    private function assertConfigured(): void
    {
        if (!$this->baseUrl) {
            throw new \RuntimeException("AI orchestrator URL is not configured. Set AI_ORCHESTRATOR_URL in .env");
        }
    }

    private function post(string $path, array $payload, int $timeoutSeconds = 60): array
    {
        $this->assertConfigured();

        try {
            $resp = Http::timeout($timeoutSeconds)
                ->acceptJson()
                ->asJson()
                ->post($this->baseUrl . $path, $payload);
        } catch (ConnectionException) {
            throw new \RuntimeException("Could not connect to AI orchestrator at {$this->baseUrl}. Is it running?");
        }

        if (!$resp->successful()) {
            $msg = $resp->json('detail') ?? $resp->body();
            throw new \RuntimeException(
                "Orchestrator error ({$resp->status()}): " . (is_string($msg) ? $msg : json_encode($msg))
            );
        }

        $json = $resp->json();
        if (!is_array($json)) {
            throw new \RuntimeException("Unexpected orchestrator response format (not JSON array).");
        }

        return $json;
    }

    public function health(): bool
    {
        if (!$this->baseUrl) return false;

        try {
            $resp = Http::timeout(5)->get($this->baseUrl . '/health');
            return $resp->successful() && ($resp->json('ok') === true);
        } catch (\Throwable) {
            return false;
        }
    }

    // -------------------------
    // Retrieval
    // -------------------------

    public function generate(array $payload): array
    {
        $json = $this->post('/generate', $payload, 30);

        if (!isset($json['scope']) || !isset($json['chunks']) || !isset($json['citations'])) {
            throw new \RuntimeException("Unexpected /generate response format.");
        }

        return $json;
    }

    // -------------------------
    // Generation endpoints
    // -------------------------

    public function generateNotes(array $payload): array
    {
        $json = $this->post('/generate-notes', $payload, 120);
        if (!isset($json['notes_markdown']) || !isset($json['citations'])) {
            throw new \RuntimeException("Unexpected /generate-notes response format.");
        }
        return $json;
    }

    public function generateLessonPlan(array $payload): array
    {
        $json = $this->post('/generate-lesson-plan', $payload, 180);
        if (!isset($json['lesson_plan']) || !isset($json['citations'])) {
            throw new \RuntimeException("Unexpected /generate-lesson-plan response format.");
        }
        return $json;
    }

    public function generateQuiz(array $payload): array
    {
        $json = $this->post('/generate-quiz', $payload, 220);
        if (!isset($json['quiz']) || !isset($json['citations'])) {
            throw new \RuntimeException("Unexpected /generate-quiz response format.");
        }
        return $json;
    }

    public function generateExam(array $payload): array
    {
        $json = $this->post('/generate-exam', $payload, 240);
        if (!isset($json['exam']) || !isset($json['citations'])) {
            throw new \RuntimeException("Unexpected /generate-exam response format.");
        }
        return $json;
    }
}