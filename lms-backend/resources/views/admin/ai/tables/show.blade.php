@php
    $title = "Table Review — #{$table->id}";

    $statusBadgeMap = [
        'detected' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'reviewed' => 'bg-blue-100 text-blue-800 ring-blue-200',
        'approved' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
        'inactive' => 'bg-rose-100 text-rose-800 ring-rose-200',
    ];

    $statusBadge = $statusBadgeMap[$table->status] ?? 'bg-slate-100 text-slate-700 ring-slate-200';
@endphp

<x-admin-layout :title="$title" header="Table Review">
    <div class="mx-auto max-w-[1600px] space-y-6">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">
                    Table review
                </div>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">
                    Table #{{ $table->id }}
                    @if($table->title)
                        · {{ $table->title }}
                    @endif
                </h1>
                <p class="mt-2 max-w-4xl text-sm leading-6 text-slate-600">
                    Review table metadata, update structured cell content, and control how this table is linked to chunks for retrieval.
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                    <span class="inline-flex items-center rounded-full px-3 py-1 font-semibold ring-1 ring-inset {{ $statusBadge }}">
                        Status: {{ ucfirst($table->status) }}
                    </span>

                    <span class="inline-flex items-center rounded-full bg-white px-3 py-1 font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">
                        Type: {{ $table->table_type }}
                    </span>

                    <span class="inline-flex items-center rounded-full bg-white px-3 py-1 font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">
                        Importance: {{ ucfirst($table->importance_level ?: 'medium') }}
                    </span>

                    @if($table->is_manual)
                        <span class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 font-semibold text-blue-800 ring-1 ring-inset ring-blue-200">
                            Manual table
                        </span>
                    @endif

                    <span class="inline-flex items-center rounded-full bg-white px-3 py-1 font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">
                        Cells: {{ $table->cells->count() }}
                    </span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('ai.docs.show', ['doc' => $doc->id]) }}"
                   class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    ← Back to document
                </a>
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

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
            <div class="xl:col-span-7 space-y-6">
                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Metadata</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Review and update table</h2>
                    </div>

                    <form method="POST"
                          action="{{ route('ai.docs.tables.update', ['doc' => $doc->id, 'table' => $table->id]) }}"
                          class="p-6 space-y-6">
                        @csrf
                        @method('PATCH')

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                            <div class="lg:col-span-2">
                                <label class="text-sm font-semibold text-slate-800">Title</label>
                                <input type="text"
                                       name="title"
                                       value="{{ old('title', $table->title) }}"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Table type</label>
                                <select name="table_type"
                                        class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                                    @foreach([
                                        'data_table' => 'Data table',
                                        'comparison_table' => 'Comparison table',
                                        'schedule' => 'Schedule',
                                        'grading_scheme' => 'Grading scheme',
                                        'formula_table' => 'Formula table',
                                        'marking_scheme' => 'Marking scheme',
                                        'other' => 'Other'
                                    ] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('table_type', $table->table_type) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Pedagogical role</label>
                                <select name="pedagogical_role"
                                        class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                                    <option value="">Select role</option>
                                    @foreach([
                                        'concept_explanation' => 'Concept explanation',
                                        'worked_example' => 'Worked example',
                                        'activity' => 'Activity',
                                        'assessment' => 'Assessment',
                                        'summary' => 'Summary',
                                        'reference' => 'Reference',
                                        'teacher_note' => 'Teacher note'
                                    ] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('pedagogical_role', $table->pedagogical_role) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Importance level</label>
                                <select name="importance_level"
                                        class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                                    @foreach(['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'critical' => 'Critical'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('importance_level', $table->importance_level) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Structure confidence</label>
                                <input type="number"
                                       name="structure_confidence"
                                       min="0"
                                       max="100"
                                       step="0.01"
                                       value="{{ old('structure_confidence', $table->structure_confidence) }}"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Page start</label>
                                <input type="number"
                                       name="page_start"
                                       min="1"
                                       value="{{ old('page_start', $table->page_start) }}"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Page end</label>
                                <input type="number"
                                       name="page_end"
                                       min="1"
                                       value="{{ old('page_end', $table->page_end) }}"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Caption</label>
                                <textarea name="caption_text"
                                          rows="3"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">{{ old('caption_text', $table->caption_text) }}</textarea>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Normalized text</label>
                                <textarea name="normalized_text"
                                          rows="4"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">{{ old('normalized_text', $table->normalized_text) }}</textarea>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Reviewed summary</label>
                                <textarea name="reviewed_summary"
                                          rows="4"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">{{ old('reviewed_summary', $table->reviewed_summary) }}</textarea>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Embedding text</label>
                                <textarea name="embedding_text"
                                          rows="5"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">{{ old('embedding_text', $table->embedding_text) }}</textarea>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Link to chunks</label>
                                <select name="chunk_ids[]"
                                        multiple
                                        size="10"
                                        class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                                    @foreach($availableChunks as $chunk)
                                        <option value="{{ $chunk->id }}"
                                            @selected($table->chunks->pluck('id')->contains($chunk->id))>
                                            #{{ $chunk->id }} · p{{ $chunk->page_start }}–{{ $chunk->page_end }} · {{ \Illuminate\Support\Str::limit($chunk->heading ?: $chunk->text, 100) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Review notes</label>
                                <textarea name="review_notes"
                                          rows="3"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">{{ old('review_notes', data_get($table->metadata, 'review_notes')) }}</textarea>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit"
                                    class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-800">
                                Save table review
                            </button>
                        </div>
                    </form>
                    <div class="border-t border-slate-200 px-6 py-5">
                        <div class="flex flex-wrap gap-3">
                            <form method="POST" action="{{ route('ai.docs.tables.approve', ['doc' => $doc->id, 'table' => $table->id]) }}">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700 hover:bg-emerald-100">
                                    Approve table
                                </button>
                            </form>

                            <form method="POST" action="{{ route('ai.docs.tables.deactivate', ['doc' => $doc->id, 'table' => $table->id]) }}">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700 hover:bg-rose-100">
                                    Deactivate
                                </button>
                            </form>

                            <form method="POST" action="{{ route('ai.docs.tables.reactivate', ['doc' => $doc->id, 'table' => $table->id]) }}">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm font-semibold text-blue-700 hover:bg-blue-100">
                                    Reactivate
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Cells</div>
                                <h2 class="mt-2 text-xl font-semibold text-slate-900">Structured cells editor</h2>
                                <p class="mt-1 text-sm text-slate-600">
                                    Edit existing cells or replace the full table structure.
                                </p>
                            </div>

                            <button type="button"
                                    onclick="togglePanel('replaceCellsPanel')"
                                    class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                Replace all cells
                            </button>
                        </div>
                    </div>

                    <div class="p-6">
                        <form method="POST"
                              action="{{ route('ai.docs.tables.cells.update', ['doc' => $doc->id, 'table' => $table->id]) }}"
                              class="space-y-6">
                            @csrf
                            @method('PATCH')

                            <div class="overflow-x-auto rounded-2xl border border-slate-200">
                                <table class="min-w-full text-sm">
                                    <thead class="bg-slate-50 text-slate-600">
                                        <tr>
                                            <th class="px-4 py-3 text-left font-semibold">Row</th>
                                            <th class="px-4 py-3 text-left font-semibold">Col</th>
                                            <th class="px-4 py-3 text-left font-semibold">Text</th>
                                            <th class="px-4 py-3 text-left font-semibold">Normalized</th>
                                            <th class="px-4 py-3 text-left font-semibold">Header?</th>
                                            <th class="px-4 py-3 text-left font-semibold">Row span</th>
                                            <th class="px-4 py-3 text-left font-semibold">Col span</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200">
                                        @forelse($table->cells as $i => $cell)
                                            <tr>
                                                <td class="px-4 py-4 text-slate-700">
                                                    {{ $cell->row_index }}
                                                    <input type="hidden" name="cells[{{ $i }}][id]" value="{{ $cell->id }}">
                                                </td>
                                                <td class="px-4 py-4 text-slate-700">{{ $cell->col_index }}</td>
                                                <td class="px-4 py-4">
                                                    <input type="text"
                                                           name="cells[{{ $i }}][text]"
                                                           value="{{ old("cells.$i.text", $cell->text) }}"
                                                           class="min-w-[180px] rounded-xl border-slate-300 text-sm">
                                                </td>
                                                <td class="px-4 py-4">
                                                    <input type="text"
                                                           name="cells[{{ $i }}][normalized_text]"
                                                           value="{{ old("cells.$i.normalized_text", $cell->normalized_text) }}"
                                                           class="min-w-[180px] rounded-xl border-slate-300 text-sm">
                                                </td>
                                                <td class="px-4 py-4">
                                                    <input type="checkbox"
                                                           name="cells[{{ $i }}][is_header]"
                                                           value="1"
                                                           class="rounded border-slate-300"
                                                           @checked(old("cells.$i.is_header", $cell->is_header))>
                                                </td>
                                                <td class="px-4 py-4">
                                                    <input type="number"
                                                           min="1"
                                                           name="cells[{{ $i }}][row_span]"
                                                           value="{{ old("cells.$i.row_span", $cell->row_span) }}"
                                                           class="w-20 rounded-xl border-slate-300 text-sm">
                                                </td>
                                                <td class="px-4 py-4">
                                                    <input type="number"
                                                           min="1"
                                                           name="cells[{{ $i }}][col_span]"
                                                           value="{{ old("cells.$i.col_span", $cell->col_span) }}"
                                                           class="w-20 rounded-xl border-slate-300 text-sm">
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="7" class="px-6 py-8 text-center text-sm text-slate-600">
                                                    No structured cells found for this table.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit"
                                        class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-800">
                                    Save cell edits
                                </button>
                            </div>
                        </form>

                        <div id="replaceCellsPanel" class="hidden mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-5">
                            <div class="flex items-center justify-between gap-4">
                                <div>
                                    <div class="text-sm font-semibold text-slate-900">Replace full table structure</div>
                                    <div class="mt-1 text-xs text-slate-500">
                                        This will replace all existing cells with the new cell list below.
                                    </div>
                                </div>

                                <button type="button"
                                        onclick="addReplacementCellRow()"
                                        class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                    + Add row
                                </button>
                            </div>

                            <form method="POST"
                                  action="{{ route('ai.docs.tables.cells.replace', ['doc' => $doc->id, 'table' => $table->id]) }}"
                                  class="mt-4 space-y-4">
                                @csrf
                                @method('PUT')

                                <div class="overflow-x-auto">
                                    <table class="min-w-full text-sm" id="replacement-cells-table">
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
                                        <tbody id="replacement-cells-body"></tbody>
                                    </table>
                                </div>

                                <div class="flex justify-end gap-3">
                                    <button type="button"
                                            onclick="togglePanel('replaceCellsPanel')"
                                            class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                        Cancel
                                    </button>

                                    <button type="submit"
                                            class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-800">
                                        Replace all cells
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Chunk linkage</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Linked chunks</h2>
                    </div>

                    <div class="divide-y divide-slate-200">
                        @forelse($table->chunks as $chunk)
                            <div class="px-6 py-5">
                                <div class="font-semibold text-slate-900">
                                    Chunk #{{ $chunk->id }}
                                    @if($chunk->heading)
                                        · {{ $chunk->heading }}
                                    @endif
                                </div>
                                <div class="mt-1 text-sm text-slate-600">
                                    Pages {{ $chunk->page_start }}–{{ $chunk->page_end }} · {{ $chunk->chunk_type }}
                                </div>
                                <div class="mt-2 text-sm leading-6 text-slate-600">
                                    {{ \Illuminate\Support\Str::limit($chunk->text, 180) }}
                                </div>
                            </div>
                        @empty
                            <div class="px-6 py-8 text-sm text-slate-600">
                                No chunks are currently linked to this table.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="xl:col-span-5 space-y-6">
                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Structured output</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Headers and rows</h2>
                    </div>

                    <div class="p-6 space-y-5">
                        <div>
                            <div class="text-sm font-semibold text-slate-900">Headers</div>
                            <div class="mt-3 flex flex-wrap gap-2">
                                @forelse(($table->headers_json ?? []) as $header)
                                    <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-sm font-medium text-slate-700 ring-1 ring-inset ring-slate-200">
                                        {{ $header }}
                                    </span>
                                @empty
                                    <div class="text-sm text-slate-600">No headers detected.</div>
                                @endforelse
                            </div>
                        </div>

                        <div>
                            <div class="text-sm font-semibold text-slate-900">Rows preview</div>
                            <div class="mt-3 space-y-3">
                                @forelse(($table->rows_json ?? []) as $rowIndex => $row)
                                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">
                                        <span class="font-semibold text-slate-900">Row {{ $rowIndex + 1 }}:</span>
                                        {{ implode(' | ', array_map(fn($v) => (string) $v, $row)) }}
                                    </div>
                                @empty
                                    <div class="text-sm text-slate-600">No structured rows detected.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Text representations</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Normalized and embedding text</h2>
                    </div>

                    <div class="p-6 space-y-5">
                        <div>
                            <div class="text-sm font-semibold text-slate-900">Normalized text</div>
                            <pre class="mt-3 whitespace-pre-wrap rounded-2xl border border-slate-200 bg-slate-50 p-4 text-xs leading-6 text-slate-700">{{ $table->normalized_text ?: '—' }}</pre>
                        </div>

                        <div>
                            <div class="text-sm font-semibold text-slate-900">Embedding text</div>
                            <pre class="mt-3 whitespace-pre-wrap rounded-2xl border border-slate-200 bg-slate-50 p-4 text-xs leading-6 text-slate-700">{{ $table->embedding_text ?: '—' }}</pre>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Metadata snapshot</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Table details</h2>
                    </div>

                    <dl class="divide-y divide-slate-200">
                        <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-2">
                            <dt class="text-sm font-semibold text-slate-700">Document</dt>
                            <dd class="text-sm text-slate-600">{{ $doc->title }}</dd>
                        </div>
                        <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-2">
                            <dt class="text-sm font-semibold text-slate-700">Table index</dt>
                            <dd class="text-sm text-slate-600">{{ $table->table_index }}</dd>
                        </div>
                        <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-2">
                            <dt class="text-sm font-semibold text-slate-700">Source origin</dt>
                            <dd class="text-sm text-slate-600">{{ $table->source_origin ?: '—' }}</dd>
                        </div>
                        <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-2">
                            <dt class="text-sm font-semibold text-slate-700">Manual?</dt>
                            <dd class="text-sm text-slate-600">{{ $table->is_manual ? 'Yes' : 'No' }}</dd>
                        </div>
                        <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-2">
                            <dt class="text-sm font-semibold text-slate-700">Reviewed at</dt>
                            <dd class="text-sm text-slate-600">{{ $table->reviewed_at ?: '—' }}</dd>
                        </div>
                        <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-2">
                            <dt class="text-sm font-semibold text-slate-700">Linked chunks</dt>
                            <dd class="text-sm text-slate-600">{{ $table->chunks->count() }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <template id="replacement-cell-row-template">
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
                        onclick="removeReplacementCellRow(this)">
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
        }

        let replacementCellRowIndex = 0;

        function addReplacementCellRow(defaults = {}) {
            const body = document.getElementById('replacement-cells-body');
            const tpl = document.getElementById('replacement-cell-row-template');
            if (!body || !tpl) return;

            const node = tpl.content.cloneNode(true);
            const row = node.querySelector('tr');

            row.querySelectorAll('[data-name]').forEach((input) => {
                const field = input.getAttribute('data-name');
                const baseName = `cells[${replacementCellRowIndex}][${field}]`;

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
            replacementCellRowIndex++;
        }

        function removeReplacementCellRow(button) {
            const row = button.closest('tr');
            if (row) row.remove();
        }

        addReplacementCellRow({ row_index: 0, col_index: 0, text: 'Header 1', normalized_text: 'Header 1', is_header: true, row_span: 1, col_span: 1 });
        addReplacementCellRow({ row_index: 0, col_index: 1, text: 'Header 2', normalized_text: 'Header 2', is_header: true, row_span: 1, col_span: 1 });
        addReplacementCellRow({ row_index: 1, col_index: 0, text: 'Value 1', normalized_text: 'Value 1', is_header: false, row_span: 1, col_span: 1 });
        addReplacementCellRow({ row_index: 1, col_index: 1, text: 'Value 2', normalized_text: 'Value 2', is_header: false, row_span: 1, col_span: 1 });
    </script>
</x-admin-layout>