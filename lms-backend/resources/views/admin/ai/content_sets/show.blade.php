@php
    $title = "Content Set #{$set->id}";
    $meta = $set->metadata ?? [];

    $status = $set->status ?? 'active';
    $statusBadge = match ($status) {
        'active' => 'bg-green-50 text-green-700 border-green-200',
        'archived' => 'bg-gray-50 text-gray-700 border-gray-200',
        default => 'bg-gray-50 text-gray-700 border-gray-200',
    };
@endphp

<x-admin-layout :title="$title" header="Content Set">
    <div class="mx-auto max-w-[1650px] space-y-6">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="truncate text-3xl font-semibold tracking-tight text-slate-900">
                        #{{ $set->id }} — {{ $set->title }}
                    </h1>

                    <span class="inline-flex items-center rounded-xl border px-2.5 py-1 text-xs font-semibold {{ $statusBadge }}">
                        {{ $status }}
                    </span>
                </div>

                <div class="mt-3 flex flex-wrap gap-2">
                    @if($meta['grade_level'] ?? null)
                        <span class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                            grade {{ $meta['grade_level'] }}
                        </span>
                    @endif

                    @if($meta['subject'] ?? null)
                        <span class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                            {{ $meta['subject'] }}
                        </span>
                    @endif

                    @if($meta['country_code'] ?? null)
                        <span class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                            {{ $meta['country_code'] }}
                        </span>
                    @endif
                </div>

                <p class="mt-3 text-sm text-slate-600">
                    This set defines a grouped retrieval scope for generation workflows like lesson plans, assignments,
                    exams, lecture notes, and curriculum-grounded teaching support.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('ai.sets.index') }}"
                   class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    ← Back
                </a>

                <form method="POST" action="{{ route('ai.sets.enqueue_all', $set->id) }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center rounded-2xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-slate-800">
                        Enqueue all docs
                    </button>
                </form>
            </div>
        </div>

        @if(session('status'))
            <div class="rounded-2xl border border-slate-200 bg-white px-5 py-4 text-sm text-slate-700 shadow-sm whitespace-pre-wrap">
                {{ session('status') }}
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-8">
            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Documents</div>
                <div class="mt-3 text-3xl font-semibold text-slate-900">{{ $setStats['total_documents'] ?? 0 }}</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Done</div>
                <div class="mt-3 text-3xl font-semibold text-emerald-700">{{ $setStats['done_documents'] ?? 0 }}</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Processing</div>
                <div class="mt-3 text-3xl font-semibold text-amber-700">{{ $setStats['processing_documents'] ?? 0 }}</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Reviewed</div>
                <div class="mt-3 text-3xl font-semibold text-blue-700">{{ $setStats['reviewed_documents'] ?? 0 }}</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Approved</div>
                <div class="mt-3 text-3xl font-semibold text-emerald-700">{{ $setStats['approved_documents'] ?? 0 }}</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Retrieval ready</div>
                <div class="mt-3 text-3xl font-semibold text-indigo-700">{{ $setStats['ready_documents'] ?? 0 }}</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Multimodal</div>
                <div class="mt-3 text-3xl font-semibold text-purple-700">{{ $setStats['multimodal_documents'] ?? 0 }}</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Structured tables</div>
                <div class="mt-3 text-3xl font-semibold text-cyan-700">{{ $setStats['table_ready_documents'] ?? 0 }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="lg:col-span-1 space-y-6">
                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm p-6">
                    <div class="font-semibold text-slate-900">Attach existing document</div>
                    <p class="mt-1 text-sm text-slate-500">
                        Add a reviewed or in-progress document into this retrieval scope.
                    </p>

                    <form method="POST" action="{{ route('ai.sets.attach', $set->id) }}" class="mt-5 space-y-4">
                        @csrf

                        <div>
                            <label class="text-sm font-semibold text-slate-800">Document</label>
                            <select name="source_document_id" class="mt-2 w-full rounded-2xl border-slate-300 bg-slate-50 text-sm">
                                <option value="">-- Choose --</option>
                                @foreach($documents as $d)
                                    @php $already = in_array((int)$d->id, $attached, true); @endphp
                                    <option value="{{ $d->id }}" @if($already) disabled @endif>
                                        #{{ $d->id }} — {{ $d->title }}
                                        ({{ $d->doc_type }}, {{ $d->status }}, {{ $d->retrieval_readiness ?? 'draft' }})
                                        @if($already) — already attached @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="text-sm font-semibold text-slate-800">Role (optional)</label>
                            <input name="role"
                                   class="mt-2 w-full rounded-2xl border-slate-300 bg-slate-50 text-sm"
                                   placeholder="syllabus / textbook / past_paper">
                        </div>

                        <div>
                            <label class="text-sm font-semibold text-slate-800">Sort order (optional)</label>
                            <input name="sort_order"
                                   type="number"
                                   min="0"
                                   max="100000"
                                   class="mt-2 w-full rounded-2xl border-slate-300 bg-slate-50 text-sm"
                                   placeholder="10">
                        </div>

                        <button type="submit"
                                class="w-full inline-flex justify-center items-center rounded-2xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white hover:bg-slate-800">
                            Attach document
                        </button>
                    </form>

                    <div class="mt-4 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-xs leading-5 text-slate-500">
                        Tip: use “role” so later the orchestration layer can apply rules like
                        “lesson plan uses syllabus + textbook” while “exam generation uses textbook + past papers”.
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <h2 class="text-lg font-semibold text-slate-900">Set metadata</h2>
                    </div>

                    <div class="space-y-4 p-6 text-sm">
                        <div class="flex items-start justify-between gap-4">
                            <div class="text-slate-500">Set ID</div>
                            <div class="font-medium text-slate-900">{{ $set->id }}</div>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <div class="text-slate-500">Status</div>
                            <div class="font-medium text-slate-900">{{ $status }}</div>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <div class="text-slate-500">Grade</div>
                            <div class="font-medium text-slate-900">{{ $meta['grade_level'] ?? '—' }}</div>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <div class="text-slate-500">Subject</div>
                            <div class="font-medium text-slate-900">{{ $meta['subject'] ?? '—' }}</div>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <div class="text-slate-500">Country</div>
                            <div class="font-medium text-slate-900">{{ $meta['country_code'] ?? '—' }}</div>
                        </div>

                        <details>
                            <summary class="cursor-pointer text-xs font-semibold text-slate-700">Raw metadata JSON</summary>
                            <pre class="mt-3 overflow-auto rounded-2xl border border-slate-200 bg-slate-50 p-4 text-xs">{{ json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                        </details>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-2">
                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="px-6 py-5 border-b border-slate-200">
                        <div class="font-semibold text-slate-900">Documents in this set ({{ $set->items->count() }})</div>
                        <div class="text-sm text-slate-500 mt-1">
                            These are the documents the orchestrator will search together.
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-slate-50 text-slate-600">
                                <tr>
                                    <th class="text-left font-semibold px-6 py-3">Document</th>
                                    <th class="text-left font-semibold px-6 py-3">Role</th>
                                    <th class="text-left font-semibold px-6 py-3">Processing</th>
                                    <th class="text-left font-semibold px-6 py-3">Review</th>
                                    <th class="text-left font-semibold px-6 py-3">Readiness</th>
                                    <th class="text-right font-semibold px-6 py-3">Chunks</th>
                                    <th class="text-right font-semibold px-6 py-3">Approved</th>
                                    <th class="text-right font-semibold px-6 py-3">Actions</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-200">
                                @forelse($set->items as $item)
                                    @php
                                        $d = $item->document;

                                        if ($d) {
                                            $processingBadge = match ($d->status) {
                                                'done' => 'bg-green-50 text-green-700 border-green-200',
                                                'processing' => 'bg-blue-50 text-blue-700 border-blue-200',
                                                'queued' => 'bg-amber-50 text-amber-800 border-amber-200',
                                                'failed' => 'bg-red-50 text-red-700 border-red-200',
                                                default => 'bg-gray-50 text-gray-700 border-gray-200',
                                            };

                                            $reviewBadge = match ($d->review_status) {
                                                'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                                'reviewed' => 'bg-blue-50 text-blue-700 border-blue-200',
                                                'in_review' => 'bg-amber-50 text-amber-800 border-amber-200',
                                                default => 'bg-gray-50 text-gray-700 border-gray-200',
                                            };

                                            $readinessBadge = match ($d->retrieval_readiness) {
                                                'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                                'ready' => 'bg-blue-50 text-blue-700 border-blue-200',
                                                'partial' => 'bg-amber-50 text-amber-800 border-amber-200',
                                                default => 'bg-gray-50 text-gray-700 border-gray-200',
                                            };
                                        }
                                    @endphp

                                    <tr class="hover:bg-slate-50">
                                        <td class="px-6 py-4 align-top">
                                            @if($d)
                                                <div class="font-semibold text-slate-900">
                                                    <a class="hover:underline" href="{{ route('ai.docs.show', $d->id) }}">
                                                        #{{ $d->id }} — {{ $d->title }}
                                                    </a>
                                                </div>
                                                <div class="text-xs text-slate-500 mt-1">
                                                    {{ $d->doc_type }}
                                                </div>

                                                <div class="mt-2 flex flex-wrap gap-1.5">
                                                    @if($d->has_multimodal_content)
                                                        <span class="inline-flex items-center rounded-lg border border-purple-200 bg-purple-50 px-2 py-0.5 text-[11px] font-semibold text-purple-700">
                                                            multimodal
                                                        </span>
                                                    @endif

                                                    @if($d->has_tables_structured)
                                                        <span class="inline-flex items-center rounded-lg border border-cyan-200 bg-cyan-50 px-2 py-0.5 text-[11px] font-semibold text-cyan-700">
                                                            tables
                                                        </span>
                                                    @endif

                                                    @if($d->has_equations)
                                                        <span class="inline-flex items-center rounded-lg border border-orange-200 bg-orange-50 px-2 py-0.5 text-[11px] font-semibold text-orange-700">
                                                            equations
                                                        </span>
                                                    @endif
                                                </div>
                                            @else
                                                <div class="text-sm text-slate-600">Missing document</div>
                                            @endif
                                        </td>

                                        <td class="px-6 py-4 align-top text-slate-700">
                                            {{ $item->role ?? '—' }}
                                        </td>

                                        <td class="px-6 py-4 align-top">
                                            @if($d)
                                                <span class="inline-flex items-center rounded-xl border px-2.5 py-1 text-xs font-semibold {{ $processingBadge }}">
                                                    {{ $d->status ?? '—' }}
                                                </span>
                                            @else
                                                —
                                            @endif
                                        </td>

                                        <td class="px-6 py-4 align-top">
                                            @if($d)
                                                <span class="inline-flex items-center rounded-xl border px-2.5 py-1 text-xs font-semibold {{ $reviewBadge }}">
                                                    {{ $d->review_status ?? '—' }}
                                                </span>
                                            @else
                                                —
                                            @endif
                                        </td>

                                        <td class="px-6 py-4 align-top">
                                            @if($d)
                                                <span class="inline-flex items-center rounded-xl border px-2.5 py-1 text-xs font-semibold {{ $readinessBadge }}">
                                                    {{ $d->retrieval_readiness ?? '—' }}
                                                </span>
                                            @else
                                                —
                                            @endif
                                        </td>

                                        <td class="px-6 py-4 text-right align-top font-semibold text-slate-900">
                                            {{ $d?->chunks_count ?? 0 }}
                                        </td>

                                        <td class="px-6 py-4 text-right align-top font-semibold text-emerald-700">
                                            {{ $d?->approved_chunks_count ?? 0 }}
                                        </td>

                                        <td class="px-6 py-4 text-right align-top">
                                            <div class="flex justify-end gap-3">
                                                @if($d)
                                                    <a href="{{ route('ai.docs.show', $d->id) }}"
                                                       class="text-xs font-semibold text-slate-700 hover:underline">
                                                        Open
                                                    </a>
                                                @endif

                                                <form method="POST" action="{{ route('ai.sets.detach', ['set' => $set->id, 'item' => $item->id]) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs font-semibold text-red-700 hover:underline">
                                                        Detach
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="px-6 py-8 text-sm text-slate-600">
                                            No documents attached yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>