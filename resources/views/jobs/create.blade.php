@extends('layouts.app')

@section('title', 'New job')

@section('content')
    <h1 class="mb-6 text-2xl font-semibold text-white">New job requirement</h1>

    <form method="POST" action="{{ route('jobs.store') }}" class="space-y-5 rounded-xl border border-white/10 bg-slate-900/60 p-6">
        @csrf

        <div class="grid gap-4 sm:grid-cols-3">
            <label class="block sm:col-span-1">
                <span class="mb-1 block text-xs uppercase tracking-wide text-slate-500">Role title</span>
                <input name="title" value="{{ old('title', 'Laravel Developer') }}" required
                       class="w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-sm text-white focus:border-indigo-400 focus:outline-none">
            </label>
            <label class="block">
                <span class="mb-1 block text-xs uppercase tracking-wide text-slate-500">Seniority</span>
                <select name="seniority" class="w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-sm text-white focus:border-indigo-400 focus:outline-none">
                    @foreach (['junior', 'mid', 'senior', 'lead'] as $level)
                        <option value="{{ $level }}" @selected(old('seniority', 'mid') === $level)>{{ ucfirst($level) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="mb-1 block text-xs uppercase tracking-wide text-slate-500">Min years</span>
                <input type="number" name="min_years" min="0" max="40" value="{{ old('min_years', 3) }}"
                       class="w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-sm text-white focus:border-indigo-400 focus:outline-none">
            </label>
        </div>

        <label class="block">
            <span class="mb-1 block text-xs uppercase tracking-wide text-slate-500">Description</span>
            <textarea name="description" rows="5" required
                      class="w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-sm text-white focus:border-indigo-400 focus:outline-none">{{ old('description', 'We are looking for a Laravel developer to build and maintain REST APIs, work with MySQL, background queues and automated tests.') }}</textarea>
        </label>

        <label class="block">
            <span class="mb-1 block text-xs uppercase tracking-wide text-slate-500">Requirements</span>
            <textarea name="requirements" rows="4"
                      class="w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-sm text-white focus:border-indigo-400 focus:outline-none">{{ old('requirements') }}</textarea>
        </label>

        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block">
                <span class="mb-1 block text-xs uppercase tracking-wide text-slate-500">Required skills (comma separated)</span>
                <input name="required_skills" value="{{ old('required_skills', 'PHP, Laravel, MySQL, REST API, Git') }}"
                       class="w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-sm text-white focus:border-indigo-400 focus:outline-none">
            </label>
            <label class="block">
                <span class="mb-1 block text-xs uppercase tracking-wide text-slate-500">Nice to have</span>
                <input name="nice_to_have_skills" value="{{ old('nice_to_have_skills', 'Redis, Docker, PHPUnit, Livewire, Vue') }}"
                       class="w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-sm text-white focus:border-indigo-400 focus:outline-none">
            </label>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('jobs.index') }}" class="rounded-lg border border-white/15 px-4 py-2 text-sm text-slate-300 hover:bg-white/5">Cancel</a>
            <button type="submit" class="rounded-lg bg-indigo-500 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-400">Create job</button>
        </div>
    </form>
@endsection
