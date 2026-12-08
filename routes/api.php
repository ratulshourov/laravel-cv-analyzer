<?php

use App\Http\Controllers\Api\VectorTestController;
use App\Jobs\ProcessCVJob;
use App\Models\CandidateCV;
use App\Models\JobPosting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/vectors/store', [VectorTestController::class, 'store']);
    Route::post('/vectors/search', [VectorTestController::class, 'search']);

    Route::post('/jobs', function (Request $request) {
        $job = JobPosting::create($request->validate([
            'title' => ['required', 'string', 'max:150'],
            'seniority' => ['nullable', 'in:junior,mid,senior,lead'],
            'min_years' => ['nullable', 'integer', 'min:0', 'max:40'],
            'description' => ['required', 'string'],
            'requirements' => ['nullable', 'string'],
        ]));

        return response()->json($job, 201);
    });

    Route::get('/jobs/{job}/ranking', function (JobPosting $job) {
        return response()->json([
            'job' => $job->only(['id', 'title', 'seniority', 'min_years']),
            'ranking' => $job->scores()
                ->with('candidateCV:id,candidate_name,original_name,status')
                ->orderByDesc('overall_score')
                ->get()
                ->map(fn ($score) => [
                    'cv_id' => $score->candidate_cv_id,
                    'candidate' => $score->candidateCV?->candidate_name,
                    'score' => $score->overall_score,
                    'verdict' => $score->verdict,
                    'missing_skills' => $score->missing_skills,
                ]),
        ]);
    });

    Route::post('/cvs/{cv}/score', function (CandidateCV $cv) {
        $cv->update(['status' => CandidateCV::STATUS_PENDING, 'error' => null]);
        ProcessCVJob::dispatch($cv->id);

        return response()->json(['queued' => true, 'cv_id' => $cv->id]);
    });

    Route::get('/cvs/{cv}', function (CandidateCV $cv) {
        $cv->load('score', 'jobPosting:id,title');

        return response()->json([
            'id' => $cv->id,
            'candidate_name' => $cv->candidate_name,
            'status' => $cv->status,
            'error' => $cv->error,
            'job' => $cv->jobPosting?->title,
            'score' => $cv->score,
        ]);
    });
});
