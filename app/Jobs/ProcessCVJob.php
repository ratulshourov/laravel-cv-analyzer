<?php

namespace App\Jobs;

use App\Models\CandidateCV;
use App\Services\ChunkingService;
use App\Services\CVParserService;
use App\Services\CVScoringService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcessCVJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 900;

    public int $tries = 1;

    public function __construct(public int $candidateCvId) {}

    public function handle(
        CVParserService $parser,
        ChunkingService $chunker,
        CVScoringService $scoring,
    ): void {
        $cv = CandidateCV::with('jobPosting')->findOrFail($this->candidateCvId);

        $cv->update([
            'status' => CandidateCV::STATUS_PROCESSING,
            'error' => null,
        ]);

        try {
            if (blank($cv->extracted_text)) {
                $absolute = Storage::disk('local')->path($cv->path);
                $text = $parser->extract($absolute, pathinfo($cv->original_name, PATHINFO_EXTENSION));

                $cv->update(['extracted_text' => $text]);
            }

            $scoring->index($cv, $chunker);

            if ($cv->jobPosting !== null) {
                $scoring->score($cv->fresh(), $cv->jobPosting);
            }

            $cv->update(['status' => CandidateCV::STATUS_SCORED]);
        } catch (Throwable $e) {
            report($e);

            $cv->update([
                'status' => CandidateCV::STATUS_FAILED,
                'error' => mb_substr($e->getMessage(), 0, 1000),
            ]);

            throw $e;
        }
    }
}
