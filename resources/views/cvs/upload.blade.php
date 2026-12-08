@extends('layouts.app')

@section('title', 'Upload CVs')

@section('content')
    <h1 class="mb-6 text-2xl font-semibold text-white">Upload CVs</h1>

    @if ($jobs->isEmpty())
        <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-5 text-sm text-amber-200">
            Create a <a href="{{ route('jobs.create') }}" class="underline">job requirement</a> first so the CV can be scored against it.
        </div>
    @else
        <form method="POST" action="{{ route('cvs.store') }}" enctype="multipart/form-data"
              class="space-y-5 rounded-xl border border-white/10 bg-slate-900/60 p-6">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="mb-1 block text-xs uppercase tracking-wide text-slate-500">Job requirement</span>
                    <select name="job_posting_id" required
                            class="w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-sm text-white focus:border-indigo-400 focus:outline-none">
                        @foreach ($jobs as $job)
                            <option value="{{ $job->id }}" @selected($selectedJobId === $job->id)>
                                {{ $job->title }} — {{ ucfirst($job->seniority) }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label class="block">
                    <span class="mb-1 block text-xs uppercase tracking-wide text-slate-500">Candidate name (optional)</span>
                    <input name="candidate_name" value="{{ old('candidate_name') }}" placeholder="Leave blank to use the file name"
                           class="w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-sm text-white focus:border-indigo-400 focus:outline-none">
                </label>
            </div>

            <label class="block cursor-pointer rounded-xl border border-dashed border-white/20 bg-slate-950/60 px-6 py-10 text-center hover:border-indigo-400/60">
                <input type="file" name="files[]" multiple required accept=".pdf,.docx,.txt"
                       class="mx-auto block text-sm text-slate-400 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-500 file:px-4 file:py-2 file:text-sm file:font-medium file:text-white hover:file:bg-indigo-400">
                <p class="mt-3 text-xs text-slate-500">PDF, DOCX or TXT · up to {{ (int) config('scoring.max_upload_kb', 10240) / 1024 }} MB each · multiple files allowed</p>
            </label>

            <p class="text-xs text-slate-500">
                Each CV is queued: text extraction → section chunking → local embedding ({{ config('services.ollama.embedding_model') }})
                → Qdrant indexing → RAG retrieval → scoring with {{ config('services.ollama.chat_model') }}.
                Make sure a queue worker is running.
            </p>

            <div class="flex justify-end">
                <button type="submit" class="rounded-lg bg-indigo-500 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-400">
                    Upload &amp; queue
                </button>
            </div>
        </form>
    @endif
@endsection
