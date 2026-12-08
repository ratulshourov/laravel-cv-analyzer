@extends('layouts.app')

@section('title', 'CVs')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-semibold text-white">Candidate CVs</h1>
        <div class="flex items-center gap-3">
            <form method="GET" action="{{ route('cvs.index') }}">
                <select name="job" onchange="this.form.submit()"
                        class="rounded-lg border border-white/10 bg-slate-900 px-3 py-2 text-sm text-white focus:border-indigo-400 focus:outline-none">
                    <option value="">All roles</option>
                    @foreach ($jobs as $job)
                        <option value="{{ $job->id }}" @selected($selectedJob?->id === $job->id)>{{ $job->title }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('cvs.create') }}" class="rounded-lg bg-indigo-500 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-400">Upload</a>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-white/10 bg-slate-900/60">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-white/10 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-5 py-3">Candidate</th>
                    <th class="px-5 py-3">Role</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Score</th>
                    <th class="px-5 py-3">Uploaded</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5">
                @forelse ($cvs as $cv)
                    <tr>
                        <td class="px-5 py-3">
                            <a href="{{ route('cvs.show', $cv) }}" class="font-medium text-white hover:text-indigo-300">
                                {{ $cv->candidate_name ?: $cv->original_name }}
                            </a>
                            <div class="text-xs text-slate-500">{{ $cv->original_name }}</div>
                        </td>
                        <td class="px-5 py-3 text-slate-400">{{ $cv->jobPosting?->title ?? '—' }}</td>
                        <td class="px-5 py-3">
                            @php
                                $tone = match ($cv->status) {
                                    'scored' => 'bg-emerald-500/15 text-emerald-300',
                                    'failed' => 'bg-rose-500/15 text-rose-300',
                                    default => 'bg-amber-500/15 text-amber-300',
                                };
                            @endphp
                            <span class="rounded px-2 py-0.5 text-xs {{ $tone }}">{{ ucfirst($cv->status) }}</span>
                        </td>
                        <td class="px-5 py-3 text-slate-300">{{ $cv->score?->overall_score ?? '—' }}</td>
                        <td class="px-5 py-3 text-xs text-slate-500">{{ $cv->created_at?->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-slate-500">
                            No CVs uploaded yet. <a href="{{ route('cvs.create') }}" class="text-indigo-300">Upload one</a>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $cvs->links() }}</div>
@endsection
