@php
    $title = "AI Content Sets";

    $totalSets = $sets->total();
    $visibleSets = $sets->count();

    $activeCount = $sets->getCollection()->where('status', 'active')->count();
    $archivedCount = $sets->getCollection()->where('status', 'archived')->count();

    $readyCount = $sets->getCollection()->filter(function ($set) {
        $items = $set->items_count ?? 0;
        $docs = $set->documents_count ?? 0;
        return ($items > 0 || $docs > 0);
    })->count();
@endphp

<x-admin-layout :title="$title" header="AI Content Sets">
    <div class="mx-auto max-w-[1600px] space-y-6">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">
                    Retrieval collections
                </div>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">
                    AI Content Sets
                </h1>
                <p class="mt-2 max-w-4xl text-sm leading-6 text-slate-600">
                    Group syllabus, textbooks, teacher guides, and past papers into one retrieval scope.
                    These sets define the document collections the generation layer can search together.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('ai.sets.create') }}"
                   class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-800">
                    + Create content set
                </a>
            </div>
        </div>

        @if(session('status'))
            <div class="rounded-2xl border border-slate-200 bg-white px-5 py-4 text-sm text-slate-700 shadow-sm">
                {{ session('status') }}
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Content sets</div>
                <div class="mt-3 text-3xl font-semibold text-slate-900">{{ $totalSets }}</div>
                <div class="mt-1 text-sm text-slate-500">Total collections</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Active</div>
                <div class="mt-3 text-3xl font-semibold text-emerald-700">{{ $activeCount }}</div>
                <div class="mt-1 text-sm text-slate-500">Ready for ongoing use</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Archived</div>
                <div class="mt-3 text-3xl font-semibold text-slate-700">{{ $archivedCount }}</div>
                <div class="mt-1 text-sm text-slate-500">Inactive collections</div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Visible on this page</div>
                <div class="mt-3 text-3xl font-semibold text-slate-900">{{ $visibleSets }}</div>
                <div class="mt-1 text-sm text-slate-500">Current paginated result set</div>
            </div>
        </div>

        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-slate-200 px-6 py-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Content set library</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Showing <span class="font-semibold text-slate-700">{{ $visibleSets }}</span> of
                        <span class="font-semibold text-slate-700">{{ $totalSets }}</span> content sets
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-6 py-3 text-left font-semibold">Set</th>
                            <th class="px-6 py-3 text-left font-semibold">Status</th>
                            <th class="px-6 py-3 text-right font-semibold">Docs</th>
                            <th class="px-6 py-3 text-right font-semibold">Linked docs</th>
                            <th class="px-6 py-3 text-left font-semibold">Context</th>
                            <th class="px-6 py-3 text-left font-semibold">Created</th>
                            <th class="px-6 py-3 text-left font-semibold">Action</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-200">
                        @forelse($sets as $s)
                            @php
                                $status = $s->status ?? 'active';
                                $badge = match ($status) {
                                    'active' => 'bg-green-50 text-green-700 border-green-200',
                                    'archived' => 'bg-gray-50 text-gray-700 border-gray-200',
                                    default => 'bg-gray-50 text-gray-700 border-gray-200',
                                };

                                $m = $s->metadata ?? [];
                            @endphp

                            <tr class="hover:bg-slate-50">
                                <td class="px-6 py-4 align-top">
                                    <div class="min-w-[280px]">
                                        <div class="font-semibold text-slate-900">
                                            <a class="hover:underline" href="{{ route('ai.sets.show', $s->id) }}">
                                                #{{ $s->id }} — {{ $s->title }}
                                            </a>
                                        </div>

                                        <div class="mt-2 flex flex-wrap gap-1.5">
                                            @if($m['grade_level'] ?? null)
                                                <span class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                                                    grade {{ $m['grade_level'] }}
                                                </span>
                                            @endif

                                            @if($m['subject'] ?? null)
                                                <span class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                                                    {{ $m['subject'] }}
                                                </span>
                                            @endif

                                            @if($m['country_code'] ?? null)
                                                <span class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                                                    {{ $m['country_code'] }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td class="px-6 py-4 align-top">
                                    <span class="inline-flex items-center rounded-xl border px-2.5 py-1 text-xs font-semibold {{ $badge }}">
                                        {{ $status }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-right align-top font-semibold text-slate-900">
                                    {{ $s->items_count ?? 0 }}
                                </td>

                                <td class="px-6 py-4 text-right align-top font-semibold text-slate-900">
                                    {{ $s->documents_count ?? 0 }}
                                </td>

                                <td class="px-6 py-4 align-top text-slate-700">
                                    <div class="max-w-[280px] text-xs leading-5 text-slate-500">
                                        grade={{ $m['grade_level'] ?? '—' }} ·
                                        subject={{ $m['subject'] ?? '—' }} ·
                                        country={{ $m['country_code'] ?? '—' }}
                                    </div>
                                </td>

                                <td class="px-6 py-4 align-top text-slate-700">
                                    <div>{{ optional($s->created_at)->format('Y-m-d') }}</div>
                                    <div class="text-xs text-slate-500">{{ optional($s->created_at)->format('H:i') }}</div>
                                </td>

                                <td class="px-6 py-4 align-top">
                                    <a href="{{ route('ai.sets.show', $s->id) }}"
                                       class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                                        Open
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center">
                                    <div class="mx-auto max-w-md">
                                        <div class="text-lg font-semibold text-slate-900">No content sets yet</div>
                                        <p class="mt-2 text-sm leading-6 text-slate-500">
                                            Create your first content set to group syllabuses, textbooks, and past papers into one retrieval scope.
                                        </p>

                                        <div class="mt-5">
                                            <a href="{{ route('ai.sets.create') }}"
                                               class="inline-flex items-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-800">
                                                Create first content set
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 px-6 py-4">
                {{ $sets->links() }}
            </div>
        </div>
    </div>
</x-admin-layout>