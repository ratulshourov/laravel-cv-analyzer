@extends('layouts.app')

@section('title', $job->title)

@section('content')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('jobs.index') }}" class="text-xs text-slate-500 hover:text-slate-300">← Jobs</a>
            <h1 class="mt-1 text-2xl font-semibold text-white">{{ $job->title }}</h1>
            <p class="mt-1 text-sm text-slate-400">
                {{ ucfirst($job->seniority) }} · {{ $job->min_years }}+ years · {{ $job->cvs_count }} CV(s)
            </p>
        </div>
        <a href="{{ route('cvs.create', ['job' => $job->id]) }}" class="rounded-lg bg-indigo-500 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-400">
            Upload CVs
        </a>
    </div>

    <div class="mb-8 grid gap-4 lg:grid-cols-2">
        <div class="rounded-xl border border-white/10 bg-slate-900/60 p-5 text-sm">
            <h2 class="mb-2 text-xs uppercase tracking-wide text-slate-500">Description</h2>
            <p class="whitespace-pre-line text-slate-300">{{ $job->description }}</p>
            @if ($job->requirements)
                <h2 class="mt-4 mb-2 text-xs uppercase tracking-wide text-slate-500">Requirements</h2>
                <p class="whitespace-pre-line text-slate-300">{{ $job->requirements }}</p>
            @endif
        </div>
        <div class="rounded-xl border border-white/10 bg-slate-900/60 p-5 text-sm">
            <h2 class="mb-3 text-xs uppercase tracking-wide text-slate-500">Skill targets</h2>
            <div class="mb-4">
                <div class="mb-1 text-xs text-slate-500">Required</div>
                <div class="flex flex-wrap gap-1.5">
                    @forelse ($job->required_skills ?? [] as $skill)
                        <span class="rounded bg-indigo-500/15 px-2 py-0.5 text-xs text-indigo-300">{{ $skill }}</span>
                    @empty
                        <span class="text-xs text-slate-500">—</span>
                    @endforelse
                </div>
            </div>
            <div>
                <div class="mb-1 text-xs text-slate-500">Nice to have</div>
                <div class="flex flex-wrap gap-1.5">
                    @forelse ($job->nice_to_have_skills ?? [] as $skill)
                        <span class="rounded bg-white/10 px-2 py-0.5 text-xs text-slate-300">{{ $skill }}</span>
                    @empty
                        <span class="text-xs text-slate-500">—</span>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <section class="rounded-xl border border-white/10 bg-slate-900/60">
        <header class="border-b border-white/10 px-5 py-3">
            <h2 class="text-sm font-medium text-white">Ranking by score</h2>
        </header>
        <ul class="divide-y divide-white/5">
            @forelse ($scores as $score)
                <li class="flex items-center gap-4 px-5 py-3">
                    <span class="w-10 text-center text-lg font-semibold text-white">{{ $score->overall_score }}</span>
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('cvs.show', $score->candidate_cv_id) }}" class="truncate text-sm text-white hover:text-indigo-300">
                            {{ $score->candidateCV?->candidate_name ?: $score->candidateCV?->original_name }}
                        </a>
                        <div class="truncate text-xs text-slate-500">
                            Missing: {{ implode(', ', array_slice($score->missing_skills ?? [], 0, 5)) ?: 'none' }}
                        </div>
                    </div>
                    <span class="rounded-md bg-white/10 px-2 py-1 text-xs text-slate-300">{{ $score->verdictLabel() }}</span>
                </li>
            @empty
                <li class="px-5 py-10 text-center text-sm text-slate-500">
                    No CVs scored for this role yet.
                    <a href="{{ route('cvs.create', ['job' => $job->id]) }}" class="text-indigo-300">Upload one</a>.
                </li>
            @endforelse
        </ul>
    </section>

    @if ($cvs->isNotEmpty())
        <section class="mt-6 rounded-xl border border-white/10 bg-slate-900/60">
            <header class="border-b border-white/10 px-5 py-3">
                <h2 class="text-sm font-medium text-white">All uploaded CVs</h2>
            </header>
            <ul class="divide-y divide-white/5 text-sm">
                @foreach ($cvs as $cv)
                    <li class="flex items-center justify-between px-5 py-3">
                        <a href="{{ route('cvs.show', $cv) }}" class="text-white hover:text-indigo-300">{{ $cv->original_name }}</a>
                        <span class="text-xs {{ $cv->status === 'failed' ? 'text-rose-400' : 'text-slate-400' }}">{{ ucfirst($cv->status) }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
