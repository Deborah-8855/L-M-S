<div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-200 px-6 py-5">
        <h2 class="text-lg font-semibold text-slate-900">Visual editor</h2>
        <p class="mt-1 text-sm text-slate-500">
            Edit the visual metadata, reviewed summary, OCR text, and retrieval text used downstream.
        </p>
    </div>

    <form method="POST" action="{{ route('ai.docs.visuals.update', ['doc' => $doc->id, 'visual' => $visual->id]) }}" class="space-y-5 p-6">
        @csrf
        @method('PATCH')

        <div>
            <label class="mb-2 block text-sm font-semibold text-slate-800">Title</label>
            <input
                name="title"
                value="{{ old('title', $visual->title) }}"
                class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                placeholder="Optional visual title"
            >
            @error('title')
                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="mb-2 block text-sm font-semibold text-slate-800">Caption text</label>
            <textarea
                name="caption_text"
                rows="3"
                class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                placeholder="Figure caption..."
            >{{ old('caption_text', $visual->caption_text) }}</textarea>
            @error('caption_text')
                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="mb-2 block text-sm font-semibold text-slate-800">Alt text</label>
            <textarea
                name="alt_text"
                rows="3"
                class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                placeholder="Short description of the visual..."
            >{{ old('alt_text', $visual->alt_text) }}</textarea>
            @error('alt_text')
                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-5">
            <div>
                <label class="mb-2 block text-sm font-semibold text-slate-800">Page start</label>
                <input
                    name="page_start"
                    type="number"
                    min="1"
                    value="{{ old('page_start', $visual->page_start) }}"
                    class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                >
                @error('page_start')
                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-slate-800">Page end</label>
                <input
                    name="page_end"
                    type="number"
                    min="1"
                    value="{{ old('page_end', $visual->page_end) }}"
                    class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                >
                @error('page_end')
                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-slate-800">Visual type</label>
                <select
                    name="visual_type"
                    class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                >
                    @foreach(['figure','diagram','chart','photo','map','table_image','equation_image','other'] as $type)
                        <option value="{{ $type }}" @selected(old('visual_type', $visual->visual_type) === $type)>{{ $type }}</option>
                    @endforeach
                </select>
                @error('visual_type')
                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-slate-800">Pedagogical role</label>
                <select
                    name="pedagogical_role"
                    class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                >
                    <option value="">-- Select --</option>
                    @foreach(['core_explanation','supporting_example','activity_prompt','assessment_figure','decoration','reference'] as $role)
                        <option value="{{ $role }}" @selected(old('pedagogical_role', $visual->pedagogical_role) === $role)>{{ $role }}</option>
                    @endforeach
                </select>
                @error('pedagogical_role')
                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-slate-800">Importance level</label>
                <select
                    name="importance_level"
                    class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                >
                    @foreach(['low','medium','high','critical'] as $level)
                        <option value="{{ $level }}" @selected(old('importance_level', $visual->importance_level) === $level)>{{ $level }}</option>
                    @endforeach
                </select>
                @error('importance_level')
                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <label class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                <input type="hidden" name="contains_labels" value="0">
                <input
                    type="checkbox"
                    name="contains_labels"
                    value="1"
                    @checked(old('contains_labels', $visual->contains_labels))
                    class="rounded border-slate-300 text-slate-900 focus:ring-slate-500"
                >
                <span>Contains labels</span>
            </label>

            <label class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                <input type="hidden" name="contains_text_in_image" value="0">
                <input
                    type="checkbox"
                    name="contains_text_in_image"
                    value="1"
                    @checked(old('contains_text_in_image', $visual->contains_text_in_image))
                    class="rounded border-slate-300 text-slate-900 focus:ring-slate-500"
                >
                <span>Contains text in image</span>
            </label>

            <label class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                <input type="hidden" name="is_decorative" value="0">
                <input
                    type="checkbox"
                    name="is_decorative"
                    value="1"
                    @checked(old('is_decorative', $visual->is_decorative))
                    class="rounded border-slate-300 text-slate-900 focus:ring-slate-500"
                >
                <span>Decorative only</span>
            </label>
        </div>

        <div>
            <label class="mb-2 block text-sm font-semibold text-slate-800">OCR text</label>
            <textarea
                name="ocr_text"
                rows="6"
                class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                placeholder="Text extracted from inside the image..."
            >{{ old('ocr_text', $visual->ocr_text) }}</textarea>
            @error('ocr_text')
                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="mb-2 block text-sm font-semibold text-slate-800">Reviewed summary</label>
            <textarea
                name="reviewed_summary"
                rows="6"
                class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                placeholder="Human-reviewed explanation of the educational meaning of this visual..."
            >{{ old('reviewed_summary', $visual->reviewed_summary) }}</textarea>
            @error('reviewed_summary')
                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="mb-2 block text-sm font-semibold text-slate-800">Embedding text</label>
            <textarea
                name="embedding_text"
                rows="8"
                class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                placeholder="Optional curated embedding text. Leave empty to auto-build."
            >{{ old('embedding_text', $visual->embedding_text) }}</textarea>
            <p class="mt-2 text-xs text-slate-500">
                This is the final retrieval text the system can embed for this visual.
            </p>
            @error('embedding_text')
                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="mb-2 block text-sm font-semibold text-slate-800">Review notes</label>
            <textarea
                name="review_notes"
                rows="3"
                class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                placeholder="Optional review notes..."
            >{{ old('review_notes', data_get($visual->metadata, 'review_notes')) }}</textarea>
            @error('review_notes')
                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-wrap gap-2">
            <button type="submit"
                    class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-800">
                Save visual changes
            </button>
        </div>
    </form>
</div>