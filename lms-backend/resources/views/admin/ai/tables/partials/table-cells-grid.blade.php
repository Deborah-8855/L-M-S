<div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-200 px-6 py-5">
        <h2 class="text-lg font-semibold text-slate-900">Table cells grid</h2>
        <p class="mt-1 text-sm text-slate-500">
            Review and correct cell values, header flags, and spans. Saving here rebuilds the table text representation.
        </p>
    </div>

    @if($table->cells->isEmpty())
        <div class="p-6">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-500">
                No structured cells were extracted for this table yet.
            </div>
        </div>
    @else
        <form method="POST" action="{{ route('ai.docs.tables.cells.update', ['doc' => $doc->id, 'table' => $table->id]) }}" class="space-y-5 p-6">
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
                            <th class="px-4 py-3 text-center font-semibold">Header</th>
                            <th class="px-4 py-3 text-center font-semibold">Row span</th>
                            <th class="px-4 py-3 text-center font-semibold">Col span</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach($table->cells as $i => $cell)
                            <tr class="align-top">
                                <td class="px-4 py-4 text-slate-700">
                                    {{ $cell->row_index }}
                                    <input type="hidden" name="cells[{{ $i }}][id]" value="{{ $cell->id }}">
                                </td>

                                <td class="px-4 py-4 text-slate-700">
                                    {{ $cell->col_index }}
                                </td>

                                <td class="px-4 py-4">
                                    <textarea
                                        name="cells[{{ $i }}][text]"
                                        rows="3"
                                        class="w-full min-w-[220px] rounded-2xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-slate-500 focus:bg-white"
                                        placeholder="Cell text"
                                    >{{ old("cells.$i.text", $cell->text) }}</textarea>
                                </td>

                                <td class="px-4 py-4">
                                    <textarea
                                        name="cells[{{ $i }}][normalized_text]"
                                        rows="3"
                                        class="w-full min-w-[220px] rounded-2xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-slate-500 focus:bg-white"
                                        placeholder="Normalized cell text"
                                    >{{ old("cells.$i.normalized_text", $cell->normalized_text) }}</textarea>
                                </td>

                                <td class="px-4 py-4 text-center">
                                    <input type="hidden" name="cells[{{ $i }}][is_header]" value="0">
                                    <input
                                        type="checkbox"
                                        name="cells[{{ $i }}][is_header]"
                                        value="1"
                                        @checked(old("cells.$i.is_header", $cell->is_header))
                                        class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-500"
                                    >
                                </td>

                                <td class="px-4 py-4 text-center">
                                    <input
                                        type="number"
                                        min="1"
                                        max="100"
                                        name="cells[{{ $i }}][row_span]"
                                        value="{{ old("cells.$i.row_span", $cell->row_span) }}"
                                        class="w-24 rounded-2xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-center outline-none focus:border-slate-500 focus:bg-white"
                                    >
                                </td>

                                <td class="px-4 py-4 text-center">
                                    <input
                                        type="number"
                                        min="1"
                                        max="100"
                                        name="cells[{{ $i }}][col_span]"
                                        value="{{ old("cells.$i.col_span", $cell->col_span) }}"
                                        class="w-24 rounded-2xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-center outline-none focus:border-slate-500 focus:bg-white"
                                    >
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @error('cells')
                <p class="text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror

            <div class="flex flex-wrap gap-2">
                <button type="submit"
                        class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-800">
                    Save cell changes
                </button>
            </div>
        </form>
    @endif
</div>