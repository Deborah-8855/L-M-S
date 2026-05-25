@php
    $title = "Elements — Document #{$doc->id}";
@endphp

<x-admin-layout :title="$title" header="Document Elements">
    <div class="mx-auto max-w-[1700px] space-y-6">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
            <div class="min-w-0">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">
                    Structured extraction
                </div>
                <h1 class="mt-2 truncate text-3xl font-semibold tracking-tight text-slate-900">
                    Elements — #{{ $doc->id }} {{ $doc->title }}
                </h1>
                <p class="mt-2 max-w-4xl text-sm leading-6 text-slate-600">
                    Review the structured extraction layer behind chunking. This is the debugging and correction
                    surface for headings, paragraphs, questions, captions, figures, tables, and hierarchy paths.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('ai.docs.show', $doc->id) }}"
                   class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    ← Back to document
                </a>

                <a href="{{ route('ai.docs.elements.index', $doc->id) }}"
                   class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    Refresh
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-7">
            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Total</div>
                <div class="mt-3 text-3xl font-semibold text-slate-900">{{ $elementStats['total'] ?? 0 }}</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Approved</div>
                <div class="mt-3 text-3xl font-semibold text-emerald-700">{{ $elementStats['approved'] ?? 0 }}</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Reviewed</div>
                <div class="mt-3 text-3xl font-semibold text-blue-700">{{ $elementStats['reviewed'] ?? 0 }}</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Inactive</div>
                <div class="mt-3 text-3xl font-semibold text-rose-700">{{ $elementStats['inactive'] ?? 0 }}</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Headings</div>
                <div class="mt-3 text-3xl font-semibold text-slate-900">{{ $elementStats['headings'] ?? 0 }}</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Tables</div>
                <div class="mt-3 text-3xl font-semibold text-cyan-700">{{ $elementStats['tables'] ?? 0 }}</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Figures</div>
                <div class="mt-3 text-3xl font-semibold text-purple-700">{{ $elementStats['figures'] ?? 0 }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
            <div class="xl:col-span-9">
                @include('admin.ai.elements.partials.element-list', [
                    'doc' => $doc,
                    'elements' => $elements,
                ])
            </div>

            <div class="xl:col-span-3 space-y-6">
                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <h2 class="text-lg font-semibold text-slate-900">What this screen is for</h2>
                    </div>

                    <div class="space-y-4 p-6 text-sm text-slate-700">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                            Fix wrong element types like paragraph vs heading, caption vs table, or question vs note.
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                            Correct the hierarchy path when structure is not captured well.
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                            Mark instructional vs assessment content before chunking and retrieval are trusted.
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                            Help diagnose why downstream chunks are weak or incorrectly grouped.
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <h2 class="text-lg font-semibold text-slate-900">Document context</h2>
                    </div>

                    <div class="space-y-4 p-6 text-sm">
                        <div class="flex items-start justify-between gap-4">
                            <div class="text-slate-500">Document ID</div>
                            <div class="font-medium text-slate-900">{{ $doc->id }}</div>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <div class="text-slate-500">Type</div>
                            <div class="font-medium text-slate-900">{{ $doc->doc_type }}</div>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <div class="text-slate-500">Review status</div>
                            <div class="font-medium text-slate-900">{{ $doc->review_status ?? '—' }}</div>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <div class="text-slate-500">Readiness</div>
                            <div class="font-medium text-slate-900">{{ $doc->retrieval_readiness ?? '—' }}</div>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <div class="text-slate-500">Elements</div>
                            <div class="font-medium text-slate-900">{{ $elementStats['total'] ?? 0 }}</div>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-amber-200 bg-amber-50 shadow-sm">
                    <div class="p-6">
                        <h3 class="text-base font-semibold text-amber-900">Important note</h3>
                        <p class="mt-2 text-sm leading-6 text-amber-800">
                            This is an upstream structural layer. Changes here should be used carefully because they
                            can affect chunk quality and re-embedding behavior later.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="rounded-3xl border border-slate-200 bg-white px-6 py-4 shadow-sm">
            {{ $elements->links() }}
        </div>
    </div>
</x-admin-layout>