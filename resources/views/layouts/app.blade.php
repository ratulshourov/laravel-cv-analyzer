<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'CV Score') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="h-full bg-slate-950 text-slate-200 antialiased">
    <div class="min-h-full">
        <header class="border-b border-white/10 bg-slate-900/60 backdrop-blur">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-3">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-semibold text-white">
                    <span class="grid size-8 place-items-center rounded-lg bg-indigo-500/20 text-indigo-300">CV</span>
                    <span>CV Score <span class="text-slate-500">· local AI</span></span>
                </a>
                <nav class="flex items-center gap-1 text-sm">
                    @php
                        $links = [
                            ['dashboard', 'Dashboard'],
                            ['jobs.index', 'Jobs'],
                            ['cvs.index', 'CVs'],
                            ['cvs.create', 'Upload'],
                            ['health', 'Health'],
                        ];
                    @endphp
                    @foreach ($links as [$route, $label])
                        <a href="{{ route($route) }}"
                           class="rounded-md px-3 py-1.5 transition {{ request()->routeIs($route.'.*') || request()->routeIs($route) ? 'bg-white/10 text-white' : 'text-slate-400 hover:text-white' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-6 py-8">
            @if (session('status'))
                <div class="mb-6 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 rounded-lg border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>
