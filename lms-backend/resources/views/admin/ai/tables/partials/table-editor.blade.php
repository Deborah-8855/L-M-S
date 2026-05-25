<div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-200 px-6 py-5">
        <h2 class="text-lg font-semibold text-slate-900">Table editor</h2>
        <p class="mt-1 text-sm text-slate-500">
            Edit the table metadata, reviewed summary, and retrieval text used downstream.
        </p>
    </div>

    <form method="POST" action="{{ route('ai.docs.tables.update', ['doc' => $doc->id, 'table' => $table->id]) }}" class="space-y-5 p-6">
        @csrf
        @method('PATCH')

        <div>
            <label class="mb-2 block text-sm font-semibold text-slate-800">Title</label>
            <input
                name="title"
                value="{{ old('title', $table->title) }}"
                class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                placeholder="Optional table title"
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
                placeholder="Table caption..."
            >{{ old('caption_text', $table->caption_text) }}</textarea>
            @error('caption_text')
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
                    value="{{ old('page_start', $table->page_start) }}"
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
                    value="{{ old('page_end', $table->page_end) }}"
                    class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                >
                @error('page_end')
                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-slate-800">Table type</label>
                <select
                    name="table_type"
                    class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                >
                    @foreach(['data_table','comparison_table','schedule','grading_scheme','formula_table','marking_scheme','other'] as $type)
                        <option value="{{ $type }}" @selected(old('table_type', $table->table_type) === $type)>{{ $type }}</option>
                    @endforeach
                </select>
                @error('table_type')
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
                    @foreach(['concept_explanation','worked_example','activity','assessment','summary','reference','teacher_note'] as $role)
                        <option value="{{ $role }}" @selected(old('pedagogical_role', $table->pedagogical_role) === $role)>{{ $role }}</option>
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
                        <option value="{{ $level }}" @selected(old('importance_level', $table->importance_level) === $level)>{{ $level }}</option>
                    @endforeach
                </select>
                @error('importance_level')
                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label class="mb-2 block text-sm font-semibold text-slate-800">Normalized text</label>
            <textarea
                name="normalized_text"
                rows="8"
                class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                placeholder="Normalized teacher-friendly representation of the table..."
            >{{ old('normalized_text', $table->normalized_text) }}</textarea>
            <p class="mt-2 text-xs text-slate-500">
                This should describe the table in a retrieval-friendly text form.
            </p>
            @error('normalized_text')
                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="mb-2 block text-sm font-semibold text-slate-800">Reviewed summary</label>
            <textarea
                name="reviewed_summary"
                rows="5"
                class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                placeholder="Human-reviewed explanation of what the table teaches..."
            >{{ old('reviewed_summary', $table->reviewed_summary) }}</textarea>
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
            >{{ old('embedding_text', $table->embedding_text) }}</textarea>
            <p class="mt-2 text-xs text-slate-500">
                This is the final retrieval text the system can embed for this table.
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
            >{{ old('review_notes', data_get($table->metadata, 'review_notes')) }}</textarea>
            @error('review_notes')
                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-wrap gap-2">
            <button type="submit"
                    class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-800">
                Save table changes
            </button>
        </div>
    </form>
</div>