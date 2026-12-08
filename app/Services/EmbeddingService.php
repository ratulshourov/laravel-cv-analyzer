<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class EmbeddingService
{
    /**
     * @return array<int, float>
     */
    public function generate(string $text): array
    {
        $text = trim($text);

        if ($text === '') {
            throw new RuntimeException('Cannot embed empty text.');
        }

        $response = Http::timeout((int) config('services.ollama.timeout', 300))
            ->post(
                rtrim((string) config('services.ollama.url'), '/').'/api/embed',
                [
                    'model' => config('services.ollama.embedding_model'),
                    'input' => $text,
                ]
            );

        if ($response->failed()) {
            throw new RuntimeException(
                'Ollama embedding generation failed: '.$response->body()
            );
        }

        $vector = $response->json('embeddings.0');

        if (! is_array($vector) || $vector === []) {
            throw new RuntimeException('Invalid embedding response.');
        }

        return array_map('floatval', $vector);
    }

    /**
     * @param  array<int, string>  $texts
     * @return array<int, array<int, float>>
     */
    public function generateMany(array $texts): array
    {
        $vectors = [];

        foreach ($texts as $text) {
            $vectors[] = $this->generate($text);
        }

        return $vectors;
    }
}
