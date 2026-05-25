<!doctype html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'AI Teacher Assistant Admin' }}</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        [x-cloak] { display: none !important; }
    </style>

    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="h-full bg-slate-50 text-slate-900 antialiased">
<div
    x-data="{
        sidebarVisible: JSON.parse(localStorage.getItem('admin_sidebar_visible') ?? 'true'),
        toggleSidebar() {
            this.sidebarVisible = !this.sidebarVisible;
            localStorage.setItem('admin_sidebar_visible', JSON.stringify(this.sidebarVisible));
        }
    }"
    class="min-h-screen"
>
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <aside
            x-show="sidebarVisible"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-x-4"
            x-transition:enter-end="opacity-100 translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-x-0"
            x-transition:leave-end="opacity-0 -translate-x-4"
            class="flex w-72 shrink-0 flex-col border-r border-slate-200 bg-white"
        >
            <!-- Brand -->
            <div class="flex h-20 items-center justify-between border-b border-slate-200 px-6">
                <a href="{{ url('/') }}" class="flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-slate-900 text-sm font-bold text-white shadow-sm">
                        AI
                    </div>
                    <div>
                        <div class="text-xs font-medium uppercase tracking-[0.18em] text-slate-400">
                            Admin Console
                        </div>
                        <div class="text-sm font-semibold text-slate-900">
                            AI Teacher Assistant
                        </div>
                    </div>
                </a>

                <button
                    type="button"
                    class="inline-flex items-center justify-center rounded-xl p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-700"
                    @click="toggleSidebar()"
                    title="Hide sidebar"
                >
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M12.293 15.707a1 1 0 010-1.414L16.586 10l-4.293-4.293a1 1 0 111.414-1.414l5 5a1 1 0 010 1.414l-5 5a1 1 0 01-1.414 0zM8.707 4.293a1 1 0 010 1.414L4.414 10l4.293 4.293a1 1 0 01-1.414 1.414l-5-5a1 1 0 010-1.414l5-5a1 1 0 011.414 0z" clip-rule="evenodd"/>
                    </svg>
                </button>
            </div>

            <!-- Navigation -->
            <div class="flex-1 overflow-y-auto px-4 py-5">
                <div class="mb-6">
                    <div class="px-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">
                        Workspace
                    </div>

                    <nav class="mt-3 space-y-1.5">
                        <a href="{{ url('/') }}"
                           class="group flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-medium transition {{ request()->is('/') ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' }}">
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl {{ request()->is('/') ? 'bg-white/10 text-white' : 'bg-slate-100 text-slate-600 group-hover:bg-white' }}">
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M10.707 1.707a1 1 0 00-1.414 0l-7 7A1 1 0 003 10.414V17a2 2 0 002 2h3a1 1 0 001-1v-4h2v4a1 1 0 001 1h3a2 2 0 002-2v-6.586a1 1 0 00-.293-.707l-7-7z"/>
                                </svg>
                            </span>
                            <div>
                                <div>Dashboard</div>
                                <div class="text-xs {{ request()->is('/') ? 'text-slate-300' : 'text-slate-400' }}">Overview & quick actions</div>
                            </div>
                        </a>
                    </nav>
                </div>

                <div class="mb-6">
                    <div class="px-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">
                        Content Library
                    </div>

                    <nav class="mt-3 space-y-1.5">
                        <a href="{{ route('ai.docs.index') }}"
                           class="group flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('ai.docs.*') ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' }}">
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl {{ request()->routeIs('ai.docs.*') ? 'bg-white/10 text-white' : 'bg-slate-100 text-slate-600 group-hover:bg-white' }}">
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M4 3a2 2 0 012-2h5.586A2 2 0 0113 1.586L16.414 5A2 2 0 0117 6.414V17a2 2 0 01-2 2H6a2 2 0 01-2-2V3z"/>
                                </svg>
                            </span>
                            <div>
                                <div>Documents</div>
                                <div class="text-xs {{ request()->routeIs('ai.docs.*') ? 'text-slate-300' : 'text-slate-400' }}">Source PDFs and ingestion</div>
                            </div>
                        </a>

                        <a href="{{ route('ai.sets.index') }}"
                           class="group flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('ai.sets.*') ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' }}">
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl {{ request()->routeIs('ai.sets.*') ? 'bg-white/10 text-white' : 'bg-slate-100 text-slate-600 group-hover:bg-white' }}">
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M2 5a2 2 0 012-2h4a2 2 0 011.6.8l.8 1.067A2 2 0 0012 5h4a2 2 0 012 2v1H2V5z"/>
                                    <path d="M2 9h16v6a2 2 0 01-2 2H4a2 2 0 01-2-2V9z"/>
                                </svg>
                            </span>
                            <div>
                                <div>Content Sets</div>
                                <div class="text-xs {{ request()->routeIs('ai.sets.*') ? 'text-slate-300' : 'text-slate-400' }}">Grade and subject packs</div>
                            </div>
                        </a>
                    </nav>
                </div>

                <div class="mb-6">
                    <div class="px-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">
                        AI Tools
                    </div>

                    <nav class="mt-3 space-y-1.5">
                        <a href="{{ route('ai.retrieval.index') }}"
                           class="group flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('ai.retrieval.*') ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' }}">
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl {{ request()->routeIs('ai.retrieval.*') ? 'bg-white/10 text-white' : 'bg-slate-100 text-slate-600 group-hover:bg-white' }}">
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M12.9 14.32A8 8 0 1114.32 12.9l3.39 3.39a1 1 0 01-1.42 1.42l-3.39-3.39zM8 14a6 6 0 100-12 6 6 0 000 12z"/>
                                </svg>
                            </span>
                            <div>
                                <div>Retrieval Tester</div>
                                <div class="text-xs {{ request()->routeIs('ai.retrieval.*') ? 'text-slate-300' : 'text-slate-400' }}">Search quality validation</div>
                            </div>
                        </a>

                        <a href="{{ route('ai.generate.index') }}"
                           class="group flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('ai.generate.*') || request()->routeIs('ai.artifacts.*') ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' }}">
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl {{ request()->routeIs('ai.generate.*') || request()->routeIs('ai.artifacts.*') ? 'bg-white/10 text-white' : 'bg-slate-100 text-slate-600 group-hover:bg-white' }}">
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M11 3a1 1 0 10-2 0v1.07A7.002 7.002 0 004.07 9H3a1 1 0 100 2h1.07A7.002 7.002 0 009 15.93V17a1 1 0 102 0v-1.07A7.002 7.002 0 0015.93 11H17a1 1 0 100-2h-1.07A7.002 7.002 0 0011 4.07V3zm-1 4a3 3 0 100 6 3 3 0 000-6z"/>
                                </svg>
                            </span>
                            <div>
                                <div>Generator</div>
                                <div class="text-xs {{ request()->routeIs('ai.generate.*') || request()->routeIs('ai.artifacts.*') ? 'text-slate-300' : 'text-slate-400' }}">Notes, quizzes, exams</div>
                            </div>
                        </a>
                    </nav>
                </div>
            </div>

            <!-- Sidebar footer -->
            <div class="border-t border-slate-200 p-4">
                <div class="rounded-2xl bg-slate-50 p-4">
                    <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">
                        Next phase
                    </div>
                    <div class="mt-2 text-sm font-semibold text-slate-900">
                        Authentication & roles
                    </div>
                    <p class="mt-1 text-xs leading-5 text-slate-500">
                        Add login, user menu, role-based permissions, and protected admin routes.
                    </p>
                </div>
            </div>
        </aside>

        <!-- Main area -->
        <div class="flex min-h-screen min-w-0 flex-1 flex-col">
            <!-- Top bar -->
            <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur">
                <div class="flex h-20 items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-3">
                        <button
                            type="button"
                            class="inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-white p-2.5 text-slate-600 hover:bg-slate-50"
                            @click="toggleSidebar()"
                            :title="sidebarVisible ? 'Hide sidebar' : 'Show sidebar'"
                        >
                            <svg x-show="sidebarVisible" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M12.293 15.707a1 1 0 010-1.414L16.586 10l-4.293-4.293a1 1 0 111.414-1.414l5 5a1 1 0 010 1.414l-5 5a1 1 0 01-1.414 0zM8.707 4.293a1 1 0 010 1.414L4.414 10l4.293 4.293a1 1 0 01-1.414 1.414l-5-5a1 1 0 010-1.414l5-5a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>

                            <svg x-show="!sidebarVisible" x-cloak class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M3 5a1 1 0 011-1h12a1 1 0 110 2H4A1 1 0 013 5zm0 5a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 5a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z" clip-rule="evenodd"/>
                            </svg>
                        </button>

                        <div class="min-w-0">
                            <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">
                                Administration
                            </div>
                            <h1 class="truncate text-lg font-semibold text-slate-900">
                                {{ $header ?? 'AI Teacher Assistant' }}
                            </h1>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 sm:gap-3">
                        <a href="{{ route('ai.docs.create') }}"
                           class="hidden xl:inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                            Upload Document
                        </a>

                        <a href="{{ route('ai.sets.create') }}"
                           class="inline-flex items-center rounded-2xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800">
                            New Content Set
                        </a>

                        <div class="ml-1 hidden h-10 w-px bg-slate-200 sm:block"></div>

                        <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white px-3 py-2 shadow-sm">
                            <div class="hidden text-right sm:block">
                                <div class="text-sm font-semibold text-slate-900">Admin User</div>
                                <div class="text-xs text-slate-500">Authentication coming next</div>
                            </div>
                            <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-slate-100 font-semibold text-slate-700">
                                A
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Alerts -->
            <div class="px-4 pt-6 sm:px-6 lg:px-8">
                @if(session('status'))
                    <div class="mb-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-sm whitespace-pre-wrap">
                        {{ session('status') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-4 text-sm text-rose-800 shadow-sm">
                        <div class="mb-2 font-semibold">Please fix the following:</div>
                        <ul class="list-disc space-y-1 pl-5">
                            @foreach($errors->all() as $e)
                                <li>{{ $e }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <!-- Page content -->
            <main class="flex-1 px-4 pb-8 sm:px-6 lg:px-8">
                {{ $slot }}
            </main>
        </div>
    </div>
</div>
</body>
</html>