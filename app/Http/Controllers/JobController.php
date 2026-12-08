<?php

namespace App\Http\Controllers;

use App\Models\JobPosting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JobController extends Controller
{
    public function index(): View
    {
        $jobs = JobPosting::withCount(['cvs', 'scores'])
            ->latest()
            ->paginate(10);

        return view('jobs.index', compact('jobs'));
    }

    public function create(): View
    {
        return view('jobs.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'seniority' => ['required', 'in:junior,mid,senior,lead'],
            'min_years' => ['required', 'integer', 'min:0', 'max:40'],
            'description' => ['required', 'string', 'max:5000'],
            'requirements' => ['nullable', 'string', 'max:8000'],
            'required_skills' => ['nullable', 'string', 'max:2000'],
            'nice_to_have_skills' => ['nullable', 'string', 'max:2000'],
        ]);

        $data['required_skills'] = $this->toList($data['required_skills'] ?? null);
        $data['nice_to_have_skills'] = $this->toList($data['nice_to_have_skills'] ?? null);

        $job = JobPosting::create($data);

        return redirect()
            ->route('jobs.show', $job)
            ->with('status', 'Job requirement created. Upload CVs to start scoring.');
    }

    public function show(JobPosting $job): View
    {
        $job->loadCount('cvs');

        $scores = $job->scores()
            ->with('candidateCV')
            ->orderByDesc('overall_score')
            ->get();

        $cvs = $job->cvs()->latest()->get();

        return view('jobs.show', compact('job', 'scores', 'cvs'));
    }

    public function destroy(JobPosting $job): RedirectResponse
    {
        $job->delete();

        return redirect()
            ->route('jobs.index')
            ->with('status', 'Job posting deleted.');
    }

    /**
     * @return array<int, string>
     */
    private function toList(?string $value): array
    {
        if (blank($value)) {
            return [];
        }

        return collect(preg_split('/[,\n]/', $value) ?: [])
            ->map(fn (string $item) => trim($item))
            ->filter()
            ->values()
            ->all();
    }
}
