<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class OllamaService
{
    public function __construct(
        private readonly ?string $baseUrl = null,
        private readonly ?string $chatModel = null,
    ) {}

    public function chatModel(): string
    {
        return $this->chatModel
            ?? (string) config('services.ollama.chat_model', 'qwen3:4b');
    }

    /**
     * Generate a JSON document from a system + user prompt.
     *
     * Thinking is disabled by default: qwen3 spends its 4B-token reasoning
     * budget before emitting output and returns an empty string otherwise,
     * which costs ~10s per call and yields nothing.
     */
    public function generateJson(
        string $system,
        string $user,
        int $maxTokens = 1600,
        float $temperature = 0.1,
        ?array $jsonSchema = null,
        bool $think = false,
    ): string {
        $payload = [
            'model' => $this->chatModel(),
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
            'stream' => false,
            'format' => 'json',
            'think' => $think,
            'options' => [
                'temperature' => $temperature,
                'num_predict' => $maxTokens,
                'num_ctx' => 8192,
            ],
        ];

        $json = $this->post('/api/chat', $payload)->json('message.content');

        if (! is_string($json) || trim($json) === '') {
            throw new RuntimeException('Ollama returned an empty response.');
        }

        return $json;
    }

    public function isAvailable(): bool
    {
        try {
            return $this->client()->timeout(5)->get('/api/tags')->successful();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @return array<int, string>
     */
    public function installedModels(): array
    {
        $response = $this->client()->timeout(10)->get('/api/tags');

        if ($response->failed()) {
            throw new RuntimeException('Unable to list Ollama models: '.$response->body());
        }

        return collect($response->json('models', []))
            ->pluck('name')
            ->filter()
            ->values()
            ->all();
    }

    private function post(string $path, array $payload)
    {
        $response = $this->client()
            ->timeout((int) config('services.ollama.timeout', 300))
            ->post($path, $payload);

        if ($response->failed()) {
            throw new RuntimeException(
                "Ollama request to {$path} failed: ".$response->body()
            );
        }

        return $response;
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(
            rtrim($this->baseUrl ?? (string) config('services.ollama.url'), '/')
        )->acceptJson();
    }
}
