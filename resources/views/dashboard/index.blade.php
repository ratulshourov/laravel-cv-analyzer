@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-white">CV screening dashboard</h1>
            <p class="mt-1 text-sm text-slate-400">
                Local Qwen3 scoring over vector-retrieved CV excerpts — nothing leaves this machine.
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('jobs.create') }}" class="rounded-lg border border-white/15 px-4 py-2 text-sm text-slate-200 hover:bg-white/5">New job</a>
            <a href="{{ route('cvs.create') }}" class="rounded-lg bg-indigo-500 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-400">Upload CVs</a>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ([
            ['Jobs', $stats['jobs']],
            ['CVs', $stats['cvs']],
            ['Scored', $stats['scored']],
            ['In queue', $stats['pending']],
            ['Failed', $stats['failed']],
            ['Avg score', $stats['avg_score']],
        ] as [$label, $value])
            <div class="rounded-xl border border-white/10 bg-slate-900/60 p-4">
                <div class="text-xs uppercase tracking-wide text-slate-500">{{ $label }}</div>
                <div class="mt-1 text-2xl font-semibold text-white">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-white/10 bg-slate-900/60">
            <header class="flex items-center justify-between border-b border-white/10 px-5 py-3">
                <h2 class="text-sm font-medium text-white">Latest scores</h2>
                <a href="{{ route('cvs.index') }}" class="text-xs text-indigo-300 hover:text-indigo-200">All CVs</a>
            </header>
            <ul class="divide-y divide-white/5">
                @forelse ($recent as $score)
                    <li class="flex items-center justify-between gap-4 px-5 py-3">
                        <div class="min-w-0">
                            <a href="{{ route('cvs.show', $score->candidate_cv_id) }}" class="truncate text-sm text-white hover:text-indigo-300">
                                {{ $score->candidateCV?->candidate_name ?: $score->candidateCV?->original_name }}
                            </a>
                            <div class="truncate text-xs text-slate-500">{{ $score->jobPosting?->title }}</div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-xs text-slate-400">{{ $score->verdictLabel() }}</span>
                            <span class="rounded-md bg-white/10 px-2 py-1 text-sm font-semibold text-white">{{ $score->overall_score }}</span>
                        </div>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-slate-500">No scores yet. Create a job and upload a CV.</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-xl border border-white/10 bg-slate-900/60">
            <header class="flex items-center justify-between border-b border-white/10 px-5 py-3">
                <h2 class="text-sm font-medium text-white">Open roles</h2>
                <a href="{{ route('jobs.index') }}" class="text-xs text-indigo-300 hover:text-indigo-200">All jobs</a>
            </header>
            <ul class="divide-y divide-white/5">
                @forelse ($jobs as $job)
                    <li class="flex items-center justify-between gap-4 px-5 py-3">
                        <div class="min-w-0">
                            <a href="{{ route('jobs.show', $job) }}" class="truncate text-sm text-white hover:text-indigo-300">{{ $job->title }}</a>
                            <div class="text-xs text-slate-500">{{ ucfirst($job->seniority) }} · {{ $job->min_years }}+ yrs</div>
                        </div>
                        <span class="text-xs text-slate-400">{{ $job->cvs_count }} CV(s)</span>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-slate-500">No job postings yet.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
