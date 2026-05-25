@php
  $title = "Artifact #{$artifact->id}";
@endphp

<x-admin-layout :title="$title" header="Artifact">
  <div class="mb-5">
    <a href="{{ route('ai.generate.index') }}" class="text-sm font-medium text-gray-700 hover:text-gray-900">← Back to Generator</a>
  </div>

  <div class="rounded-2xl border bg-white shadow-sm p-6">
    <div class="flex items-start justify-between">
      <div>
        <div class="text-xs text-gray-500">Artifact</div>
        <h1 class="text-2xl font-semibold">#{{ $artifact->id }} — {{ $artifact->title }}</h1>
        <div class="text-sm text-gray-600 mt-1">
          type: <span class="font-semibold">{{ $artifact->artifact_type }}</span>
          · status: <span class="font-semibold">{{ $artifact->status }}</span>
        </div>
      </div>
    </div>

    @if($version)
      <div class="mt-6">
        <div class="text-sm font-semibold mb-2">Latest Version</div>
        <pre class="whitespace-pre-wrap text-sm bg-gray-50 border rounded-xl p-4 overflow-auto max-h-[600px]">{{ $version->output_text }}</pre>
      </div>

      <div class="mt-6">
        <div class="text-sm font-semibold mb-2">Citations ({{ $version->citations->count() }})</div>
        <div class="rounded-2xl border bg-white overflow-hidden">
          <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-gray-600">
              <tr>
                <th class="text-left font-semibold px-4 py-2.5">Chunk</th>
                <th class="text-left font-semibold px-4 py-2.5">Pages</th>
                <th class="text-left font-semibold px-4 py-2.5">Heading</th>
              </tr>
            </thead>
            <tbody class="divide-y">
              @foreach($version->citations as $c)
                <tr>
                  <td class="px-4 py-2.5 text-gray-700">{{ $c->chunk_id }}</td>
                  <td class="px-4 py-2.5 text-gray-700">{{ $c->page_start }}–{{ $c->page_end }}</td>
                  <td class="px-4 py-2.5 text-gray-700">{{ $c->metadata['heading'] ?? '—' }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    @else
      <div class="mt-6 text-sm text-gray-600">No versions found.</div>
    @endif
  </div>
</x-admin-layout>