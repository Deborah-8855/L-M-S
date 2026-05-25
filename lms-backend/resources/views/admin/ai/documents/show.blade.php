@php
    $title = "AI Document Review — {$doc->title}";

    $formatLabel = strtoupper($doc->file_format ?: pathinfo((string) $doc->original_file_name, PATHINFO_EXTENSION) ?: 'FILE');

    $statusBadgeMap = [
        'pending' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'queued' => 'bg-amber-100 text-amber-800 ring-amber-200',
        'processing' => 'bg-blue-100 text-blue-800 ring-blue-200',
        'done' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
        'failed' => 'bg-rose-100 text-rose-800 ring-rose-200',
    ];

    $reviewBadgeMap = [
        'unreviewed' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'in_review' => 'bg-amber-100 text-amber-800 ring-amber-200',
        'reviewed' => 'bg-blue-100 text-blue-800 ring-blue-200',
        'approved' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
    ];

    $readinessBadgeMap = [
        'draft' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'partial' => 'bg-amber-100 text-amber-800 ring-amber-200',
        'ready' => 'bg-blue-100 text-blue-800 ring-blue-200',
        'approved' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
        'stale' => 'bg-rose-100 text-rose-800 ring-rose-200',
    ];

    $statusBadge = $statusBadgeMap[$doc->status] ?? 'bg-slate-100 text-slate-700 ring-slate-200';
    $reviewBadge = $reviewBadgeMap[$doc->review_status] ?? 'bg-slate-100 text-slate-700 ring-slate-200';
    $readinessBadge = $readinessBadgeMap[$doc->retrieval_readiness] ?? 'bg-slate-100 text-slate-700 ring-slate-200';

    $manualVisualCount = $reviewStats['manual_visual_count'] ?? 0;
    $manualTableCount = $reviewStats['manual_table_count'] ?? 0;
    $needsReembeddingCount = $reviewStats['chunks_needing_reembedding'] ?? 0;
@endphp

