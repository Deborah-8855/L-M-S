@php
    $title = 'Upload AI Source Document';
@endphp

<x-admin-layout :title="$title" header="Upload AI Source Document">
    <div class="mx-auto max-w-[1200px] space-y-6">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">
                    Source ingestion
                </div>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">
                    Upload AI Source Document
                </h1>
                <p class="mt-2 max-w-4xl text-sm leading-6 text-slate-600">
                    Upload a source file for ingestion into the AI review pipeline. You can upload PDF, DOC, or DOCX files.
                    Word documents may go through an extra conversion step so the review workspace can render a preview file.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('ai.docs.index') }}"
                   class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    ← Back to documents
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
            <div class="xl:col-span-8">
                <form method="POST"
                      action="{{ route('ai.docs.store') }}"
                      enctype="multipart/form-data"
                      class="space-y-6">
                    @csrf

                    <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                        <div class="border-b border-slate-200 px-6 py-5">
                            <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Document details</div>
                            <h2 class="mt-2 text-xl font-semibold text-slate-900">Primary metadata</h2>
                        </div>

                        <div class="grid grid-cols-1 gap-5 p-6 md:grid-cols-2">
                            <div>
                                <label class="text-sm font-semibold text-slate-800">Document type</label>
                                <select name="doc_type"
                                        class="mt-2 w-full rounded-2xl border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 focus:border-slate-500 focus:ring-slate-500">
                                    @foreach([
                                        'syllabus' => 'Syllabus',
                                        'textbook' => 'Textbook',
                                        'past_paper' => 'Past paper',
                                        'other' => 'Other',
                                    ] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('doc_type') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('doc_type')
                                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Title</label>
                                <input type="text"
                                       name="title"
                                       value="{{ old('title') }}"
                                       placeholder="Grade 8 Mathematics Student Book"
                                       class="mt-2 w-full rounded-2xl border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-500 focus:ring-slate-500">
                                @error('title')
                                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Language code</label>
                                <input type="text"
                                       name="language_code"
                                       value="{{ old('language_code') }}"
                                       placeholder="en"
                                       class="mt-2 w-full rounded-2xl border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-500 focus:ring-slate-500">
                                @error('language_code')
                                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Published year</label>
                                <input type="number"
                                       name="published_year"
                                       min="1900"
                                       max="2100"
                                       value="{{ old('published_year') }}"
                                       placeholder="2024"
                                       class="mt-2 w-full rounded-2xl border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-500 focus:ring-slate-500">
                                @error('published_year')
                                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                        <div class="border-b border-slate-200 px-6 py-5">
                            <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Academic metadata</div>
                            <h2 class="mt-2 text-xl font-semibold text-slate-900">Country, grade, and subject</h2>
                        </div>

                        <div class="grid grid-cols-1 gap-5 p-6 md:grid-cols-3">
                            <div>
                                <label class="text-sm font-semibold text-slate-800">Country code</label>
                                <input type="text"
                                       name="country_code"
                                       value="{{ old('country_code') }}"
                                       placeholder="ET"
                                       class="mt-2 w-full rounded-2xl border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-500 focus:ring-slate-500">
                                @error('country_code')
                                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Grade level</label>
                                <input type="number"
                                       name="grade_level"
                                       min="1"
                                       max="20"
                                       value="{{ old('grade_level') }}"
                                       placeholder="8"
                                       class="mt-2 w-full rounded-2xl border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-500 focus:ring-slate-500">
                                @error('grade_level')
                                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Subject</label>
                                <input type="text"
                                       name="subject"
                                       value="{{ old('subject') }}"
                                       placeholder="Mathematics"
                                       class="mt-2 w-full rounded-2xl border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-500 focus:ring-slate-500">
                                @error('subject')
                                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                        <div class="border-b border-slate-200 px-6 py-5">
                            <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Collection and upload</div>
                            <h2 class="mt-2 text-xl font-semibold text-slate-900">Attach and ingest</h2>
                        </div>

                        <div class="grid grid-cols-1 gap-5 p-6 md:grid-cols-2">
                            <div>
                                <label class="text-sm font-semibold text-slate-800">Content set</label>
                                <select name="content_set_id"
                                        class="mt-2 w-full rounded-2xl border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 focus:border-slate-500 focus:ring-slate-500">
                                    <option value="">No content set</option>
                                    @foreach($sets as $set)
                                        <option value="{{ $set->id }}" @selected((string) old('content_set_id') === (string) $set->id)>
                                            #{{ $set->id }} · {{ $set->title }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('content_set_id')
                                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-slate-800">Role inside set</label>
                                <input type="text"
                                       name="role"
                                       value="{{ old('role') }}"
                                       placeholder="textbook"
                                       class="mt-2 w-full rounded-2xl border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-500 focus:ring-slate-500">
                                @error('role')
                                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="md:col-span-2">
                                <label class="text-sm font-semibold text-slate-800">Source file</label>
                                <input type="file"
                                       name="file"
                                       accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                                       required
                                       class="mt-2 block w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 file:mr-4 file:rounded-xl file:border-0 file:bg-slate-900 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-white hover:file:bg-slate-800">
                                <p class="mt-2 text-xs leading-5 text-slate-500">
                                    Accepted formats: PDF, DOC, DOCX. Maximum size: 200 MB.
                                    Word documents may generate a rendered preview after conversion for review.
                                </p>
                                @error('file')
                                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="md:col-span-2">
                                <label class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                                    <input type="checkbox"
                                           name="auto_enqueue"
                                           value="1"
                                           @checked(old('auto_enqueue'))
                                           class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-500">
                                    <span>
                                        <span class="block text-sm font-semibold text-slate-800">Auto-enqueue after upload</span>
                                        <span class="block text-xs text-slate-500">
                                            Recommended for the normal ingestion flow. The worker will process the uploaded file immediately after save.
                                        </span>
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <button type="submit"
                                class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-800">
                            Upload document
                        </button>

                        <a href="{{ route('ai.docs.index') }}"
                           class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>

            <div class="xl:col-span-4 space-y-6">
                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Upload notes</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">What happens next</h2>
                    </div>

                    <div class="space-y-4 p-6 text-sm leading-6 text-slate-600">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                            <div class="font-semibold text-slate-900">1. File storage</div>
                            <p class="mt-1">
                                The original file is stored in object storage and a source document record is created.
                            </p>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                            <div class="font-semibold text-slate-900">2. Ingestion</div>
                            <p class="mt-1">
                                PDF files can go directly into extraction. DOC and DOCX files may go through conversion and preview generation first.
                            </p>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                            <div class="font-semibold text-slate-900">3. Review workspace</div>
                            <p class="mt-1">
                                After extraction, you can review chunks, visuals, tables, and add missing manual items before retrieval is approved.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-5">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Supported sources</div>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">Typical document types</h2>
                    </div>

                    <div class="p-6">
                        <div class="flex flex-wrap gap-2">
                            @foreach(['Syllabus', 'Textbook', 'Past paper', 'Teacher guide', 'Worksheet', 'Other source'] as $label)
                                <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-sm font-medium text-slate-700 ring-1 ring-inset ring-slate-200">
                                    {{ $label }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>