<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessCVJob;
use App\Models\CandidateCV;
use App\Models\JobPosting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CVController extends Controller
{
    public function index(Request $request): View
    {
        $jobs = JobPosting::orderBy('title')->get();

        $selectedJob = $request->integer('job')
            ? $jobs->firstWhere('id', $request->integer('job'))
            : null;

        $cvs = CandidateCV::with(['jobPosting', 'score'])
            ->when($selectedJob, fn ($query) => $query->where('job_posting_id', $selectedJob->id))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('cvs.index', compact('cvs', 'jobs', 'selectedJob'));
    }

    public function create(Request $request): View
    {
        $jobs = JobPosting::orderBy('title')->get();

        $selectedJobId = $request->integer('job')
            ?: optional($jobs->first())->id;

        return view('cvs.upload', compact('jobs', 'selectedJobId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $extensions = implode(',', config('scoring.allowed_extensions', ['pdf', 'docx', 'txt']));
        $maxKb = (int) config('scoring.max_upload_kb', 10240);

        $data = $request->validate([
            'job_posting_id' => ['required', 'exists:job_postings,id'],
            'candidate_name' => ['nullable', 'string', 'max:150'],
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ["file", "mimes:{$extensions}", "max:{$maxKb}"],
        ]);

        $job = JobPosting::findOrFail($data['job_posting_id']);
        $queued = 0;

        foreach ($request->file('files') as $file) {
            $path = $file->store('cvs', 'local');

            $cv = CandidateCV::create([
                'job_posting_id' => $job->id,
                'candidate_name' => $data['candidate_name'] ?: $this->guessName($file->getClientOriginalName()),
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime' => $file->getClientMimeType(),
                'size' => $file->getSize(),
                'status' => CandidateCV::STATUS_PENDING,
            ]);

            ProcessCVJob::dispatch($cv->id);
            $queued++;
        }

        return redirect()
            ->route('cvs.index', ['job' => $job->id])
            ->with('status', "{$queued} CV(s) queued for parsing and scoring.");
    }

    public function show(CandidateCV $cv): View
    {
        $cv->load(['jobPosting', 'score', 'chunks']);

        return view('cvs.show', compact('cv'));
    }

    public function rescore(CandidateCV $cv): RedirectResponse
    {
        $cv->update([
            'status' => CandidateCV::STATUS_PENDING,
            'error' => null,
        ]);

        ProcessCVJob::dispatch($cv->id);

        return redirect()
            ->route('cvs.show', $cv)
            ->with('status', 'CV re-queued for scoring.');
    }

    public function destroy(CandidateCV $cv): RedirectResponse
    {
        if ($cv->path && Storage::disk('local')->exists($cv->path)) {
            Storage::disk('local')->delete($cv->path);
        }

        $cv->delete();

        return redirect()
            ->route('cvs.index')
            ->with('status', 'CV deleted.');
    }

    private function guessName(string $filename): string
    {
        return str(pathinfo($filename, PATHINFO_FILENAME))
            ->replace(['_', '-'], ' ')
            ->title()
            ->limit(60, '')
            ->toString();
    }
}
