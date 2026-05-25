@php
    $title = 'Create Content Set';
@endphp

<x-admin-layout :title="$title" header="Create Content Set">
    <div class="mx-auto max-w-[1400px] space-y-6">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">
                    Retrieval collections
                </div>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">
                    Create Content Set
                </h1>
                <p class="mt-2 max-w-4xl text-sm leading-6 text-slate-600">
                    Create a retrieval collection for a grade, subject, or curriculum pack, then optionally upload PDF, DOC, or DOCX files into it right away.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('ai.sets.index') }}"
                   class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    ← Back to content sets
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

        <form method="POST" action="{{ route('ai.sets.store') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-6 py-5">
                    <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Set details</div>
                    <h2 class="mt-2 text-xl font-semibold text-slate-900">Collection metadata</h2>
                </div>

                <div class="grid grid-cols-1 gap-5 p-6 md:grid-cols-2 xl:grid-cols-4">
                    <div class="xl:col-span-2">
                        <label class="text-sm font-semibold text-slate-800">Title</label>
                        <input name="title"
                               value="{{ old('title') }}"
                               required
                               class="mt-2 w-full rounded-2xl border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-500 focus:ring-slate-500"
                               placeholder="ET Grade 8 Mathematics — Full Pack">
                        @error('title')
                            <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="text-sm font-semibold text-slate-800">Country code</label>
                        <input name="country_code"
                               value="{{ old('country_code') }}"
                               class="mt-2 w-full rounded-2xl border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-500 focus:ring-slate-500"
                               placeholder="ET">
                        @error('country_code')
                            <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="text-sm font-semibold text-slate-800">Grade level</label>
                        <input name="grade_level"
                               type="number"
                               min="1"
                               max="20"
                               value="{{ old('grade_level') }}"
                               class="mt-2 w-full rounded-2xl border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-500 focus:ring-slate-500"
                               placeholder="8">
                        @error('grade_level')
                            <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="xl:col-span-2">
                        <label class="text-sm font-semibold text-slate-800">Subject</label>
                        <input name="subject"
                               value="{{ old('subject') }}"
                               class="mt-2 w-full rounded-2xl border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-500 focus:ring-slate-500"
                               placeholder="Mathematics">
                        @error('subject')
                            <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="xl:col-span-2">
                        <label class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <input type="checkbox"
                                   name="auto_enqueue"
                                   value="1"
                                   @checked(old('auto_enqueue'))
                                   class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-500">
                            <span>
                                <span class="block text-sm font-semibold text-slate-800">Auto-enqueue ingestion after upload</span>
                                <span class="block text-xs text-slate-500">
                                    Recommended when uploading a full set of documents now.
                                </span>
                            </span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-6 py-5">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Optional upload</div>
                            <h2 class="mt-2 text-xl font-semibold text-slate-900">Add source documents now</h2>
                            <p class="mt-1 text-sm text-slate-600">
                                Add syllabuses, textbooks, past papers, and other sources now, or create the set first and attach files later.
                            </p>
                        </div>

                        <button type="button"
                                onclick="addRow()"
                                class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-800">
                            + Add document
                        </button>
                    </div>
                </div>

                <div class="p-6">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                        Accepted formats per document: PDF, DOC, DOCX. Word files may go through preview conversion before manual review.
                    </div>

                    <div id="rows" class="mt-5 space-y-4"></div>

                    <template id="row_tpl">
                        <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="grid grid-cols-1 gap-4 xl:grid-cols-6">
                                <div>
                                    <label class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">Type</label>
                                    <select class="mt-2 w-full rounded-2xl border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 focus:border-slate-500 focus:ring-slate-500">
                                        <option value="syllabus">Syllabus</option>
                                        <option value="textbook">Textbook</option>
                                        <option value="past_paper">Past Paper</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>

                                <div class="xl:col-span-2">
                                    <label class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">Title</label>
                                    <input class="mt-2 w-full rounded-2xl border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-500 focus:ring-slate-500"
                                           placeholder="Grade 8 Mathematics Student Book">
                                </div>

                                <div>
                                    <label class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">Role</label>
                                    <input class="mt-2 w-full rounded-2xl border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-500 focus:ring-slate-500"
                                           placeholder="textbook">
                                </div>

                                <div>
                                    <label class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">Language</label>
                                    <input class="mt-2 w-full rounded-2xl border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-500 focus:ring-slate-500"
                                           placeholder="en">
                                </div>

                                <div>
                                    <label class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">Published year</label>
                                    <input type="number"
                                           min="1900"
                                           max="2100"
                                           class="mt-2 w-full rounded-2xl border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-500 focus:ring-slate-500"
                                           placeholder="2024">
                                </div>

                                <div class="xl:col-span-6">
                                    <label class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">File</label>
                                    <input type="file"
                                           accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                                           class="mt-2 block w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 file:mr-4 file:rounded-xl file:border-0 file:bg-slate-900 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-white hover:file:bg-slate-800">
                                    <p class="mt-2 text-xs text-slate-500">
                                        PDF, DOC, or DOCX. Maximum size: 200 MB.
                                    </p>
                                </div>
                            </div>

                            <div class="mt-4 flex justify-end">
                                <button type="button"
                                        class="inline-flex items-center rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100"
                                        onclick="removeRow(this)">
                                    Remove
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit"
                        class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-800">
                    Create content set
                </button>

                <a href="{{ route('ai.sets.index') }}"
                   class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    Cancel
                </a>
            </div>
        </form>
    </div>

    <script>
        let idx = 0;

        function addRow() {
            const tpl = document.getElementById('row_tpl');
            const rows = document.getElementById('rows');
            const node = tpl.content.cloneNode(true);

            const wrapper = node.querySelector('div.rounded-3xl');
            const inputs = wrapper.querySelectorAll('input, select');

            inputs[0].setAttribute('name', `docs[${idx}][doc_type]`);
            inputs[1].setAttribute('name', `docs[${idx}][title]`);
            inputs[2].setAttribute('name', `docs[${idx}][role]`);
            inputs[3].setAttribute('name', `docs[${idx}][language_code]`);
            inputs[4].setAttribute('name', `docs[${idx}][published_year]`);
            inputs[5].setAttribute('name', `docs[${idx}][file]`);

            rows.appendChild(node);
            idx++;
        }

        function removeRow(btn) {
            const box = btn.closest('div.rounded-3xl');
            if (box) box.remove();
        }

        addRow();
    </script>
</x-admin-layout>