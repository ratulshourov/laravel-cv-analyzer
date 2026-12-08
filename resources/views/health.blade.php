@extends('layouts.app')

@section('title', 'Health')

@section('content')
    <h1 class="mb-6 text-2xl font-semibold text-white">Stack health</h1>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($checks as $service => $ok)
            <div class="rounded-xl border {{ $ok ? 'border-emerald-500/30 bg-emerald-500/5' : 'border-rose-500/30 bg-rose-500/5' }} p-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs uppercase tracking-wide text-slate-400">{{ $service }}</span>
                    <span class="rounded px-2 py-0.5 text-xs font-medium {{ $ok ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300' }}">
                        {{ $ok ? 'OK' : 'FAIL' }}
                    </span>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-6 rounded-xl border border-white/10 bg-slate-900/60 p-5 text-sm">
        <dl class="grid gap-3 sm:grid-cols-3">
            <div>
                <dt class="text-xs uppercase tracking-wide text-slate-500">Chat model</dt>
                <dd class="mt-1 text-white">{{ $chatModel }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-slate-500">Embedding model</dt>
                <dd class="mt-1 text-white">{{ $embeddingModel }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-slate-500">Qdrant collection</dt>
                <dd class="mt-1 text-white">{{ $collection }}</dd>
            </div>
        </dl>

        <div class="mt-5">
            <div class="text-xs uppercase tracking-wide text-slate-500">Installed Ollama models</div>
            <div class="mt-2 flex flex-wrap gap-2">
                @forelse ($models as $model)
                    <span class="rounded-md bg-white/10 px-2 py-1 text-xs text-slate-200">{{ $model }}</span>
                @empty
                    <span class="text-xs text-slate-500">None reported.</span>
                @endforelse
            </div>
        </div>
    </div>
@endsection
