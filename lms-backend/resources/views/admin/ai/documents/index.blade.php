@php
    $title = "AI Documents";

    $totalDocs = $docs->total();
    $visibleDocs = $docs->count();

    $doneCount = $docs->getCollection()->where('status', 'done')->count();
    $processingCount = $docs->getCollection()->whereIn('status', ['queued', 'processing'])->count();
    $reviewedCount = $docs->getCollection()->whereIn('review_status', ['reviewed', 'approved'])->count();
    $approvedCount = $docs->getCollection()->where('review_status', 'approved')->count();
    $multimodalCount = $docs->getCollection()->where('has_multimodal_content', true)->count();
    $tableReadyCount = $docs->getCollection()->where('has_tables_structured', true)->count();
    $equationCount = $docs->getCollection()->where('has_equations', true)->count();
    $readyCount = $docs->getCollection()->whereIn('retrieval_readiness', ['ready', 'approved'])->count();

    $badgeMap = function (?string $value, string $type = 'default') {
        return match ($type . ':' . ($value ?? '')) {
            'processing:done' => 'bg-green-50 text-green-700 border-green-200',
            'processing:processing' => 'bg-blue-50 text-blue-700 border-blue-200',
            'processing:queued' => 'bg-amber-50 text-amber-800 border-amber-200',
            'processing:failed' => 'bg-red-50 text-red-700 border-red-200',

            'review:approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'review:reviewed' => 'bg-blue-50 text-blue-700 border-blue-200',
            'review:in_review' => 'bg-amber-50 text-amber-800 border-amber-200',

            'readiness:approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'readiness:ready' => 'bg-blue-50 text-blue-700 border-blue-200',
            'readiness:partial' => 'bg-amber-50 text-amber-800 border-amber-200',
            'readiness:draft' => 'bg-gray-50 text-gray-700 border-gray-200',

            default => 'bg-gray-50 text-gray-700 border-gray-200',
        };
    };
@endphp

