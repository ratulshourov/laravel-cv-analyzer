@extends('layouts.app')

@section('title', 'Jobs')

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-semibold text-white">Job requirements</h1>
        <a href="{{ route('jobs.create') }}" class="rounded-lg bg-indigo-500 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-400">New job</a>
    </div>

    <div class="overflow-hidden rounded-xl border border-white/10 bg-slate-900/60">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-white/10 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-5 py-3">Role</th>
                    <th class="px-5 py-3">Seniority</th>
                    <th class="px-5 py-3">Min years</th>
                    <th class="px-5 py-3">CVs</th>
                    <th class="px-5 py-3">Scores</th>
                    <th class="px-5 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5">
                @forelse ($jobs as $job)
                    <tr>
                        <td class="px-5 py-3">
                            <a href="{{ route('jobs.show', $job) }}" class="font-medium text-white hover:text-indigo-300">{{ $job->title }}</a>
                        </td>
                        <td class="px-5 py-3 text-slate-400">{{ ucfirst($job->seniority) }}</td>
                        <td class="px-5 py-3 text-slate-400">{{ $job->min_years }}+</td>
                        <td class="px-5 py-3 text-slate-400">{{ $job->cvs_count }}</td>
                        <td class="px-5 py-3 text-slate-400">{{ $job->scores_count }}</td>
                        <td class="px-5 py-3 text-right">
                            <a href="{{ route('cvs.create', ['job' => $job->id]) }}" class="text-xs text-indigo-300 hover:text-indigo-200">Upload CV</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-slate-500">
                            No job requirements yet. <a href="{{ route('jobs.create') }}" class="text-indigo-300">Create one</a>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $jobs->links() }}</div>
@endsection
