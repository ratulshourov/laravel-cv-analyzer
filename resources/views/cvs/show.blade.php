@extends('layouts.app')

@section('title', $cv->candidate_name ?: $cv->original_name)

@section('content')
    @php($score = $cv->score)

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('cvs.index', ['job' => $cv->job_posting_id]) }}" class="text-xs text-slate-500 hover:text-slate-300">← CVs</a>
            <h1 class="mt-1 text-2xl font-semibold text-white">{{ $cv->candidate_name ?: $cv->original_name }}</h1>
            <p class="mt-1 text-sm text-slate-400">
                {{ $cv->jobPosting?->title ?? 'No role' }} ·
                <span class="{{ $cv->status === 'failed' ? 'text-rose-400' : '' }}">{{ ucfirst($cv->status) }}</span>
                · {{ number_format($cv->size / 1024, 0) }} KB
            </p>
        </div>
        <div class="flex gap-2">
            <form method="POST" action="{{ route('cvs.rescore', $cv) }}">
                @csrf
                <button class="rounded-lg border border-white/15 px-4 py-2 text-sm text-slate-200 hover:bg-white/5">Re-score</button>
            </form>
            <form method="POST" action="{{ route('cvs.destroy', $cv) }}" onsubmit="return confirm('Delete this CV and its score?')">
                @csrf
                @method('DELETE')
                <button class="rounded-lg border border-rose-500/30 px-4 py-2 text-sm text-rose-300 hover:bg-rose-500/10">Delete</button>
            </form>
        </div>
    </div>

    @if ($cv->status === 'failed')
        <div class="mb-6 rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-200">
            <div class="font-medium">Processing failed</div>
            <p class="mt-1 break-words">{{ $cv->error }}</p>
        </div>
    @endif

    @if ($cv->isProcessing())
        <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-5 text-sm text-amber-200">
            This CV is queued or processing. Run <code class="rounded bg-black/30 px-1">php artisan queue:work</code> if nothing moves.
            <script>setTimeout(() => location.reload(), 5000)</script>
        </div>
    @elseif ($score)
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="rounded-xl border border-white/10 bg-slate-900/60 p-6">
                <div class="text-xs uppercase tracking-wide text-slate-500">Overall score</div>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-5xl font-semibold text-white">{{ $score->overall_score }}</span>
                    <span class="text-sm text-slate-500">/ 100</span>
                </div>
                @php
                    $badge = match ($score->verdict) {
                        'strong_match' => 'bg-emerald-500/15 text-emerald-300',
                        'match' => 'bg-sky-500/15 text-sky-300',
                        'weak_match' => 'bg-amber-500/15 text-amber-300',
                        default => 'bg-rose-500/15 text-rose-300',
                    };
                @endphp
                <span class="mt-3 inline-block rounded-md px-2.5 py-1 text-xs font-medium {{ $badge }}">
                    {{ $score->verdictLabel() }}
                </span>
                <dl class="mt-5 space-y-1 text-xs text-slate-500">
                    <div class="flex justify-between"><dt>Model</dt><dd>{{ $score->model }}</dd></div>
                    <div class="flex justify-between"><dt>Time</dt><dd>{{ number_format($score->duration_ms / 1000, 1) }}s</dd></div>
                    <div class="flex justify-between"><dt>Scored</dt><dd>{{ $score->updated_at?->diffForHumans() }}</dd></div>
                </dl>
            </div>

            <div class="rounded-xl border border-white/10 bg-slate-900/60 p-6 lg:col-span-2">
                <h2 class="mb-4 text-xs uppercase tracking-wide text-slate-500">Criterion breakdown</h2>
                <div class="space-y-3">
                    @foreach ($score->breakdown ?? [] as $key => $row)
                        @php($pct = $row['max'] > 0 ? ($row['score'] / $row['max']) * 100 : 0)
                        <div>
                            <div class="mb-1 flex items-center justify-between text-xs">
                                <span class="font-medium text-slate-300">{{ ucwords(str_replace('_', ' ', $key)) }}</span>
                                <span class="text-slate-500">{{ $row['score'] }} / {{ $row['max'] }}</span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-white/10">
                                <div class="h-full rounded-full bg-indigo-400" style="width: {{ $pct }}%"></div>
                            </div>
                            @if (! empty($row['reason']))
                                <p class="mt-1 text-xs text-slate-500">{{ $row['reason'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="mt-6 grid gap-4 md:grid-cols-2">
            @foreach ([
                ['Matched skills', $score->matched_skills, 'text-emerald-400'],
                ['Missing skills', $score->missing_skills, 'text-rose-400'],
                ['Strengths', $score->strengths, 'text-sky-400'],
                ['Gaps', $score->gaps, 'text-amber-400'],
                ['Recommendations', $score->recommendations, 'text-indigo-400'],
            ] as [$heading, $items, $tone])
                <div class="rounded-xl border border-white/10 bg-slate-900/60 p-5">
                    <h3 class="mb-3 text-xs uppercase tracking-wide text-slate-500">{{ $heading }}</h3>
                    <ul class="space-y-1.5 text-sm">
                        @forelse ($items ?? [] as $item)
                            <li class="flex gap-2 text-slate-300">
                                <span class="mt-0.5 {{ $tone }}">•</span>
                                <span>{{ $item }}</span>
                            </li>
                        @empty
                            <li class="text-xs text-slate-500">—</li>
                        @endforelse
                    </ul>
                </div>
            @endforeach
        </div>
    @else
        <div class="rounded-xl border border-white/10 bg-slate-900/60 p-6 text-sm text-slate-400">
            No score yet.
        </div>
    @endif

    @if ($cv->chunks->isNotEmpty())
        <details class="mt-6 rounded-xl border border-white/10 bg-slate-900/60 p-5">
            <summary class="cursor-pointer text-sm font-medium text-white">
                Indexed chunks ({{ $cv->chunks->count() }})
            </summary>
            <div class="mt-4 space-y-3">
                @foreach ($cv->chunks as $chunk)
                    <div class="rounded-lg bg-slate-950/60 p-3">
                        <div class="mb-1 text-xs uppercase tracking-wide text-indigo-300">{{ $chunk->section }} · #{{ $chunk->position }}</div>
                        <p class="whitespace-pre-line text-xs text-slate-400">{{ \Illuminate\Support\Str::limit($chunk->content, 600) }}</p>
                    </div>
                @endforeach
            </div>
        </details>
    @endif
@endsection
