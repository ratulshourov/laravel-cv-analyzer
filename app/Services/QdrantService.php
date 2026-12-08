<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class QdrantService
{
    public function collection(): string
    {
        return (string) config('services.qdrant.collection', 'cv_documents');
    }

    public function ensureCollection(): void
    {
        $dimensions = (int) config('scoring.embedding_dimensions', 768);

        if ($this->collectionExists()) {
            return;
        }

        $response = $this->client()->put('/collections/'.$this->collection(), [
            'vectors' => [
                'size' => $dimensions,
                'distance' => 'Cosine',
            ],
        ]);

        if ($response->failed()) {
            throw new RuntimeException(
                'Unable to create Qdrant collection: '.$response->body()
            );
        }
    }

    public function collectionExists(): bool
    {
        return $this->client()
            ->get('/collections/'.$this->collection())
            ->successful();
    }

    public function deleteCollection(): void
    {
        $response = $this->client()
            ->delete('/collections/'.$this->collection());

        if ($response->failed()) {
            throw new RuntimeException(
                'Unable to delete Qdrant collection: '.$response->body()
            );
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function store(int $candidateId, array $vector, array $payload): string
    {
        $pointId = (string) Str::uuid();

        $response = $this->client()
            ->put('/collections/'.$this->collection().'/points?wait=true', [
                'points' => [[
                    'id' => $pointId,
                    'vector' => $vector,
                    'payload' => array_merge($payload, [
                        'candidate_id' => $candidateId,
                    ]),
                ]],
            ]);

        if ($response->failed()) {
            throw new RuntimeException(
                'Unable to store Qdrant point: '.$response->body()
            );
        }

        return $pointId;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function storePoint(string $pointId, array $vector, array $payload): void
    {
        $response = $this->client()
            ->put('/collections/'.$this->collection().'/points?wait=true', [
                'points' => [[
                    'id' => $pointId,
                    'vector' => $vector,
                    'payload' => $payload,
                ]],
            ]);

        if ($response->failed()) {
            throw new RuntimeException(
                'Unable to store Qdrant point: '.$response->body()
            );
        }
    }

    public function deleteByCandidate(int $candidateId): void
    {
        $response = $this->client()
            ->post('/collections/'.$this->collection().'/points/delete?wait=true', [
                'filter' => [
                    'must' => [[
                        'key' => 'candidate_id',
                        'match' => ['value' => $candidateId],
                    ]],
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException(
                'Unable to delete candidate vectors: '.$response->body()
            );
        }
    }

    /**
     * @return array<int, array{id: string, score: float, payload: array<string, mixed>}>
     */
    public function search(array $vector, int $limit = 8, ?array $filter = null): array
    {
        $body = [
            'vector' => $vector,
            'limit' => $limit,
            'with_payload' => true,
        ];

        if ($filter !== null) {
            $body['filter'] = $filter;
        }

        $response = $this->client()
            ->post('/collections/'.$this->collection().'/points/search', $body);

        if ($response->failed()) {
            throw new RuntimeException(
                'Qdrant search failed: '.$response->body()
            );
        }

        return collect($response->json('result', []))
            ->map(fn (array $hit) => [
                'id' => (string) $hit['id'],
                'score' => (float) $hit['score'],
                'payload' => $hit['payload'] ?? [],
            ])
            ->all();
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.qdrant.url'), '/'))
            ->acceptJson()
            ->timeout(30);
    }
}
