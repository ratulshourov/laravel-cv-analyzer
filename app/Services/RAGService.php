<?php

namespace App\Services;

use App\Models\CandidateCV;

class RAGService
{
    public function __construct(
        private readonly EmbeddingService $embeddings,
        private readonly QdrantService $qdrant,
    ) {}

    /**
     * Retrieve the CV chunks that are most relevant to the job requirement.
     *
     * Qdrant holds the vectors, but MySQL keeps the same chunk text. If the
     * vector store is unavailable or empty we fall back to the stored chunks
     * so scoring never hard-fails on infrastructure.
     *
     * @return array<int, array{section: string, content: string, score: float}>
     */
    public function retrieve(CandidateCV $cv, string $requirement, ?int $topK = null): array
    {
        $topK = $topK ?? (int) config('scoring.top_k', 8);

        try {
            $vector = $this->embeddings->generate($requirement);

            $hits = $this->qdrant->search($vector, $topK, [
                'must' => [[
                    'key' => 'candidate_id',
                    'match' => ['value' => $cv->id],
                ]],
            ]);

            if ($hits !== []) {
                return array_map(fn (array $hit) => [
                    'section' => (string) ($hit['payload']['section'] ?? 'general'),
                    'content' => (string) ($hit['payload']['content'] ?? ''),
                    'score' => $hit['score'],
                ], $hits);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $this->fallbackChunks($cv, $topK);
    }

    /**
     * @return array<int, array{section: string, content: string, score: float}>
     */
    private function fallbackChunks(CandidateCV $cv, int $topK): array
    {
        return $cv->chunks()
            ->limit($topK)
            ->get()
            ->map(fn ($chunk) => [
                'section' => $chunk->section,
                'content' => $chunk->content,
                'score' => 0.0,
            ])
            ->all();
    }

    /**
     * Build the retrieval context block handed to the LLM.
     *
     * @param  array<int, array{section: string, content: string, score: float}>  $chunks
     */
    public function buildContext(array $chunks): string
    {
        $maxChars = (int) config('scoring.max_cv_chars', 24000);
        $blocks = [];
        $used = 0;

        foreach ($chunks as $chunk) {
            $label = strtoupper($chunk['section']);
            $block = "[{$label}]\n".trim($chunk['content']);

            if ($used + mb_strlen($block) > $maxChars) {
                break;
            }

            $blocks[] = $block;
            $used += mb_strlen($block);
        }

        return implode("\n\n---\n\n", $blocks);
    }
}
