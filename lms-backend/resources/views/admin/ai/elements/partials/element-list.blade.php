<div x-data="{ activeElement: null }" class="rounded-3xl border border-slate-200 bg-white shadow-sm overflow-hidden">
    <div class="flex flex-col gap-3 border-b border-slate-200 px-6 py-5 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Structured elements</h2>
            <p class="mt-1 text-sm text-slate-500">
                Inspect and edit headings, paragraphs, questions, captions, figures, tables, notes, and examples.
            </p>
        </div>

        <div class="text-sm text-slate-500">
            Showing <span class="font-semibold text-slate-700">{{ $elements->count() }}</span> items on this page
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-5 py-3 text-left font-semibold">#</th>
                    <th class="px-5 py-3 text-left font-semibold">Page</th>
                    <th class="px-5 py-3 text-left font-semibold">Type</th>
                    <th class="px-5 py-3 text-left font-semibold">Title / Text</th>
                    <th class="px-5 py-3 text-left font-semibold">Hierarchy</th>
                    <th class="px-5 py-3 text-left font-semibold">Flags</th>
                    <th class="px-5 py-3 text-left font-semibold">Status</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-200">
                @forelse($elements as $element)
                    @php
                        $status = $element->status ?? 'detected';

                        $statusBadge = match ($status) {
                            'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'reviewed' => 'bg-blue-50 text-blue-700 border-blue-200',
                            'inactive' => 'bg-rose-50 text-rose-700 border-rose-200',
                            default => 'bg-gray-50 text-gray-700 border-gray-200',
                        };

                        $displayText = $element->title ?: $element->text ?: '—';
                        $preview = \Illuminate\Support\Str::limit(trim($displayText), 120);
                    @endphp

                    <tr class="cursor-pointer hover:bg-slate-50"
                        @click="activeElement = activeElement === {{ $element->id }} ? null : {{ $element->id }}">
                        <td class="px-5 py-3 text-slate-500">{{ $element->element_index }}</td>
                        <td class="px-5 py-3 text-slate-700">{{ $element->page_number }}</td>
                        <td class="px-5 py-3">
                            <span class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs font-semibold text-slate-700">
                                {{ $element->element_type }}
                            </span>
                        </td>
                        <td class="px-5 py-3 font-medium text-slate-900">{{ $preview }}</td>
                        <td class="px-5 py-3 text-slate-700">
                            {{ \Illuminate\Support\Str::limit($element->hierarchy_path ?: '—', 60) }}
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex flex-wrap gap-1.5">
                                @if($element->is_structural)
                                    <span class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                                        structural
                                    </span>
                                @endif

                                @if($element->is_instructional)
                                    <span class="rounded-lg border border-blue-200 bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-blue-700">
                                        instructional
                                    </span>
                                @endif

                                @if($element->is_assessment_content)
                                    <span class="rounded-lg border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700">
                                        assessment
                                    </span>
                                @endif

                                @if($element->heading_level)
                                    <span class="rounded-lg border border-purple-200 bg-purple-50 px-2 py-0.5 text-[11px] font-semibold text-purple-700">
                                        h{{ $element->heading_level }}
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="px-5 py-3">
                            <span class="inline-flex items-center rounded-lg border px-2 py-1 text-xs font-semibold {{ $statusBadge }}">
                                {{ $status }}
                            </span>
                        </td>
                    </tr>

                    <tr x-show="activeElement === {{ $element->id }}" x-cloak>
                        <td colspan="7" class="bg-slate-50 px-5 py-5">
                            <div class="grid grid-cols-1 gap-6 2xl:grid-cols-12">
                                <div class="2xl:col-span-7 rounded-3xl border border-slate-200 bg-white shadow-sm">
                                    <div class="border-b border-slate-200 px-5 py-4">
                                        <h3 class="font-semibold text-slate-900">Edit element</h3>
                                    </div>

                                    <form method="POST" action="{{ route('ai.docs.elements.update', ['doc' => $doc->id, 'element' => $element->id]) }}" class="space-y-4 p-5">
                                        @csrf
                                        @method('PATCH')

                                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                            <div>
                                                <label class="mb-2 block text-sm font-semibold text-slate-800">Element type</label>
                                                <select name="element_type"
                                                        class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white">
                                                    @foreach(['heading','subheading','paragraph','list','list_item','table','figure','caption','equation','activity','question','answer','note','callout','example'] as $type)
                                                        <option value="{{ $type }}" @selected($element->element_type === $type)>{{ $type }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div>
                                                <label class="mb-2 block text-sm font-semibold text-slate-800">Page number</label>
                                                <input name="page_number"
                                                       type="number"
                                                       min="1"
                                                       value="{{ $element->page_number }}"
                                                       class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white">
                                            </div>

                                            <div>
                                                <label class="mb-2 block text-sm font-semibold text-slate-800">Heading level</label>
                                                <input name="heading_level"
                                                       type="number"
                                                       min="1"
                                                       max="10"
                                                       value="{{ $element->heading_level }}"
                                                       class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                                                       placeholder="Optional">
                                            </div>
                                        </div>

                                        <div>
                                            <label class="mb-2 block text-sm font-semibold text-slate-800">Title</label>
                                            <input name="title"
                                                   value="{{ $element->title }}"
                                                   class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                                                   placeholder="Optional title">
                                        </div>

                                        <div>
                                            <label class="mb-2 block text-sm font-semibold text-slate-800">Text</label>
                                            <textarea name="text" rows="8"
                                                      class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                                                      placeholder="Element text...">{{ $element->text }}</textarea>
                                        </div>

                                        <div>
                                            <label class="mb-2 block text-sm font-semibold text-slate-800">Normalized text</label>
                                            <textarea name="normalized_text" rows="5"
                                                      class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                                                      placeholder="Normalized text...">{{ $element->normalized_text }}</textarea>
                                        </div>

                                        <div>
                                            <label class="mb-2 block text-sm font-semibold text-slate-800">Hierarchy path</label>
                                            <input name="hierarchy_path"
                                                   value="{{ $element->hierarchy_path }}"
                                                   class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                                                   placeholder="Unit 2 > Chapter 3 > Section 3.2">
                                        </div>

                                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                            <label class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                                <input type="hidden" name="is_structural" value="0">
                                                <input type="checkbox" name="is_structural" value="1" @checked($element->is_structural) class="rounded border-slate-300 text-slate-900 focus:ring-slate-500">
                                                <span>Structural</span>
                                            </label>

                                            <label class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                                <input type="hidden" name="is_instructional" value="0">
                                                <input type="checkbox" name="is_instructional" value="1" @checked($element->is_instructional) class="rounded border-slate-300 text-slate-900 focus:ring-slate-500">
                                                <span>Instructional</span>
                                            </label>

                                            <label class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                                <input type="hidden" name="is_assessment_content" value="0">
                                                <input type="checkbox" name="is_assessment_content" value="1" @checked($element->is_assessment_content) class="rounded border-slate-300 text-slate-900 focus:ring-slate-500">
                                                <span>Assessment</span>
                                            </label>
                                        </div>

                                        <div>
                                            <label class="mb-2 block text-sm font-semibold text-slate-800">Review notes</label>
                                            <textarea name="review_notes" rows="3"
                                                      class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-500 focus:bg-white"
                                                      placeholder="Optional review notes...">{{ data_get($element->metadata, 'review_notes') }}</textarea>
                                        </div>

                                        <div class="flex flex-wrap gap-2">
                                            <button type="submit"
                                                    class="inline-flex items-center rounded-2xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-slate-800">
                                                Save changes
                                            </button>
                                        </div>
                                    </form>
                                </div>

                                <div class="2xl:col-span-5 space-y-6">
                                    <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                                        <div class="border-b border-slate-200 px-5 py-4">
                                            <h3 class="font-semibold text-slate-900">Quick actions</h3>
                                        </div>

                                        <div class="space-y-3 p-5">
                                            <form method="POST" action="{{ route('ai.docs.elements.approve', ['doc' => $doc->id, 'element' => $element->id]) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="w-full inline-flex justify-center rounded-2xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700">
                                                    Approve element
                                                </button>
                                            </form>

                                            @if($element->status !== 'inactive')
                                                <form method="POST" action="{{ route('ai.docs.elements.deactivate', ['doc' => $doc->id, 'element' => $element->id]) }}">
                                                    @csrf
                                                    <button type="submit"
                                                            class="w-full inline-flex justify-center rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700 hover:bg-rose-100">
                                                        Deactivate element
                                                    </button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('ai.docs.elements.reactivate', ['doc' => $doc->id, 'element' => $element->id]) }}">
                                                    @csrf
                                                    <button type="submit"
                                                            class="w-full inline-flex justify-center rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm font-semibold text-blue-700 hover:bg-blue-100">
                                                        Reactivate element
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                                        <div class="border-b border-slate-200 px-5 py-4">
                                            <h3 class="font-semibold text-slate-900">Element metadata</h3>
                                        </div>

                                        <div class="space-y-3 p-5 text-sm">
                                            <div class="flex items-center justify-between gap-3">
                                                <div class="text-slate-500">Element ID</div>
                                                <div class="font-medium text-slate-900">{{ $element->id }}</div>
                                            </div>

                                            <div class="flex items-center justify-between gap-3">
                                                <div class="text-slate-500">Element index</div>
                                                <div class="font-medium text-slate-900">{{ $element->element_index }}</div>
                                            </div>

                                            <div class="flex items-center justify-between gap-3">
                                                <div class="text-slate-500">Parent element</div>
                                                <div class="font-medium text-slate-900">{{ $element->parent_element_id ?? '—' }}</div>
                                            </div>

                                            <div class="flex items-center justify-between gap-3">
                                                <div class="text-slate-500">Page number</div>
                                                <div class="font-medium text-slate-900">{{ $element->page_number }}</div>
                                            </div>

                                            <div class="flex items-center justify-between gap-3">
                                                <div class="text-slate-500">Reading order</div>
                                                <div class="font-medium text-slate-900">{{ $element->reading_order }}</div>
                                            </div>

                                            <div class="flex items-center justify-between gap-3">
                                                <div class="text-slate-500">Reviewed at</div>
                                                <div class="font-medium text-slate-900">{{ optional($element->reviewed_at)->format('Y-m-d H:i') ?: '—' }}</div>
                                            </div>

                                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                                <div class="mb-2 text-xs font-semibold uppercase tracking-[0.16em] text-slate-400">Bounding box</div>
                                                <pre class="overflow-auto text-xs text-slate-700">{{ json_encode($element->bbox, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                            </div>

                                            <details class="pt-2">
                                                <summary class="cursor-pointer text-xs font-semibold text-slate-700">Raw metadata JSON</summary>
                                                <pre class="mt-3 overflow-auto rounded-2xl border border-slate-200 bg-slate-50 p-4 text-xs">{{ json_encode($element->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                            </details>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-sm text-slate-500">
                            No elements available yet. Run ingestion first.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>