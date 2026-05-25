@php
    $title = "Chunk Review — #{$chunk->id}";

    $statusBadgeMap = [
        'draft' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'reviewed' => 'bg-blue-100 text-blue-800 ring-blue-200',
        'approved' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
        'inactive' => 'bg-rose-100 text-rose-800 ring-rose-200',
    ];

    $statusBadge = $statusBadgeMap[$chunk->status] ?? 'bg-slate-100 text-slate-700 ring-slate-200';
@endphp

<x-admin-layout :title="$title" header="Chunk Review">
    <div class="mx-auto max-w-[1500px] space-y-6">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">
                    Chunk review
                </div>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">
                    Chunk #{{ $chunk->id }}
                    @if($chunk->heading)
                        · {{ $chunk->heading }}
                    @endif
                </h1>
                <p class="mt-2 max-w-4xl text-sm leading-6 text-slate-600">
                    Review this chunk, update its text and metadata, manage links to visuals and tables,
                    then approve, deactivate, reactivate, split, or merge it.
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                    <span class="inline-flex items-center rounded-full px-3 py-1 font-semibold ring-1 ring-inset {{ $statusBadge }}">
                        Status: {{ ucfirst($chunk->status) }}
                    </span>

                    <span class="inline-flex items-center rounded-full bg-white px-3 py-1 font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">
                        Type: {{ $chunk->chunk_type }}
                    </span>

                    <span class="inline-flex items-center rounded-full bg-white px-3 py-1 font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">
                        Pages: {{ $chunk->page_start }}–{{ $chunk->page_end }}
                    </span>

                    @if($chunk->is_manual)
                        <span class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 font-semibold text-blue-800 ring-1 ring-inset ring-blue-200">
                            Manual chunk
                        </span>
                    @endif

                    @if($chunk->needs_reembedding)
                        <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 font-semibold text-amber-800 ring-1 ring-inset ring-amber-200">
                            Needs re-embedding
                        </span>
                    @endif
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
            <div class="xl:col-span-8 space-y-6">
                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Edit</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Update chunk</h2>
                    </div>

                    <form method="POST"
                          action="{{ route('ai.docs.review.chunks.update', ['doc' => $doc->id, 'chunk' => $chunk->id]) }}"
                          class="p-6 space-y-6">
                        @csrf
                        @method('PATCH')

                        @php
                            $chunkMeta = $chunk->metadata ?? [];
                            $linkedVisualIds = $chunkMeta['linked_visual_ids'] ?? [];
                            $linkedTableIds = $chunkMeta['linked_table_ids'] ?? [];
                        @endphp

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                            <div class="lg:col-span-2">
                                <label class="text-sm font-semibold text-slate-800">Heading</label>
                                <input type="text"
                                       name="heading"
                                       value="{{ old('heading', $chunk->heading) }}"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Chunk type</label>
                                <select name="chunk_type"
                                        class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                                    @foreach([
                                        'section_body' => 'Section body',
                                        'exercise' => 'Exercise',
                                        'worked_example' => 'Worked example',
                                        'learning_objectives' => 'Learning objectives',
                                        'summary' => 'Summary',
                                        'figure_caption' => 'Figure caption',
                                        'table_caption' => 'Table caption',
                                        'table' => 'Table',
                                        'page_summary' => 'Page summary',
                                        'visual_summary' => 'Visual summary',
                                    ] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('chunk_type', $chunk->chunk_type) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Section path</label>
                                <input type="text"
                                       name="section_path"
                                       value="{{ old('section_path', $chunk->section_path) }}"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Chunk text</label>
                                <textarea name="text"
                                          rows="8"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">{{ old('text', $chunk->text) }}</textarea>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Embedding text</label>
                                <textarea name="embedding_text"
                                          rows="6"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">{{ old('embedding_text', $chunk->embedding_text) }}</textarea>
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
                                        'teacher_note' => 'Teacher note',
                                    ] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('pedagogical_role', $chunk->pedagogical_role) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Page start</label>
                                <input type="number"
                                       name="page_start"
                                       min="1"
                                       value="{{ old('page_start', $chunk->page_start) }}"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Page end</label>
                                <input type="number"
                                       name="page_end"
                                       min="1"
                                       value="{{ old('page_end', $chunk->page_end) }}"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Review priority</label>
                                <input type="number"
                                       name="review_priority"
                                       min="0"
                                       max="1000"
                                       value="{{ old('review_priority', $chunk->review_priority) }}"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                            </div>

                            <div class="lg:col-span-3">
                                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                                    <label class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                        <input type="checkbox"
                                               name="is_instructional"
                                               value="1"
                                               class="rounded border-slate-300"
                                               @checked(old('is_instructional', $chunk->is_instructional))>
                                        Instructional content
                                    </label>

                                    <label class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                        <input type="checkbox"
                                               name="is_assessment_content"
                                               value="1"
                                               class="rounded border-slate-300"
                                               @checked(old('is_assessment_content', $chunk->is_assessment_content))>
                                        Assessment content
                                    </label>
                                </div>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Linked visuals</label>
                                <select name="linked_visual_ids[]"
                                        multiple
                                        size="8"
                                        class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                                    @foreach($availableVisuals as $visual)
                                        <option value="{{ $visual->id }}" @selected(in_array($visual->id, $linkedVisualIds))>
                                            #{{ $visual->id }} · p{{ $visual->page_start ?: '—' }}–{{ $visual->page_end ?: '—' }} · {{ $visual->title ?: $visual->visual_type }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Linked tables</label>
                                <select name="linked_table_ids[]"
                                        multiple
                                        size="8"
                                        class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                                    @foreach($availableTables as $table)
                                        <option value="{{ $table->id }}" @selected(in_array($table->id, $linkedTableIds))>
                                            #{{ $table->id }} · p{{ $table->page_start ?: '—' }}–{{ $table->page_end ?: '—' }} · {{ $table->title ?: $table->table_type }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Review notes</label>
                                <textarea name="review_notes"
                                          rows="4"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">{{ old('review_notes', $chunk->review_notes) }}</textarea>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit"
                                    class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-800">
                                Save chunk
                            </button>
                        </div>
                    </form>

                    <div class="border-t border-slate-200 px-6 py-5">
                        <div class="flex flex-wrap gap-3">
                            <form method="POST" action="{{ route('ai.docs.review.chunks.approve', ['doc' => $doc->id, 'chunk' => $chunk->id]) }}">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700 hover:bg-emerald-100">
                                    Approve chunk
                                </button>
                            </form>

                            <form method="POST" action="{{ route('ai.docs.review.chunks.deactivate', ['doc' => $doc->id, 'chunk' => $chunk->id]) }}">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700 hover:bg-rose-100">
                                    Deactivate
                                </button>
                            </form>

                            <form method="POST" action="{{ route('ai.docs.review.chunks.reactivate', ['doc' => $doc->id, 'chunk' => $chunk->id]) }}">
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
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Split</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Split chunk</h2>
                    </div>

                    <form method="POST"
                          action="{{ route('ai.docs.review.chunks.split', ['doc' => $doc->id, 'chunk' => $chunk->id]) }}"
                          class="p-6 space-y-6">
                        @csrf

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                            <div>
                                <label class="text-sm font-semibold text-slate-800">First heading</label>
                                <input type="text" name="first_heading"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                       value="{{ old('first_heading', $chunk->heading) }}">
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Second heading</label>
                                <input type="text" name="second_heading"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                       value="{{ old('second_heading') }}">
                            </div>

                            <div class="lg:col-span-2">
                                <label class="text-sm font-semibold text-slate-800">Section path</label>
                                <input type="text" name="section_path"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                       value="{{ old('section_path', $chunk->section_path) }}">
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">First chunk type</label>
                                <input type="text" name="first_chunk_type"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                       value="{{ old('first_chunk_type', $chunk->chunk_type) }}">
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Second chunk type</label>
                                <input type="text" name="second_chunk_type"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                       value="{{ old('second_chunk_type', $chunk->chunk_type) }}">
                            </div>

                            <div class="lg:col-span-2">
                                <label class="text-sm font-semibold text-slate-800">First text</label>
                                <textarea name="first_text"
                                          rows="6"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">{{ old('first_text') }}</textarea>
                            </div>

                            <div class="lg:col-span-2">
                                <label class="text-sm font-semibold text-slate-800">Second text</label>
                                <textarea name="second_text"
                                          rows="6"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">{{ old('second_text') }}</textarea>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit"
                                    class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-800">
                                Split chunk
                            </button>
                        </div>
                    </form>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Merge</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Merge with another chunk</h2>
                    </div>

                    <form method="POST"
                          action="{{ route('ai.docs.review.chunks.merge', ['doc' => $doc->id, 'chunk' => $chunk->id]) }}"
                          class="p-6 space-y-6">
                        @csrf

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                            <div class="lg:col-span-2">
                                <label class="text-sm font-semibold text-slate-800">Merge with chunk</label>
                                <select name="merge_with_chunk_id"
                                        class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                                    <option value="">Select chunk</option>
                                    @foreach($availableChunks as $candidate)
                                        <option value="{{ $candidate->id }}">
                                            #{{ $candidate->id }} · p{{ $candidate->page_start }}–{{ $candidate->page_end }} · {{ \Illuminate\Support\Str::limit($candidate->heading ?: $candidate->text, 100) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Merged heading</label>
                                <input type="text" name="merged_heading"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                       value="{{ old('merged_heading') }}">
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Merged chunk type</label>
                                <input type="text" name="merged_chunk_type"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                       value="{{ old('merged_chunk_type', $chunk->chunk_type) }}">
                            </div>

                            <div class="lg:col-span-2">
                                <label class="text-sm font-semibold text-slate-800">Merged section path</label>
                                <input type="text" name="merged_section_path"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                       value="{{ old('merged_section_path', $chunk->section_path) }}">
                            </div>

                            <div class="lg:col-span-2">
                                <label class="text-sm font-semibold text-slate-800">Merged embedding text</label>
                                <textarea name="merged_embedding_text"
                                          rows="5"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">{{ old('merged_embedding_text') }}</textarea>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit"
                                    class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-800">
                                Merge chunk
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="xl:col-span-4 space-y-6">
                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Details</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Chunk metadata</h2>
                    </div>

                    <dl class="divide-y divide-slate-200">
                        <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-2">
                            <dt class="text-sm font-semibold text-slate-700">Document</dt>
                            <dd class="text-sm text-slate-600">{{ $doc->title }}</dd>
                        </div>
                        <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-2">
                            <dt class="text-sm font-semibold text-slate-700">Chunk index</dt>
                            <dd class="text-sm text-slate-600">{{ $chunk->chunk_index }}</dd>
                        </div>
                        <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-2">
                            <dt class="text-sm font-semibold text-slate-700">Token count</dt>
                            <dd class="text-sm text-slate-600">{{ $chunk->token_count ?: '—' }}</dd>
                        </div>
                        @php
                            $cm = $chunk->metadata ?? [];
                            $sizeStatus = $cm['chunk_size_review_status'] ?? null;
                        @endphp
                        @if($sizeStatus)
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-2">
                                <dt class="text-sm font-semibold text-slate-700">Chunk size (ingestion)</dt>
                                <dd class="text-sm text-slate-600">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset
                                        @if($sizeStatus === 'good') bg-emerald-50 text-emerald-800 ring-emerald-200
                                        @elseif($sizeStatus === 'needs_split') bg-rose-50 text-rose-800 ring-rose-200
                                        @else bg-amber-50 text-amber-900 ring-amber-200
                                        @endif">{{ str_replace('_', ' ', $sizeStatus) }}</span>
                                    @if(!empty($cm['chunk_char_count']))
                                        <span class="mt-1 block text-xs text-slate-500">{{ (int) $cm['chunk_char_count'] }} chars</span>
                                    @endif
                                    @if(!empty($cm['chunk_size_measure']))
                                        <span class="block text-xs text-slate-500">Measure: {{ $cm['chunk_size_measure'] }}
                                            @if(isset($cm['chunk_size_min_threshold'], $cm['chunk_size_max_threshold']))
                                                (min {{ $cm['chunk_size_min_threshold'] }}, max {{ $cm['chunk_size_max_threshold'] }})
                                            @endif
                                        </span>
                                    @endif
                                </dd>
                            </div>
                        @endif
                        <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-2">
                            <dt class="text-sm font-semibold text-slate-700">Sort key</dt>
                            <dd class="text-sm text-slate-600">{{ $chunk->sort_key }}</dd>
                        </div>
                        <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-2">
                            <dt class="text-sm font-semibold text-slate-700">Parent chunk</dt>
                            <dd class="text-sm text-slate-600">
                                @if($chunk->parent)
                                    #{{ $chunk->parent->id }}
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Linked visuals</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Visual references</h2>
                    </div>

                    <div class="divide-y divide-slate-200">
                        @forelse($chunk->visuals as $visual)
                            <div class="px-6 py-5">
                                <div class="font-semibold text-slate-900">
                                    Visual #{{ $visual->id }}
                                    @if($visual->title)
                                        · {{ $visual->title }}
                                    @endif
                                </div>
                                <div class="mt-1 text-sm text-slate-600">
                                    {{ $visual->visual_type }} · p{{ $visual->page_start ?: '—' }}–{{ $visual->page_end ?: '—' }}
                                </div>
                            </div>
                        @empty
                            <div class="px-6 py-8 text-sm text-slate-600">
                                No visuals linked to this chunk.
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Linked tables</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Table references</h2>
                    </div>

                    <div class="divide-y divide-slate-200">
                        @forelse($chunk->tables as $table)
                            <div class="px-6 py-5">
                                <div class="font-semibold text-slate-900">
                                    Table #{{ $table->id }}
                                    @if($table->title)
                                        · {{ $table->title }}
                                    @endif
                                </div>
                                <div class="mt-1 text-sm text-slate-600">
                                    {{ $table->table_type }} · p{{ $table->page_start ?: '—' }}–{{ $table->page_end ?: '—' }}
                                </div>
                            </div>
                        @empty
                            <div class="px-6 py-8 text-sm text-slate-600">
                                No tables linked to this chunk.
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Children</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Child chunks</h2>
                    </div>

                    <div class="divide-y divide-slate-200">
                        @forelse($chunk->children as $child)
                            <div class="px-6 py-5">
                                <a href="{{ route('ai.docs.review.chunks.show', ['doc' => $doc->id, 'chunk' => $child->id]) }}"
                                   class="font-semibold text-slate-900 hover:text-slate-700">
                                    Chunk #{{ $child->id }}
                                </a>
                                <div class="mt-1 text-sm text-slate-600">
                                    {{ $child->chunk_type }} · p{{ $child->page_start }}–{{ $child->page_end }}
                                </div>
                            </div>
                        @empty
                            <div class="px-6 py-8 text-sm text-slate-600">
                                No child chunks.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>