<x-admin-layout :title="$title" header="AI Document Review">
    <div class="mx-auto max-w-[1700px] space-y-6">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">
                    Document review workspace
                </div>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">
                    {{ $doc->title }}
                </h1>
                <p class="mt-2 max-w-4xl text-sm leading-6 text-slate-600">
                    Review chunks, visuals, tables, and extracted structure. You can now add manual visuals and tables,
                    replace a visual image, and prepare this document for retrieval and generation workflows.
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                    <span class="inline-flex items-center rounded-full px-3 py-1 font-semibold ring-1 ring-inset {{ $statusBadge }}">
                        Processing: {{ ucfirst($doc->status) }}
                    </span>

                    <span class="inline-flex items-center rounded-full px-3 py-1 font-semibold ring-1 ring-inset {{ $reviewBadge }}">
                        Review: {{ str_replace('_', ' ', ucfirst($doc->review_status)) }}
                    </span>

                    <span class="inline-flex items-center rounded-full px-3 py-1 font-semibold ring-1 ring-inset {{ $readinessBadge }}">
                        Retrieval: {{ str_replace('_', ' ', ucfirst($doc->retrieval_readiness)) }}
                    </span>

                    <span class="inline-flex items-center rounded-full bg-white px-3 py-1 font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">
                        Format: {{ $formatLabel }}
                    </span>

                    @if($doc->mime_type)
                        <span class="inline-flex items-center rounded-full bg-white px-3 py-1 font-medium text-slate-600 ring-1 ring-inset ring-slate-200">
                            {{ $doc->mime_type }}
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('ai.docs.index') }}"
                   class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    ← Back to documents
                </a>

                <form method="POST" action="{{ route('ai.docs.enqueue', ['doc' => $doc->id]) }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                        Send to ingestion queue
                    </button>
                </form>

                <button type="button"
                        onclick="togglePanel('manualVisualPanel')"
                        class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-800">
                    + Add manual visual
                </button>

                <button type="button"
                        onclick="togglePanel('manualTablePanel')"
                        class="inline-flex items-center rounded-2xl bg-slate-800 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-700">
                    + Add manual table
                </button>
            </div>
        </div>

        @if(session('status'))
            <div class="rounded-2xl border border-slate-200 bg-white px-5 py-4 text-sm text-slate-700 shadow-sm whitespace-pre-wrap">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800 shadow-sm">
                <div class="font-semibold">Please fix the following:</div>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">
            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Pages</div>
                <div class="mt-3 text-3xl font-semibold text-slate-900">{{ $reviewStats['page_count'] ?? 0 }}</div>
                <p class="mt-2 text-sm text-slate-600">Pages extracted or rendered for review.</p>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Chunks needing re-embedding</div>
                <div class="mt-3 text-3xl font-semibold text-slate-900">{{ $needsReembeddingCount }}</div>
                <p class="mt-2 text-sm text-slate-600">Chunks changed during review and waiting for re-embedding.</p>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Manual visuals</div>
                <div class="mt-3 text-3xl font-semibold text-slate-900">{{ $manualVisualCount }}</div>
                <p class="mt-2 text-sm text-slate-600">Reviewer-created visuals added after ingestion.</p>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Manual tables</div>
                <div class="mt-3 text-3xl font-semibold text-slate-900">{{ $manualTableCount }}</div>
                <p class="mt-2 text-sm text-slate-600">Reviewer-created structured tables added after ingestion.</p>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Approved chunks</div>
                <div class="mt-3 text-3xl font-semibold text-slate-900">{{ $reviewStats['approved_chunks'] ?? 0 }}</div>
                <p class="mt-2 text-sm text-slate-600">Chunks currently approved for retrieval use.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
            <div class="xl:col-span-8 space-y-6">
                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                            <div>
                                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">
                                    Preview
                                </div>
                                <h2 class="mt-2 text-xl font-semibold text-slate-900">
                                    Source file and review preview
                                </h2>
                                <p class="mt-1 text-sm text-slate-600">
                                    Open the original source file or the generated preview file when available.
                                </p>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                @if($fileUrl)
                                    <a href="{{ $fileUrl }}" target="_blank"
                                       class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                        Open original file
                                    </a>
                                @endif

                                @if($previewFileUrl)
                                    <a href="{{ $previewFileUrl }}" target="_blank"
                                       class="inline-flex items-center rounded-2xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                                        Open rendered preview
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="p-6">
                        @if($previewFileUrl || $fileUrl)
                            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                                    <div class="text-sm font-semibold text-slate-900">Original file</div>
                                    <div class="mt-2 text-sm text-slate-600">
                                        {{ $doc->original_file_name ?: 'No original filename available.' }}
                                    </div>
                                    <div class="mt-4 space-y-2 text-sm text-slate-600">
                                        <div><span class="font-semibold text-slate-800">Storage path:</span> {{ $doc->storage_path ?: '—' }}</div>
                                        <div><span class="font-semibold text-slate-800">Disk:</span> {{ $doc->storage_disk ?: '—' }}</div>
                                        <div><span class="font-semibold text-slate-800">Bucket:</span> {{ $doc->bucket ?: '—' }}</div>
                                    </div>
                                </div>

                                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                                    <div class="text-sm font-semibold text-slate-900">Rendered preview</div>
                                    <div class="mt-2 text-sm text-slate-600">
                                        @if($previewFileUrl)
                                            Available for review rendering.
                                        @else
                                            No rendered preview file is available yet.
                                        @endif
                                    </div>
                                    <div class="mt-4 space-y-2 text-sm text-slate-600">
                                        <div><span class="font-semibold text-slate-800">Conversion status:</span> {{ $processingStats['conversion_status'] ?? '—' }}</div>
                                        <div><span class="font-semibold text-slate-800">Converted at:</span> {{ $processingStats['converted_at'] ?? '—' }}</div>
                                        <div><span class="font-semibold text-slate-800">Preview path:</span> {{ $doc->derived_preview_storage_path ?: '—' }}</div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center text-sm text-slate-600">
                                No file preview is available yet.
                            </div>
                        @endif
                    </div>
                </div>

                <div id="manualVisualPanel" class="hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Manual review</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Add manual visual</h2>
                        <p class="mt-1 text-sm text-slate-600">
                            Add a missing image, diagram, chart, or other visual that was not properly captured during ingestion.
                        </p>
                    </div>

                    <form method="POST"
                          action="{{ route('ai.docs.visuals.manual', ['doc' => $doc->id]) }}"
                          enctype="multipart/form-data"
                          class="p-6 space-y-6">
                        @csrf

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Visual image</label>
                                <input type="file"
                                       name="image"
                                       accept="image/*"
                                       required
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Visual type</label>
                                <select name="visual_type"
                                        class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                                    <option value="figure">Figure</option>
                                    <option value="diagram">Diagram</option>
                                    <option value="chart">Chart</option>
                                    <option value="photo">Photo</option>
                                    <option value="map">Map</option>
                                    <option value="table_image">Table Image</option>
                                    <option value="equation_image">Equation Image</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Pedagogical role</label>
                                <select name="pedagogical_role"
                                        class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                                    <option value="">Select role</option>
                                    <option value="core_explanation">Core explanation</option>
                                    <option value="supporting_example">Supporting example</option>
                                    <option value="activity_prompt">Activity prompt</option>
                                    <option value="assessment_figure">Assessment figure</option>
                                    <option value="decoration">Decoration</option>
                                    <option value="reference">Reference</option>
                                </select>
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Importance</label>
                                <select name="importance_level"
                                        class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                                    <option value="medium">Medium</option>
                                    <option value="low">Low</option>
                                    <option value="high">High</option>
                                    <option value="critical">Critical</option>
                                </select>
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Title</label>
                                <input type="text"
                                       name="title"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                       placeholder="Optional visual title">
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Page start</label>
                                <input type="number"
                                       name="page_start"
                                       min="1"
                                       required
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                       value="{{ old('page_start', 1) }}">
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Page end</label>
                                <input type="number"
                                       name="page_end"
                                       min="1"
                                       required
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                       value="{{ old('page_end', 1) }}">
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Caption</label>
                                <textarea name="caption_text"
                                          rows="3"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                          placeholder="Optional caption or nearby explanation"></textarea>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Alt text / description</label>
                                <textarea name="alt_text"
                                          rows="3"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                          placeholder="Describe the visual in plain language"></textarea>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">OCR text</label>
                                <textarea name="ocr_text"
                                          rows="3"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                          placeholder="Text visible inside the image, if any"></textarea>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Reviewed summary</label>
                                <textarea name="reviewed_summary"
                                          rows="3"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                          placeholder="Short review summary for retrieval"></textarea>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Custom embedding text</label>
                                <textarea name="embedding_text"
                                          rows="4"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                          placeholder="Optional override for embedding text"></textarea>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Link to chunks</label>
                                <select name="chunk_ids[]"
                                        multiple
                                        size="8"
                                        class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                                    @foreach($chunks->getCollection() as $chunk)
                                        <option value="{{ $chunk->id }}">
                                            #{{ $chunk->id }} · p{{ $chunk->page_start }}–{{ $chunk->page_end }} · {{ \Illuminate\Support\Str::limit($chunk->heading ?: $chunk->text, 100) }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="mt-2 text-xs text-slate-500">
                                    Hold Ctrl/Cmd to select multiple chunks.
                                </p>
                            </div>

                            <div class="lg:col-span-3">
                                <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                                    <label class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                        <input type="checkbox" name="contains_labels" value="1" class="rounded border-slate-300">
                                        Contains labels
                                    </label>

                                    <label class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                        <input type="checkbox" name="contains_text_in_image" value="1" class="rounded border-slate-300">
                                        Contains text in image
                                    </label>

                                    <label class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                        <input type="checkbox" name="is_decorative" value="1" class="rounded border-slate-300">
                                        Decorative only
                                    </label>
                                </div>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Review notes</label>
                                <textarea name="review_notes"
                                          rows="3"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                          placeholder="Optional reviewer notes"></textarea>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-3">
                            <button type="button"
                                    onclick="togglePanel('manualVisualPanel')"
                                    class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                Cancel
                            </button>

                            <button type="submit"
                                    class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-800">
                                Save manual visual
                            </button>
                        </div>
                    </form>
                </div>

                <div id="manualTablePanel" class="hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Manual review</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Add manual table</h2>
                        <p class="mt-1 text-sm text-slate-600">
                            Add a structured table that the system missed or did not parse correctly.
                        </p>
                    </div>

                    <form method="POST"
                          action="{{ route('ai.docs.tables.manual', ['doc' => $doc->id]) }}"
                          class="p-6 space-y-6">
                        @csrf

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                            <div>
                                <label class="text-sm font-semibold text-slate-800">Table type</label>
                                <select name="table_type"
                                        class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                                    <option value="data_table">Data table</option>
                                    <option value="comparison_table">Comparison table</option>
                                    <option value="schedule">Schedule</option>
                                    <option value="grading_scheme">Grading scheme</option>
                                    <option value="formula_table">Formula table</option>
                                    <option value="marking_scheme">Marking scheme</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Pedagogical role</label>
                                <select name="pedagogical_role"
                                        class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                                    <option value="">Select role</option>
                                    <option value="concept_explanation">Concept explanation</option>
                                    <option value="worked_example">Worked example</option>
                                    <option value="activity">Activity</option>
                                    <option value="assessment">Assessment</option>
                                    <option value="summary">Summary</option>
                                    <option value="reference">Reference</option>
                                    <option value="teacher_note">Teacher note</option>
                                </select>
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Importance</label>
                                <select name="importance_level"
                                        class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                                    <option value="medium">Medium</option>
                                    <option value="low">Low</option>
                                    <option value="high">High</option>
                                    <option value="critical">Critical</option>
                                </select>
                            </div>

                            <div class="lg:col-span-2">
                                <label class="text-sm font-semibold text-slate-800">Title</label>
                                <input type="text"
                                       name="title"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                       placeholder="Optional table title">
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Structure confidence</label>
                                <input type="number"
                                       step="0.01"
                                       min="0"
                                       max="100"
                                       name="structure_confidence"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                       placeholder="e.g. 95">
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Page start</label>
                                <input type="number"
                                       name="page_start"
                                       min="1"
                                       required
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                       value="{{ old('table_page_start', 1) }}">
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Page end</label>
                                <input type="number"
                                       name="page_end"
                                       min="1"
                                       required
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                       value="{{ old('table_page_end', 1) }}">
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Caption</label>
                                <textarea name="caption_text"
                                          rows="3"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                          placeholder="Optional table caption"></textarea>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Reviewed summary</label>
                                <textarea name="reviewed_summary"
                                          rows="3"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                          placeholder="Optional summary for retrieval"></textarea>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Link to chunks</label>
                                <select name="chunk_ids[]"
                                        multiple
                                        size="8"
                                        class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                                    @foreach($chunks->getCollection() as $chunk)
                                        <option value="{{ $chunk->id }}">
                                            #{{ $chunk->id }} · p{{ $chunk->page_start }}–{{ $chunk->page_end }} · {{ \Illuminate\Support\Str::limit($chunk->heading ?: $chunk->text, 100) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                            <div class="flex items-center justify-between gap-4">
                                <div>
                                    <div class="text-sm font-semibold text-slate-900">Table cells</div>
                                    <div class="mt-1 text-xs text-slate-500">
                                        Add rows and columns. Mark header cells where needed.
                                    </div>
                                </div>

                                <button type="button"
                                        onclick="addTableCellRow()"
                                        class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                    + Add cell row
                                </button>
                            </div>

                            <div class="mt-4 overflow-x-auto">
                                <table class="min-w-full text-sm" id="manual-table-cells-table">
                                    <thead>
                                        <tr class="text-left text-slate-500">
                                            <th class="px-3 py-2 font-semibold">Row</th>
                                            <th class="px-3 py-2 font-semibold">Col</th>
                                            <th class="px-3 py-2 font-semibold">Text</th>
                                            <th class="px-3 py-2 font-semibold">Normalized</th>
                                            <th class="px-3 py-2 font-semibold">Header?</th>
                                            <th class="px-3 py-2 font-semibold">Row span</th>
                                            <th class="px-3 py-2 font-semibold">Col span</th>
                                            <th class="px-3 py-2 font-semibold"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="manual-table-cells-body"></tbody>
                                </table>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-3">
                            <button type="button"
                                    onclick="togglePanel('manualTablePanel')"
                                    class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                Cancel
                            </button>

                            <button type="submit"
                                    class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-800">
                                Save manual table
                            </button>
                        </div>
                    </form>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Chunks</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">
                            Chunk review
                        </h2>
                        <p class="mt-1 text-sm text-slate-600">
                            Review extracted chunks, linked visuals/tables, and readiness for embeddings.
                        </p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-slate-50 text-slate-600">
                                <tr>
                                    <th class="px-6 py-3 text-left font-semibold">Chunk</th>
                                    <th class="px-6 py-3 text-left font-semibold">Type</th>
                                    <th class="px-6 py-3 text-left font-semibold">Pages</th>
                                    <th class="px-6 py-3 text-left font-semibold">Status</th>
                                    <th class="px-6 py-3 text-left font-semibold">Links</th>
                                    <th class="px-6 py-3 text-left font-semibold">Embedding</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @forelse($chunks as $chunk)
                                    @php
                                        $chunkMeta = $chunk->metadata ?? [];
                                        $linkedVisualIds = $chunkMeta['linked_visual_ids'] ?? [];
                                        $linkedTableIds = $chunkMeta['linked_table_ids'] ?? [];
                                        $sizeStatus = $chunkMeta['chunk_size_review_status'] ?? null;
                                    @endphp
                                    <tr class="align-top">
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-slate-900">
                                                #{{ $chunk->id }}
                                                @if($chunk->heading)
                                                    ·
                                                    <a href="{{ route('ai.docs.review.chunks.show', ['doc' => $doc->id, 'chunk' => $chunk->id]) }}"
                                                    class="text-slate-900 underline decoration-slate-300 underline-offset-4 hover:text-slate-700 hover:decoration-slate-500">
                                                        {{ $chunk->heading }}
                                                    </a>
                                                @else
                                                    ·
                                                    <a href="{{ route('ai.docs.review.chunks.show', ['doc' => $doc->id, 'chunk' => $chunk->id]) }}"
                                                    class="text-slate-900 underline decoration-slate-300 underline-offset-4 hover:text-slate-700 hover:decoration-slate-500">
                                                        Review chunk
                                                    </a>
                                                @endif
                                            </div>
                                            <div class="mt-1 text-sm leading-6 text-slate-600">
                                                {{ \Illuminate\Support\Str::limit($chunk->text, 180) }}
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-slate-700">
                                            {{ $chunk->chunk_type }}
                                        </td>
                                        <td class="px-6 py-4 text-slate-700">
                                            {{ $chunk->page_start }}–{{ $chunk->page_end }}
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="flex flex-col gap-2">
                                                <span class="inline-flex w-fit rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">
                                                    {{ $chunk->status }}
                                                </span>
                                                @if($chunk->needs_reembedding)
                                                    <span class="inline-flex w-fit rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-200">
                                                        Re-embed
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-slate-700">
                                            <div>Visuals: {{ is_array($linkedVisualIds) ? count($linkedVisualIds) : 0 }}</div>
                                            <div class="mt-1">Tables: {{ is_array($linkedTableIds) ? count($linkedTableIds) : 0 }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-slate-700">
                                            <div>Tokens: {{ $chunk->token_count ?: '—' }}</div>
                                            <div class="mt-1">Priority: {{ $chunk->review_priority ?? 0 }}</div>
                                            @if($sizeStatus)
                                                <div class="mt-2">
                                                    @if($sizeStatus === 'good')
                                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-200">Size: good</span>
                                                    @elseif($sizeStatus === 'needs_split')
                                                        <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-800 ring-1 ring-inset ring-rose-200">Needs split</span>
                                                    @elseif($sizeStatus === 'needs_merge')
                                                        <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-900 ring-1 ring-inset ring-amber-200">Needs merge</span>
                                                    @else
                                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">{{ $sizeStatus }}</span>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-6 py-8 text-center text-sm text-slate-600">
                                            No chunks available yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if(method_exists($chunks, 'links'))
                        <div class="border-t border-slate-200 px-6 py-4">
                            {{ $chunks->links() }}
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-1 gap-6 2xl:grid-cols-2">
                    <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                        <div class="border-b border-slate-200 px-6 py-5">
                            <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Visuals</div>
                            <h2 class="mt-2 text-xl font-semibold text-slate-900">Document visuals</h2>
                        </div>

                        <div class="divide-y divide-slate-200">
                            @forelse($visuals as $visual)
                                <div class="px-6 py-5">
                                    <div class="flex items-start justify-between gap-4">
                                        <div>
                                            <div class="font-semibold text-slate-900">
                                                Visual #{{ $visual->id }}
                                                @if($visual->title)
                                                    · {{ $visual->title }}
                                                @endif
                                            </div>
                                            <div class="mt-1 text-sm text-slate-600">
                                                {{ $visual->visual_type }} · p{{ $visual->page_start ?: '—' }}–{{ $visual->page_end ?: '—' }}
                                            </div>
                                            <div class="mt-2 flex flex-wrap gap-2">
                                                @if($visual->is_manual)
                                                    <span class="inline-flex rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-800 ring-1 ring-inset ring-blue-200">
                                                        Manual
                                                    </span>
                                                @endif
                                                @if($visual->source_origin === 'replacement')
                                                    <span class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-200">
                                                        Replaced image
                                                    </span>
                                                @endif
                                                <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">
                                                    {{ $visual->status }}
                                                </span>
                                            </div>
                                        </div>

                                        <div class="flex flex-wrap gap-2">
                                            <a href="{{ route('ai.docs.visuals.show', ['doc' => $doc->id, 'visual' => $visual->id]) }}"
                                               class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                                Review
                                            </a>
                                            <a href="{{ route('ai.docs.visuals.preview', ['doc' => $doc->id, 'visual' => $visual->id]) }}"
                                               target="_blank"
                                               class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                                Preview
                                            </a>
                                        </div>
                                    </div>

                                    @if($visual->caption_text)
                                        <div class="mt-3 text-sm leading-6 text-slate-600">
                                            {{ \Illuminate\Support\Str::limit($visual->caption_text, 180) }}
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="px-6 py-8 text-sm text-slate-600">
                                    No visuals found for this document yet.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                        <div class="border-b border-slate-200 px-6 py-5">
                            <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Tables</div>
                            <h2 class="mt-2 text-xl font-semibold text-slate-900">Document tables</h2>
                        </div>

                        <div class="divide-y divide-slate-200">
                            @forelse($tables as $table)
                                <div class="px-6 py-5">
                                    <div class="flex items-start justify-between gap-4">
                                        <div>
                                            <div class="font-semibold text-slate-900">
                                                Table #{{ $table->id }}
                                                @if($table->title)
                                                    · {{ $table->title }}
                                                @endif
                                            </div>
                                            <div class="mt-1 text-sm text-slate-600">
                                                {{ $table->table_type }} · p{{ $table->page_start ?: '—' }}–{{ $table->page_end ?: '—' }}
                                            </div>
                                            <div class="mt-2 flex flex-wrap gap-2">
                                                @if($table->is_manual)
                                                    <span class="inline-flex rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-800 ring-1 ring-inset ring-blue-200">
                                                        Manual
                                                    </span>
                                                @endif
                                                <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">
                                                    {{ $table->status }}
                                                </span>
                                                <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">
                                                    Cells: {{ $table->cells_count ?? 0 }}
                                                </span>
                                            </div>
                                        </div>

                                        <div class="flex flex-wrap gap-2">
                                            <a href="{{ route('ai.docs.tables.show', ['doc' => $doc->id, 'table' => $table->id]) }}"
                                               class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                                Review
                                            </a>
                                        </div>
                                    </div>

                                    @if($table->caption_text)
                                        <div class="mt-3 text-sm leading-6 text-slate-600">
                                            {{ \Illuminate\Support\Str::limit($table->caption_text, 180) }}
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="px-6 py-8 text-sm text-slate-600">
                                    No tables found for this document yet.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Elements</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Detected elements</h2>
                        <p class="mt-1 text-sm text-slate-600">
                            Structural elements extracted from the document layout.
                        </p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-slate-50 text-slate-600">
                                <tr>
                                    <th class="px-6 py-3 text-left font-semibold">Element</th>
                                    <th class="px-6 py-3 text-left font-semibold">Type</th>
                                    <th class="px-6 py-3 text-left font-semibold">Page</th>
                                    <th class="px-6 py-3 text-left font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @forelse($elements as $element)
                                    <tr>
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-slate-900">
                                                #{{ $element->id }}
                                                @if($element->title)
                                                    · {{ $element->title }}
                                                @endif
                                            </div>
                                            <div class="mt-1 text-sm text-slate-600">
                                                {{ \Illuminate\Support\Str::limit($element->normalized_text ?: $element->text, 140) }}
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-slate-700">{{ $element->element_type }}</td>
                                        <td class="px-6 py-4 text-slate-700">{{ $element->page_number ?: '—' }}</td>
                                        <td class="px-6 py-4 text-slate-700">{{ $element->status }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-6 py-8 text-center text-sm text-slate-600">
                                            No elements found for this document.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="border-t border-slate-200 px-6 py-4">
                        <a href="{{ route('ai.docs.elements.index', ['doc' => $doc->id]) }}"
                           class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Open full element review
                        </a>
                    </div>
                </div>
            </div>

            <div class="xl:col-span-4 space-y-6">
                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Review stats</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Document health</h2>
                    </div>

                    <div class="grid grid-cols-1 gap-4 p-6 sm:grid-cols-2">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                            <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Total chunks</div>
                            <div class="mt-2 text-2xl font-semibold text-slate-900">{{ $reviewStats['total_chunks'] ?? 0 }}</div>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                            <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Reviewed chunks</div>
                            <div class="mt-2 text-2xl font-semibold text-slate-900">{{ $reviewStats['reviewed_chunks'] ?? 0 }}</div>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                            <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Inactive chunks</div>
                            <div class="mt-2 text-2xl font-semibold text-slate-900">{{ $reviewStats['inactive_chunks'] ?? 0 }}</div>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                            <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Manual chunks</div>
                            <div class="mt-2 text-2xl font-semibold text-slate-900">{{ $reviewStats['manual_chunks'] ?? 0 }}</div>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                            <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Visuals</div>
                            <div class="mt-2 text-2xl font-semibold text-slate-900">{{ $reviewStats['visual_count'] ?? 0 }}</div>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                            <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Tables</div>
                            <div class="mt-2 text-2xl font-semibold text-slate-900">{{ $reviewStats['table_count'] ?? 0 }}</div>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Processing details</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Pipeline status</h2>
                    </div>

                    <dl class="divide-y divide-slate-200">
                        @foreach($processingStats as $label => $value)
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-2">
                                <dt class="text-sm font-semibold capitalize text-slate-700">
                                    {{ str_replace('_', ' ', $label) }}
                                </dt>
                                <dd class="text-sm text-slate-600 break-words">
                                    @if(is_bool($value))
                                        {{ $value ? 'Yes' : 'No' }}
                                    @elseif($value instanceof \Carbon\CarbonInterface)
                                        {{ $value->toDayDateTimeString() }}
                                    @else
                                        {{ $value !== null && $value !== '' ? $value : '—' }}
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Embedding coverage</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Embeddings</h2>
                    </div>

                    <div class="p-6 space-y-4">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                            <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Model</div>
                            <div class="mt-2 text-base font-semibold text-slate-900">{{ $embeddingModel }}</div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Embedded chunks</div>
                                <div class="mt-2 text-2xl font-semibold text-slate-900">{{ $embeddedCount }}</div>
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Latest embedded at</div>
                                <div class="mt-2 text-sm font-semibold text-slate-900">
                                    {{ $latestEmbeddedAt ?: '—' }}
                                </div>
                            </div>
                        </div>

                        <div>
                            <div class="text-sm font-semibold text-slate-900">Sample embedding rows</div>
                            <div class="mt-3 space-y-3">
                                @forelse($sampleEmbeddings as $embedding)
                                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                        <div class="text-sm font-semibold text-slate-900">
                                            Chunk #{{ $embedding->chunk_id }}
                                        </div>
                                        <div class="mt-1 text-xs text-slate-500">
                                            {{ $embedding->model }} · dims {{ $embedding->dims }}
                                        </div>
                                        <div class="mt-2 text-xs text-slate-600 break-all">
                                            {{ \Illuminate\Support\Str::limit((string) $embedding->embedding, 250) }}
                                        </div>
                                    </div>
                                @empty
                                    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-sm text-slate-600">
                                        No active approved embeddings found yet.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Finalize review</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Review actions</h2>
                    </div>

                    <div class="p-6 space-y-3">
                        <form method="POST" action="{{ route('ai.docs.review.mark_reviewed', ['doc' => $doc->id]) }}">
                            @csrf
                            <button type="submit"
                                    class="inline-flex w-full items-center justify-center rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                Mark document reviewed
                            </button>
                        </form>

                        <form method="POST" action="{{ route('ai.docs.review.mark_approved', ['doc' => $doc->id]) }}">
                            @csrf
                            <button type="submit"
                                    class="inline-flex w-full items-center justify-center rounded-2xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white hover:bg-slate-800">
                                Mark document approved
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <template id="manual-table-cell-row-template">
        <tr class="border-t border-slate-200">
            <td class="px-3 py-3">
                <input type="number" min="0" class="w-20 rounded-xl border-slate-300 text-sm" data-name="row_index" value="0">
            </td>
            <td class="px-3 py-3">
                <input type="number" min="0" class="w-20 rounded-xl border-slate-300 text-sm" data-name="col_index" value="0">
            </td>
            <td class="px-3 py-3">
                <input type="text" class="min-w-[180px] rounded-xl border-slate-300 text-sm" data-name="text">
            </td>
            <td class="px-3 py-3">
                <input type="text" class="min-w-[180px] rounded-xl border-slate-300 text-sm" data-name="normalized_text">
            </td>
            <td class="px-3 py-3">
                <input type="checkbox" value="1" class="rounded border-slate-300" data-name="is_header">
            </td>
            <td class="px-3 py-3">
                <input type="number" min="1" class="w-20 rounded-xl border-slate-300 text-sm" data-name="row_span" value="1">
            </td>
            <td class="px-3 py-3">
                <input type="number" min="1" class="w-20 rounded-xl border-slate-300 text-sm" data-name="col_span" value="1">
            </td>
            <td class="px-3 py-3">
                <button type="button"
                        class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        onclick="removeTableCellRow(this)">
                    Remove
                </button>
            </td>
        </tr>
    </template>

    <script>
        function togglePanel(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.toggle('hidden');

            if (!el.classList.contains('hidden')) {
                el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        let manualTableCellRowIndex = 0;

        function addTableCellRow(defaults = {}) {
            const body = document.getElementById('manual-table-cells-body');
            const tpl = document.getElementById('manual-table-cell-row-template');
            if (!body || !tpl) return;

            const node = tpl.content.cloneNode(true);
            const row = node.querySelector('tr');

            row.querySelectorAll('[data-name]').forEach((input) => {
                const field = input.getAttribute('data-name');
                const baseName = `cells[${manualTableCellRowIndex}][${field}]`;

                if (input.type === 'checkbox') {
                    input.setAttribute('name', baseName);
                    input.checked = !!defaults[field];
                } else {
                    input.setAttribute('name', baseName);
                    if (defaults[field] !== undefined && defaults[field] !== null) {
                        input.value = defaults[field];
                    }
                }
            });

            body.appendChild(node);
            manualTableCellRowIndex++;
        }

        function removeTableCellRow(button) {
            const row = button.closest('tr');
            if (row) row.remove();
        }

        addTableCellRow({ row_index: 0, col_index: 0, text: 'Header 1', normalized_text: 'Header 1', is_header: true, row_span: 1, col_span: 1 });
        addTableCellRow({ row_index: 0, col_index: 1, text: 'Header 2', normalized_text: 'Header 2', is_header: true, row_span: 1, col_span: 1 });
        addTableCellRow({ row_index: 1, col_index: 0, text: 'Value 1', normalized_text: 'Value 1', is_header: false, row_span: 1, col_span: 1 });
        addTableCellRow({ row_index: 1, col_index: 1, text: 'Value 2', normalized_text: 'Value 2', is_header: false, row_span: 1, col_span: 1 });
    </script>
</x-admin-layout>