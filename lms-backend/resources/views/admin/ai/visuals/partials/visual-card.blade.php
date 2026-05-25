<div class="rounded-3xl border border-slate-200 bg-white shadow-sm overflow-hidden">
    <div class="border-b border-slate-200 px-6 py-5">
        <h2 class="text-lg font-semibold text-slate-900">Visual preview</h2>
        <p class="mt-1 text-sm text-slate-500">
            Detected image region, extracted metadata, and surrounding context.
        </p>
    </div>

    <div class="space-y-6 p-6">
        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-slate-50">
            @if($visual->storage_path)
                <img
                    src="{{ route('ai.docs.visuals.preview', ['doc' => $doc->id, 'visual' => $visual->id]) }}"
                    alt="{{ $visual->title ?: 'Visual preview' }}"
                    class="max-h-[520px] w-full object-contain bg-slate-100"
                >
            @else
                <div class="flex min-h-[320px] flex-col items-center justify-center gap-3 p-6 text-center">
                    <div class="text-sm font-medium text-slate-700">
                        No visual preview available.
                    </div>

                    <div class="max-w-2xl break-words text-xs text-slate-500">
                        This visual does not currently have a stored preview image.
                    </div>
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <div class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-400">Caption</div>
                <div class="mt-2 whitespace-pre-wrap text-sm leading-6 text-slate-700">
                    {{ $visual->caption_text ?: '—' }}
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <div class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-400">Alt text</div>
                <div class="mt-2 whitespace-pre-wrap text-sm leading-6 text-slate-700">
                    {{ $visual->alt_text ?: '—' }}
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
            <div class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-400">Reviewed summary</div>
            <div class="mt-2 whitespace-pre-wrap text-sm leading-6 text-slate-700">
                {{ $visual->reviewed_summary ?: '—' }}
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
            <div class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-400">OCR text</div>
            <div class="mt-2 whitespace-pre-wrap text-sm leading-6 text-slate-700">
                {{ $visual->ocr_text ?: '—' }}
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
            <div class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-400">Nearby text</div>
            <div class="mt-2 whitespace-pre-wrap text-sm leading-6 text-slate-700">
                {{ $visual->surrounding_text ?: '—' }}
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
            <div class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-400">Embedding text preview</div>
            <div class="mt-2 whitespace-pre-wrap text-sm leading-6 text-slate-700">
                {{ $visual->embedding_text ?: '—' }}
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <div class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-400">Bounding box</div>
                <pre class="mt-2 overflow-auto text-xs text-slate-700">{{ json_encode($visual->bbox, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <div class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-400">Flags</div>
                <div class="mt-2 space-y-2 text-sm text-slate-700">
                    <div>Contains labels: <span class="font-semibold">{{ $visual->contains_labels ? 'yes' : 'no' }}</span></div>
                    <div>Contains text in image: <span class="font-semibold">{{ $visual->contains_text_in_image ? 'yes' : 'no' }}</span></div>
                    <div>Decorative: <span class="font-semibold">{{ $visual->is_decorative ? 'yes' : 'no' }}</span></div>
                    <div>Needs re-embedding: <span class="font-semibold">{{ $visual->needs_reembedding ? 'yes' : 'no' }}</span></div>
                </div>
            </div>
        </div>
    </div>
</div>