<?php

namespace App\Http\Controllers;

use App\Models\CandidateCV;
use App\Models\CVScore;
use App\Models\JobPosting;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $stats = [
            'jobs' => JobPosting::count(),
            'cvs' => CandidateCV::count(),
            'scored' => CandidateCV::where('status', CandidateCV::STATUS_SCORED)->count(),
            'pending' => CandidateCV::whereIn('status', [
                CandidateCV::STATUS_PENDING,
                CandidateCV::STATUS_PROCESSING,
            ])->count(),
            'failed' => CandidateCV::where('status', CandidateCV::STATUS_FAILED)->count(),
            'avg_score' => (int) round((float) CVScore::avg('overall_score')),
        ];

        $recent = CVScore::with(['candidateCV', 'jobPosting'])
            ->latest()
            ->limit(8)
            ->get();

        $jobs = JobPosting::withCount('cvs')->latest()->limit(5)->get();

        return view('dashboard.index', compact('stats', 'recent', 'jobs'));
    }
}
