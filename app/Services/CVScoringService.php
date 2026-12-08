<?php

namespace App\Services;

use App\Models\CandidateCV;
use App\Models\CVScore;
use App\Models\JobPosting;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class CVScoringService
{
    public function __construct(
        private readonly OllamaService $ollama,
        private readonly RAGService $rag,
        private readonly EmbeddingService $embeddings,
        private readonly QdrantService $qdrant,
    ) {}

    /**
     * Index a parsed CV: chunk it, embed each chunk, store it in Qdrant.
     *
     * @return int number of chunks indexed
     */
    public function index(CandidateCV $cv, ChunkingService $chunker): int
    {
        $chunks = $chunker->chunk((string) $cv->extracted_text);

        $cv->chunks()->delete();

        foreach ($chunks as $position => $chunk) {
            $cv->chunks()->create([
                'section' => $chunk['section'],
                'position' => $position,
                'content' => $chunk['content'],
                'char_count' => mb_strlen($chunk['content']),
            ]);
        }

        $this->qdrant->ensureCollection();
        $this->qdrant->deleteByCandidate($cv->id);

        foreach ($cv->chunks()->get() as $chunk) {
            $vector = $this->embeddings->generate($chunk->content);

            $pointId = (string) \Illuminate\Support\Str::uuid();

            $this->qdrant->storePoint($pointId, $vector, [
                'candidate_id' => $cv->id,
                'job_posting_id' => $cv->job_posting_id,
                'section' => $chunk->section,
                'position' => $chunk->position,
                'content' => $chunk->content,
            ]);

            $chunk->update(['qdrant_point_id' => $pointId]);
        }

        return $cv->chunks()->count();
    }

    /**
     * Score an indexed CV against a job posting and persist the result.
     */
    public function score(CandidateCV $cv, JobPosting $job): CVScore
    {
        $startedAt = microtime(true);
        $requirement = $job->requirementText();

        $chunks = $this->rag->retrieve($cv, $requirement);
        $context = $this->rag->buildContext($chunks);

        if (trim($context) === '') {
            throw new RuntimeException('No CV content available to score.');
        }

        $raw = $this->requestScore($requirement, $context);
        $parsed = $this->parse($raw);

        $score = CVScore::updateOrCreate(
            [
                'candidate_cv_id' => $cv->id,
                'job_posting_id' => $job->id,
            ],
            [
                'overall_score' => $parsed['overall_score'],
                'verdict' => $parsed['verdict'],
                'breakdown' => $parsed['breakdown'],
                'matched_skills' => $parsed['matched_skills'],
                'missing_skills' => $parsed['missing_skills'],
                'strengths' => $parsed['strengths'],
                'gaps' => $parsed['gaps'],
                'recommendations' => $parsed['recommendations'],
                'raw_response' => $raw,
                'model' => $this->ollama->chatModel(),
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]
        );

        return $score;
    }

    private function requestScore(string $requirement, string $context): string
    {
        $weights = config('scoring.weights');

        $system = <<<PROMPT
        You are a senior technical recruiter. Score a candidate CV against a job requirement.
        Be strict and evidence-based: only credit skills that are demonstrably present in the CV.
        Return ONLY valid JSON, no markdown fences, no commentary.

        Use exactly this JSON shape:
        {
          "overall_score": <0-100 integer>,
          "verdict": "strong_match|match|weak_match|reject",
          "criteria": {
            "skills_match":        {"score": <0-W1>, "reason": "<one sentence>"},
            "relevant_experience": {"score": <0-W2>, "reason": "<one sentence>"},
            "project_impact":      {"score": <0-W3>, "reason": "<one sentence>"},
            "seniority_scope":     {"score": <0-W4>, "reason": "<one sentence>"},
            "education":           {"score": <0-W5>, "reason": "<one sentence>"},
            "cv_quality":          {"score": <0-W6>, "reason": "<one sentence>"}
          },
          "matched_skills": ["..."],
          "missing_skills": ["..."],
          "strengths": ["..."],
          "gaps": ["..."],
          "recommendations": ["..."]
        }

        Maximum points per criterion:
        skills_match={$weights['skills_match']}, relevant_experience={$weights['relevant_experience']},
        project_impact={$weights['project_impact']}, seniority_scope={$weights['seniority_scope']},
        education={$weights['education']}, cv_quality={$weights['cv_quality']}.
        The sum of criteria scores must equal overall_score. Keep each list to at most 6 items.
        PROMPT;

        $user = <<<PROMPT
        JOB REQUIREMENT:
        {$requirement}

        CANDIDATE CV (most relevant excerpts retrieved by vector search):
        {$context}
        PROMPT;

        return $this->ollama->generateJson($system, $user, maxTokens: 1800);
    }

    /**
     * @return array<string, mixed>
     */
    private function parse(string $raw): array
    {
        $json = $this->decode($raw);

        if ($json === null) {
            Log::warning('Unparseable scoring response', ['raw' => $raw]);

            throw new RuntimeException('The model did not return valid JSON.');
        }

        $weights = config('scoring.weights');
        $criteria = is_array($json['criteria'] ?? null) ? $json['criteria'] : [];

        $breakdown = [];
        $sum = 0;

        foreach ($weights as $key => $max) {
            $row = is_array($criteria[$key] ?? null) ? $criteria[$key] : [];
            $value = (int) round((float) ($row['score'] ?? 0));
            $value = max(0, min($max, $value));
            $sum += $value;

            $breakdown[$key] = [
                'score' => $value,
                'max' => $max,
                'reason' => trim((string) ($row['reason'] ?? '')),
            ];
        }

        // Trust the per-criterion sum over the model's own arithmetic.
        $overall = $sum;
        if (isset($json['overall_score']) && abs((int) $json['overall_score'] - $sum) <= 3) {
            $overall = (int) $json['overall_score'];
        }
        $overall = max(0, min(100, $overall));

        return [
            'overall_score' => $overall,
            'verdict' => $this->verdict($overall, $json['verdict'] ?? null),
            'breakdown' => $breakdown,
            'matched_skills' => $this->listOf($json['matched_skills'] ?? []),
            'missing_skills' => $this->listOf($json['missing_skills'] ?? []),
            'strengths' => $this->listOf($json['strengths'] ?? []),
            'gaps' => $this->listOf($json['gaps'] ?? []),
            'recommendations' => $this->listOf($json['recommendations'] ?? []),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decode(string $raw): ?array
    {
        $clean = trim($raw);

        // Strip accidental markdown fences or leading prose.
        if (preg_match('/```(?:json)?\s*(.+?)\s*```/s', $clean, $m) === 1) {
            $clean = $m[1];
        }

        if (preg_match('/\{.*\}/s', $clean, $m) === 1) {
            $clean = $m[0];
        }

        $decoded = json_decode($clean, true);

        if (! is_array($decoded)) {
            $decoded = json_decode($this->repair($clean), true);
        }

        return is_array($decoded) ? $decoded : null;
    }

    private function repair(string $json): string
    {
        // Trailing commas before a closing brace/bracket.
        $json = preg_replace('/,\s*([}\]])/', '$1', $json) ?? $json;

        return trim($json);
    }

    private function verdict(int $score, mixed $suggested): string
    {
        $thresholds = config('scoring.verdicts');

        return match (true) {
            $score >= (int) $thresholds['strong_match'] => 'strong_match',
            $score >= (int) $thresholds['match'] => 'match',
            $score >= (int) $thresholds['weak_match'] => 'weak_match',
            default => 'reject',
        };
    }

    /**
     * @return array<int, string>
     */
    private function listOf(mixed $value): array
    {
        if (is_string($value)) {
            $value = preg_split('/\s*,\s*/', $value) ?: [];
        }

        if (! is_array($value)) {
            return [];
        }

        return collect($value)
            ->filter(fn ($item) => is_string($item) && trim($item) !== '')
            ->map(fn (string $item) => trim($item))
            ->take(6)
            ->values()
            ->all();
    }
}
