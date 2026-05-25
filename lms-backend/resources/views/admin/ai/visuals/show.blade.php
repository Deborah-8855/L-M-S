@php
    $title = "Visual Review — #{$visual->id}";

    $statusBadgeMap = [
        'detected' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'reviewed' => 'bg-blue-100 text-blue-800 ring-blue-200',
        'approved' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
        'inactive' => 'bg-rose-100 text-rose-800 ring-rose-200',
    ];

    $statusBadge = $statusBadgeMap[$visual->status] ?? 'bg-slate-100 text-slate-700 ring-slate-200';

    $replacementHistory = data_get($visual->metadata, 'replacement_history', []);
@endphp

<x-admin-layout :title="$title" header="Visual Review">
    <div class="mx-auto max-w-[1500px] space-y-6">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">
                    Visual review
                </div>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">
                    Visual #{{ $visual->id }}
                    @if($visual->title)
                        · {{ $visual->title }}
                    @endif
                </h1>
                <p class="mt-2 max-w-4xl text-sm leading-6 text-slate-600">
                    Review extracted visual metadata, replace the image file if needed, and manage how this visual links to retrieval chunks.
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                    <span class="inline-flex items-center rounded-full px-3 py-1 font-semibold ring-1 ring-inset {{ $statusBadge }}">
                        Status: {{ ucfirst($visual->status) }}
                    </span>

                    <span class="inline-flex items-center rounded-full bg-white px-3 py-1 font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">
                        Type: {{ $visual->visual_type }}
                    </span>

                    <span class="inline-flex items-center rounded-full bg-white px-3 py-1 font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">
                        Importance: {{ ucfirst($visual->importance_level ?: 'medium') }}
                    </span>

                    @if($visual->is_manual)
                        <span class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 font-semibold text-blue-800 ring-1 ring-inset ring-blue-200">
                            Manual visual
                        </span>
                    @endif

                    @if($visual->source_origin === 'replacement')
                        <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 font-semibold text-amber-800 ring-1 ring-inset ring-amber-200">
                            Image replaced
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('ai.docs.show', ['doc' => $doc->id]) }}"
                   class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    ← Back to document
                </a>

                <a href="{{ route('ai.docs.visuals.preview', ['doc' => $doc->id, 'visual' => $visual->id]) }}"
                   target="_blank"
                   class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-800">
                    Open preview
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
            <div class="xl:col-span-5 space-y-6">
                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Preview</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Current visual image</h2>
                    </div>

                    <div class="p-6">
                        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-50">
                            <img src="{{ route('ai.docs.visuals.preview', ['doc' => $doc->id, 'visual' => $visual->id]) }}"
                                 alt="Visual preview"
                                 class="h-auto max-h-[700px] w-full object-contain">
                        </div>

                        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Pages</div>
                                <div class="mt-2 text-base font-semibold text-slate-900">
                                    {{ $visual->page_start ?: '—' }}–{{ $visual->page_end ?: '—' }}
                                </div>
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Linked chunks</div>
                                <div class="mt-2 text-base font-semibold text-slate-900">
                                    {{ $visual->chunks->count() }}
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
                            <div><span class="font-semibold text-slate-800">Storage path:</span> {{ $visual->storage_path ?: '—' }}</div>
                            <div class="mt-1"><span class="font-semibold text-slate-800">Disk:</span> {{ $visual->storage_disk ?: '—' }}</div>
                            <div class="mt-1"><span class="font-semibold text-slate-800">Bucket:</span> {{ $visual->bucket ?: '—' }}</div>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Replace image</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Upload a new image file</h2>
                        <p class="mt-1 text-sm text-slate-600">
                            Replace the stored image for this visual while preserving review history.
                        </p>
                    </div>

                    <form method="POST"
                          action="{{ route('ai.docs.visuals.replace_image', ['doc' => $doc->id, 'visual' => $visual->id]) }}"
                          enctype="multipart/form-data"
                          class="p-6 space-y-4">
                        @csrf

                        <div>
                            <label class="text-sm font-semibold text-slate-800">Replacement image</label>
                            <input type="file"
                                   name="replacement_image"
                                   accept="image/*"
                                   required
                                   class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                        </div>

                        <div>
                            <label class="text-sm font-semibold text-slate-800">Replacement reason</label>
                            <textarea name="replacement_reason"
                                      rows="3"
                                      class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900"
                                      placeholder="Why is the current image being replaced?"></textarea>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit"
                                    class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-800">
                                Replace image
                            </button>
                        </div>
                    </form>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Linkage</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Linked chunks</h2>
                    </div>

                    <div class="divide-y divide-slate-200">
                        @forelse($visual->chunks as $chunk)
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
                                No chunks are currently linked to this visual.
                            </div>
                        @endforelse
                    </div>
                </div>

                @if(!empty($replacementHistory))
                    <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                        <div class="border-b border-slate-200 px-6 py-5">
                            <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Audit</div>
                            <h2 class="mt-2 text-xl font-semibold text-slate-900">Replacement history</h2>
                        </div>

                        <div class="divide-y divide-slate-200">
                            @foreach(array_reverse($replacementHistory) as $history)
                                <div class="px-6 py-5 text-sm text-slate-600">
                                    <div class="font-semibold text-slate-900">
                                        {{ $history['replaced_at'] ?? 'Unknown time' }}
                                    </div>
                                    <div class="mt-2"><span class="font-semibold text-slate-800">Reason:</span> {{ $history['reason'] ?? '—' }}</div>
                                    <div class="mt-1"><span class="font-semibold text-slate-800">Old path:</span> {{ $history['old_storage_path'] ?? '—' }}</div>
                                    <div class="mt-1"><span class="font-semibold text-slate-800">New path:</span> {{ $history['new_storage_path'] ?? '—' }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="xl:col-span-7 space-y-6">
                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Metadata</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Review and update visual</h2>
                    </div>

                    <form method="POST"
                          action="{{ route('ai.docs.visuals.update', ['doc' => $doc->id, 'visual' => $visual->id]) }}"
                          class="p-6 space-y-6">
                        @csrf
                        @method('PATCH')

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                            <div class="lg:col-span-2">
                                <label class="text-sm font-semibold text-slate-800">Title</label>
                                <input type="text"
                                       name="title"
                                       value="{{ old('title', $visual->title) }}"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Visual type</label>
                                <select name="visual_type"
                                        class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                                    @foreach(['figure' => 'Figure', 'diagram' => 'Diagram', 'chart' => 'Chart', 'photo' => 'Photo', 'map' => 'Map', 'table_image' => 'Table Image', 'equation_image' => 'Equation Image', 'other' => 'Other'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('visual_type', $visual->visual_type) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Pedagogical role</label>
                                <select name="pedagogical_role"
                                        class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                                    <option value="">Select role</option>
                                    @foreach([
                                        'core_explanation' => 'Core explanation',
                                        'supporting_example' => 'Supporting example',
                                        'activity_prompt' => 'Activity prompt',
                                        'assessment_figure' => 'Assessment figure',
                                        'decoration' => 'Decoration',
                                        'reference' => 'Reference'
                                    ] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('pedagogical_role', $visual->pedagogical_role) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Importance level</label>
                                <select name="importance_level"
                                        class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                                    @foreach(['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'critical' => 'Critical'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('importance_level', $visual->importance_level) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Page start</label>
                                <input type="number"
                                       name="page_start"
                                       min="1"
                                       value="{{ old('page_start', $visual->page_start) }}"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Page end</label>
                                <input type="number"
                                       name="page_end"
                                       min="1"
                                       value="{{ old('page_end', $visual->page_end) }}"
                                       class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Caption</label>
                                <textarea name="caption_text"
                                          rows="3"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">{{ old('caption_text', $visual->caption_text) }}</textarea>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Alt text</label>
                                <textarea name="alt_text"
                                          rows="3"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">{{ old('alt_text', $visual->alt_text) }}</textarea>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">OCR text</label>
                                <textarea name="ocr_text"
                                          rows="3"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">{{ old('ocr_text', $visual->ocr_text) }}</textarea>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Reviewed summary</label>
                                <textarea name="reviewed_summary"
                                          rows="4"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">{{ old('reviewed_summary', $visual->reviewed_summary) }}</textarea>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Embedding text</label>
                                <textarea name="embedding_text"
                                          rows="5"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">{{ old('embedding_text', $visual->embedding_text) }}</textarea>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Link to chunks</label>
                                <select name="chunk_ids[]"
                                        multiple
                                        size="10"
                                        class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">
                                    @foreach($availableChunks as $chunk)
                                        <option value="{{ $chunk->id }}"
                                            @selected($visual->chunks->pluck('id')->contains($chunk->id))>
                                            #{{ $chunk->id }} · p{{ $chunk->page_start }}–{{ $chunk->page_end }} · {{ \Illuminate\Support\Str::limit($chunk->heading ?: $chunk->text, 100) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="lg:col-span-3">
                                <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                                    <label class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                        <input type="checkbox"
                                               name="contains_labels"
                                               value="1"
                                               class="rounded border-slate-300"
                                               @checked(old('contains_labels', $visual->contains_labels))>
                                        Contains labels
                                    </label>

                                    <label class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                        <input type="checkbox"
                                               name="contains_text_in_image"
                                               value="1"
                                               class="rounded border-slate-300"
                                               @checked(old('contains_text_in_image', $visual->contains_text_in_image))>
                                        Contains text in image
                                    </label>

                                    <label class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                        <input type="checkbox"
                                               name="is_decorative"
                                               value="1"
                                               class="rounded border-slate-300"
                                               @checked(old('is_decorative', $visual->is_decorative))>
                                        Decorative only
                                    </label>
                                </div>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="text-sm font-semibold text-slate-800">Review notes</label>
                                <textarea name="review_notes"
                                          rows="3"
                                          class="mt-2 w-full rounded-2xl border-slate-300 focus:border-slate-900 focus:ring-slate-900">{{ old('review_notes', data_get($visual->metadata, 'review_notes')) }}</textarea>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit"
                                    class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-800">
                                Save visual review
                            </button>
                        </div>
                    </form>
                    <div class="border-t border-slate-200 px-6 py-5">
                    <div class="flex flex-wrap gap-3">
                        <form method="POST" action="{{ route('ai.docs.visuals.approve', ['doc' => $doc->id, 'visual' => $visual->id]) }}">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700 hover:bg-emerald-100">
                                Approve visual
                            </button>
                        </form>

                        <form method="POST" action="{{ route('ai.docs.visuals.deactivate', ['doc' => $doc->id, 'visual' => $visual->id]) }}">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700 hover:bg-rose-100">
                                Deactivate
                            </button>
                        </form>

                        <form method="POST" action="{{ route('ai.docs.visuals.reactivate', ['doc' => $doc->id, 'visual' => $visual->id]) }}">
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
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Details</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Visual metadata snapshot</h2>
                    </div>

                    <dl class="divide-y divide-slate-200">
                        <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-2">
                            <dt class="text-sm font-semibold text-slate-700">Document</dt>
                            <dd class="text-sm text-slate-600">{{ $doc->title }}</dd>
                        </div>
                        <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-2">
                            <dt class="text-sm font-semibold text-slate-700">Visual index</dt>
                            <dd class="text-sm text-slate-600">{{ $visual->visual_index }}</dd>
                        </div>
                        <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-2">
                            <dt class="text-sm font-semibold text-slate-700">Source origin</dt>
                            <dd class="text-sm text-slate-600">{{ $visual->source_origin ?: '—' }}</dd>
                        </div>
                        <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-2">
                            <dt class="text-sm font-semibold text-slate-700">Manual?</dt>
                            <dd class="text-sm text-slate-600">{{ $visual->is_manual ? 'Yes' : 'No' }}</dd>
                        </div>
                        <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-2">
                            <dt class="text-sm font-semibold text-slate-700">Reviewed at</dt>
                            <dd class="text-sm text-slate-600">{{ $visual->reviewed_at ?: '—' }}</dd>
                        </div>
                        <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-2">
                            <dt class="text-sm font-semibold text-slate-700">Last replaced at</dt>
                            <dd class="text-sm text-slate-600">{{ $visual->last_replaced_at ?: '—' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>