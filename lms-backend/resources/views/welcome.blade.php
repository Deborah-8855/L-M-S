@php
    $title = 'AI Teacher Assistant';
@endphp

<x-admin-layout :title="$title" header="Dashboard">
    <div class="space-y-8">
        <!-- Hero -->
        <section class="overflow-hidden rounded-3xl bg-slate-900 text-white shadow-xl">
            <div class="grid grid-cols-1 gap-8 px-6 py-8 md:px-8 md:py-10 lg:grid-cols-2 lg:px-10 lg:py-12">
                <div class="flex flex-col justify-center">
                    <div class="inline-flex w-fit items-center rounded-full bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-slate-200">
                        AI-Powered School Admin
                    </div>

                    <h1 class="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl">
                        Build, manage, and generate academic content with confidence.
                    </h1>

                    <p class="mt-4 max-w-2xl text-sm leading-6 text-slate-300 sm:text-base">
                        Centralize curriculum documents, organize grade and subject content sets,
                        validate retrieval quality, and generate classroom-ready materials such as
                        notes, lesson plans, quizzes, and exams.
                    </p>

                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="{{ route('ai.docs.create') }}"
                           class="inline-flex items-center rounded-2xl bg-white px-5 py-3 text-sm font-semibold text-slate-900 shadow-sm hover:bg-slate-100">
                            Upload first document
                        </a>

                        <a href="{{ route('ai.sets.create') }}"
                           class="inline-flex items-center rounded-2xl border border-white/20 px-5 py-3 text-sm font-semibold text-white hover:bg-white/10">
                            Create content set
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="rounded-3xl border border-white/10 bg-white/5 p-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Step 1</div>
                        <div class="mt-3 text-lg font-semibold">Upload Documents</div>
                        <p class="mt-2 text-sm leading-6 text-slate-300">
                            Add syllabuses, textbooks, past papers, and supporting PDFs.
                        </p>
                    </div>

                    <div class="rounded-3xl border border-white/10 bg-white/5 p-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Step 2</div>
                        <div class="mt-3 text-lg font-semibold">Create Content Sets</div>
                        <p class="mt-2 text-sm leading-6 text-slate-300">
                            Organize documents into grade and subject learning packs.
                        </p>
                    </div>

                    <div class="rounded-3xl border border-white/10 bg-white/5 p-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Step 3</div>
                        <div class="mt-3 text-lg font-semibold">Test Retrieval</div>
                        <p class="mt-2 text-sm leading-6 text-slate-300">
                            Confirm the right chunks are being found before generation.
                        </p>
                    </div>

                    <div class="rounded-3xl border border-white/10 bg-white/5 p-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Step 4</div>
                        <div class="mt-3 text-lg font-semibold">Generate Artifacts</div>
                        <p class="mt-2 text-sm leading-6 text-slate-300">
                            Produce notes, lesson plans, quizzes, and exams for teachers.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Quick actions -->
        <section class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            <a href="{{ route('ai.docs.index') }}" class="group rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-700">
                    <svg class="h-6 w-6" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M4 3a2 2 0 012-2h5.586A2 2 0 0113 1.586L16.414 5A2 2 0 0117 6.414V17a2 2 0 01-2 2H6a2 2 0 01-2-2V3z"/>
                    </svg>
                </div>
                <h3 class="mt-4 text-base font-semibold text-slate-900">Documents</h3>
                <p class="mt-2 text-sm leading-6 text-slate-500">
                    Review uploaded files, ingestion status, chunks, and embedding progress.
                </p>
            </a>

            <a href="{{ route('ai.sets.index') }}" class="group rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-700">
                    <svg class="h-6 w-6" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M2 5a2 2 0 012-2h4a2 2 0 011.6.8l.8 1.067A2 2 0 0012 5h4a2 2 0 012 2v1H2V5z"/>
                        <path d="M2 9h16v6a2 2 0 01-2 2H4a2 2 0 01-2-2V9z"/>
                    </svg>
                </div>
                <h3 class="mt-4 text-base font-semibold text-slate-900">Content Sets</h3>
                <p class="mt-2 text-sm leading-6 text-slate-500">
                    Combine syllabus, textbooks, and past papers into reusable scopes.
                </p>
            </a>

            <a href="{{ route('ai.retrieval.index') }}" class="group rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-700">
                    <svg class="h-6 w-6" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M12.9 14.32A8 8 0 1114.32 12.9l3.39 3.39a1 1 0 01-1.42 1.42l-3.39-3.39zM8 14a6 6 0 100-12 6 6 0 000 12z"/>
                    </svg>
                </div>
                <h3 class="mt-4 text-base font-semibold text-slate-900">Retrieval Tester</h3>
                <p class="mt-2 text-sm leading-6 text-slate-500">
                    Inspect search results and verify that filters and relevance work correctly.
                </p>
            </a>

            <a href="{{ route('ai.generate.index') }}" class="group rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-700">
                    <svg class="h-6 w-6" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M11 3a1 1 0 10-2 0v1.07A7.002 7.002 0 004.07 9H3a1 1 0 100 2h1.07A7.002 7.002 0 009 15.93V17a1 1 0 102 0v-1.07A7.002 7.002 0 0015.93 11H17a1 1 0 100-2h-1.07A7.002 7.002 0 0011 4.07V3zm-1 4a3 3 0 100 6 3 3 0 000-6z"/>
                    </svg>
                </div>
                <h3 class="mt-4 text-base font-semibold text-slate-900">Generator</h3>
                <p class="mt-2 text-sm leading-6 text-slate-500">
                    Generate teacher-facing learning artifacts from validated content.
                </p>
            </a>
        </section>

        <!-- Product workflow -->
        <section class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Platform flow</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">How admins will use this system</h2>
                    </div>
                </div>

                <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="rounded-2xl bg-slate-50 p-4">
                        <div class="text-sm font-semibold text-slate-900">1. Content ingestion</div>
                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            Admin uploads academic PDFs and sends them for ingestion into chunks and embeddings.
                        </p>
                    </div>

                    <div class="rounded-2xl bg-slate-50 p-4">
                        <div class="text-sm font-semibold text-slate-900">2. Scope management</div>
                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            Admin groups documents into content sets based on country, grade, and subject.
                        </p>
                    </div>

                    <div class="rounded-2xl bg-slate-50 p-4">
                        <div class="text-sm font-semibold text-slate-900">3. Retrieval validation</div>
                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            Admin tests whether the system retrieves the correct source material before generation.
                        </p>
                    </div>

                    <div class="rounded-2xl bg-slate-50 p-4">
                        <div class="text-sm font-semibold text-slate-900">4. Artifact generation</div>
                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            Admin or curriculum teams generate notes, lesson plans, quizzes, and exams.
                        </p>
                    </div>
                </div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Design direction</div>
                <h2 class="mt-2 text-xl font-semibold text-slate-900">What comes next</h2>

                <ul class="mt-5 space-y-4 text-sm text-slate-600">
                    <li class="flex gap-3">
                        <span class="mt-1 h-2.5 w-2.5 rounded-full bg-slate-900"></span>
                        <span>Update each index, create, and show view to match the new shell.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-1 h-2.5 w-2.5 rounded-full bg-slate-900"></span>
                        <span>Add search bars, stat cards, filters, better tables, and empty states.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-1 h-2.5 w-2.5 rounded-full bg-slate-900"></span>
                        <span>Add Laravel authentication and protect admin routes with middleware.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-1 h-2.5 w-2.5 rounded-full bg-slate-900"></span>
                        <span>Add role-based access later for admins, content managers, and reviewers.</span>
                    </li>
                </ul>
            </div>
        </section>
    </div>
</x-admin-layout>