<x-admin-layout :title="$title" header="AI Documents">
    <div class="mx-auto max-w-[1700px] space-y-6">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">
                    Content library
                </div>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">
                    AI Documents
                </h1>
                <p class="mt-2 max-w-4xl text-sm leading-6 text-slate-600">
                    Upload syllabuses, textbooks, past papers, and supporting materials. Track extraction,
                    layout processing, tables, visuals, chunk review, and retrieval readiness before the
                    content is used in teacher-facing generation flows.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('ai.docs.create') }}"
                   class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-800">
                    + Upload document
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4 2xl:grid-cols-8">
            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Documents</div>
                <div class="mt-3 text-3xl font-semibold text-slate-900">{{ $totalDocs }}</div>
                <div class="mt-1 text-sm text-slate-500">Total in library</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Done</div>
                <div class="mt-3 text-3xl font-semibold text-emerald-700">{{ $doneCount }}</div>
                <div class="mt-1 text-sm text-slate-500">Finished ingestion</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">In progress</div>
                <div class="mt-3 text-3xl font-semibold text-amber-700">{{ $processingCount }}</div>
                <div class="mt-1 text-sm text-slate-500">Queued or processing</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Reviewed</div>
                <div class="mt-3 text-3xl font-semibold text-blue-700">{{ $reviewedCount }}</div>
                <div class="mt-1 text-sm text-slate-500">Reviewed or approved</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Approved</div>
                <div class="mt-3 text-3xl font-semibold text-emerald-700">{{ $approvedCount }}</div>
                <div class="mt-1 text-sm text-slate-500">Document-level approved</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Multimodal</div>
                <div class="mt-3 text-3xl font-semibold text-purple-700">{{ $multimodalCount }}</div>
                <div class="mt-1 text-sm text-slate-500">Visuals / tables / diagrams</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Structured tables</div>
                <div class="mt-3 text-3xl font-semibold text-cyan-700">{{ $tableReadyCount }}</div>
                <div class="mt-1 text-sm text-slate-500">Table layer detected</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Retrieval ready</div>
                <div class="mt-3 text-3xl font-semibold text-indigo-700">{{ $readyCount }}</div>
                <div class="mt-1 text-sm text-slate-500">Ready or approved</div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Visible on this page</h2>
                        <p class="mt-1 text-sm text-slate-500">Current paginated result set.</p>
                    </div>
                    <div class="text-2xl font-semibold text-slate-900">{{ $visibleDocs }}</div>
                </div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Equation-aware docs</h2>
                        <p class="mt-1 text-sm text-slate-500">Documents containing equation signals.</p>
                    </div>
                    <div class="text-2xl font-semibold text-orange-700">{{ $equationCount }}</div>
                </div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Review maturity</h2>
                        <p class="mt-1 text-sm text-slate-500">Documents past the initial extraction stage.</p>
                    </div>
                    <div class="text-2xl font-semibold text-blue-700">{{ $reviewedCount }}</div>
                </div>
            </div>
        </div>

        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-slate-200 px-6 py-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Document library</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Showing <span class="font-semibold text-slate-700">{{ $visibleDocs }}</span> of
                        <span class="font-semibold text-slate-700">{{ $totalDocs }}</span> documents
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-6 py-3 text-left font-semibold">Document</th>
                            <th class="px-6 py-3 text-left font-semibold">Type</th>
                            <th class="px-6 py-3 text-left font-semibold">Processing</th>
                            <th class="px-6 py-3 text-left font-semibold">Review</th>
                            <th class="px-6 py-3 text-left font-semibold">Readiness</th>
                            <th class="px-6 py-3 text-right font-semibold">Pages</th>
                            <th class="px-6 py-3 text-right font-semibold">Visuals</th>
                            <th class="px-6 py-3 text-right font-semibold">Tables</th>
                            <th class="px-6 py-3 text-right font-semibold">Chunks</th>
                            <th class="px-6 py-3 text-right font-semibold">Approved</th>
                            <th class="px-6 py-3 text-left font-semibold">Pipeline</th>
                            <th class="px-6 py-3 text-left font-semibold">Created</th>
                            <th class="px-6 py-3 text-left font-semibold">Action</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-200">
                        @forelse($docs as $doc)
                            @php
                                $status = $doc->status ?? 'pending';
                                $reviewStatus = $doc->review_status ?? 'unreviewed';
                                $readiness = $doc->retrieval_readiness ?? 'draft';

                                $statusBadge = $badgeMap($status, 'processing');
                                $reviewBadge = $badgeMap($reviewStatus, 'review');
                                $readinessBadge = $badgeMap($readiness, 'readiness');

                                $m = $doc->metadata ?? [];
                            @endphp

                            <tr class="hover:bg-slate-50">
                                <td class="px-6 py-4 align-top">
                                    <div class="min-w-[280px]">
                                        <div class="font-semibold text-slate-900">
                                            <a href="{{ route('ai.docs.show', $doc->id) }}" class="hover:underline">
                                                #{{ $doc->id }} — {{ $doc->title }}
                                            </a>
                                        </div>

                                        <div class="mt-1 text-xs text-slate-500">
                                            {{ $doc->original_file_name ?? '—' }}
                                        </div>

                                        <div class="mt-2 flex flex-wrap gap-1.5">
                                            @if($doc->has_multimodal_content)
                                                <span class="inline-flex items-center rounded-lg border border-purple-200 bg-purple-50 px-2 py-0.5 text-[11px] font-semibold text-purple-700">
                                                    multimodal
                                                </span>
                                            @endif

                                            @if($doc->has_tables_structured)
                                                <span class="inline-flex items-center rounded-lg border border-cyan-200 bg-cyan-50 px-2 py-0.5 text-[11px] font-semibold text-cyan-700">
                                                    tables
                                                </span>
                                            @endif

                                            @if($doc->has_equations)
                                                <span class="inline-flex items-center rounded-lg border border-orange-200 bg-orange-50 px-2 py-0.5 text-[11px] font-semibold text-orange-700">
                                                    equations
                                                </span>
                                            @endif

                                            @if(($m['country_code'] ?? null))
                                                <span class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                                                    {{ $m['country_code'] }}
                                                </span>
                                            @endif

                                            @if(($m['grade_level'] ?? null))
                                                <span class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                                                    grade {{ $m['grade_level'] }}
                                                </span>
                                            @endif

                                            @if(($m['subject'] ?? null))
                                                <span class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                                                    {{ $m['subject'] }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td class="px-6 py-4 align-top">
                                    <span class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700">
                                        {{ $doc->doc_type }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 align-top">
                                    <div class="space-y-1">
                                        <span class="inline-flex items-center rounded-xl border px-2.5 py-1 text-xs font-semibold {{ $statusBadge }}">
                                            {{ $status }}
                                        </span>

                                        @if($doc->status_message)
                                            <div class="max-w-[220px] text-xs leading-5 text-slate-500">
                                                {{ \Illuminate\Support\Str::limit($doc->status_message, 90) }}
                                            </div>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-6 py-4 align-top">
                                    <span class="inline-flex items-center rounded-xl border px-2.5 py-1 text-xs font-semibold {{ $reviewBadge }}">
                                        {{ $reviewStatus }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 align-top">
                                    <span class="inline-flex items-center rounded-xl border px-2.5 py-1 text-xs font-semibold {{ $readinessBadge }}">
                                        {{ $readiness }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-right align-top font-semibold text-slate-900">
                                    {{ $doc->page_count ?? $doc->pages_count ?? 0 }}
                                </td>

                                <td class="px-6 py-4 text-right align-top font-semibold text-slate-900">
                                    {{ $doc->visuals_count ?? 0 }}
                                </td>

                                <td class="px-6 py-4 text-right align-top font-semibold text-slate-900">
                                    {{ $doc->tables_count ?? 0 }}
                                </td>

                                <td class="px-6 py-4 text-right align-top font-semibold text-slate-900">
                                    {{ $doc->chunks_count ?? 0 }}
                                </td>

                                <td class="px-6 py-4 text-right align-top font-semibold text-emerald-700">
                                    {{ $doc->approved_chunks_count ?? 0 }}
                                </td>

                                <td class="px-6 py-4 align-top">
                                    <div class="flex max-w-[240px] flex-wrap gap-1.5">
                                        @if($doc->layout_version)
                                            <span class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                                                layout
                                            </span>
                                        @endif
                                        @if($doc->table_extraction_version)
                                            <span class="rounded-lg border border-cyan-200 bg-cyan-50 px-2 py-0.5 text-[11px] font-semibold text-cyan-700">
                                                table
                                            </span>
                                        @endif
                                        @if($doc->vision_version)
                                            <span class="rounded-lg border border-purple-200 bg-purple-50 px-2 py-0.5 text-[11px] font-semibold text-purple-700">
                                                vision
                                            </span>
                                        @endif
                                        @if($doc->chunking_version)
                                            <span class="rounded-lg border border-blue-200 bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-blue-700">
                                                chunking
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-6 py-4 align-top text-slate-700">
                                    <div>{{ optional($doc->created_at)->format('Y-m-d') }}</div>
                                    <div class="text-xs text-slate-500">{{ optional($doc->created_at)->format('H:i') }}</div>
                                </td>

                                <td class="px-6 py-4 align-top">
                                    <a href="{{ route('ai.docs.show', $doc->id) }}"
                                       class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                                        Review
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" class="px-6 py-12 text-center">
                                    <div class="mx-auto max-w-md">
                                        <div class="text-lg font-semibold text-slate-900">No documents yet</div>
                                        <p class="mt-2 text-sm leading-6 text-slate-500">
                                            Upload your first syllabus, textbook, or past paper to begin building the AI content library.
                                        </p>

                                        <div class="mt-5">
                                            <a href="{{ route('ai.docs.create') }}"
                                               class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-800">
                                                Upload first document
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 px-6 py-4">
                {{ $docs->links() }}
            </div>
        </div>
    </div>
</x-admin-layout>