@php
  $title = "AI Retrieval Tester";
  $modes = [
    'auto' => 'Auto (semantic → fallback keyword)',
    'semantic' => 'Semantic (embeddings/pgvector)',
    'keyword' => 'Keyword (ILIKE)',
  ];

  $scopeType = old('scope_type', $defaults['scope_type'] ?? 'content_set');
  $selectedSetId = old('content_set_id', $defaults['content_set_id'] ?? '');
  $selectedDocIds = old('document_ids', $defaults['document_ids'] ?? []);
  if (!is_array($selectedDocIds)) $selectedDocIds = [];

  $docTypeAllow = old('doc_type_allow', $defaults['doc_type_allow'] ?? []);
  if (!is_array($docTypeAllow)) $docTypeAllow = [];
@endphp

<x-admin-layout :title="$title" header="AI Retrieval Tester">
  <div class="flex items-start justify-between gap-4 mb-5">
    <div>
      <h1 class="text-2xl font-semibold">AI Retrieval Tester</h1>
      <p class="text-sm text-gray-600 mt-1">
        Test retrieval across a Content Set or selected documents using <code class="text-xs bg-gray-100 px-1.5 py-0.5 rounded">POST /generate</code>.
      </p>
    </div>

    <div class="flex items-center gap-2">
      <span class="inline-flex items-center rounded-lg border px-2 py-1 text-xs
        {{ $health ? 'bg-green-50 text-green-700 border-green-200' : 'bg-red-50 text-red-700 border-red-200' }}">
        Orchestrator: {{ $health ? 'healthy' : 'unreachable' }}
      </span>
      <a href="{{ route('ai.docs.index') }}"
         class="inline-flex items-center rounded-xl border px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
        Documents
      </a>
      <a href="{{ route('ai.sets.index') }}"
         class="inline-flex items-center rounded-xl border px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
        Content Sets
      </a>
    </div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form -->
    <div class="lg:col-span-1">
      <div class="rounded-2xl border bg-white shadow-sm p-6">
        <form method="POST" action="{{ route('ai.retrieval.run') }}" class="space-y-4">
          @csrf

          <div>
            <label class="text-sm font-semibold">Scope</label>
            <div class="mt-2 flex items-center gap-3">
              <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="radio" name="scope_type" value="content_set"
                       @if(old('scope_type', $scopeType) === 'content_set') checked @endif
                       class="rounded border-gray-300">
                Content Set
              </label>
              <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="radio" name="scope_type" value="documents"
                       @if(old('scope_type', $scopeType) === 'documents') checked @endif
                       class="rounded border-gray-300">
                Documents (ad-hoc)
              </label>
            </div>
          </div>

          <!-- Content sets -->
          <div id="scope_set">
            <label class="text-sm font-semibold">Select content set</label>
            <input id="set_search" type="text"
                   class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900"
                   placeholder="Search content sets">

            <select id="content_set_id" name="content_set_id"
                    class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900">
              <option value="">-- Choose content set --</option>
              @foreach($contentSets as $s)
                @php $m = $s->metadata ?? []; @endphp
                <option value="{{ $s->id }}"
                        data-label="{{ strtolower($s->title . ' ' . ($m['subject'] ?? '') . ' ' . ($m['grade_level'] ?? '') . ' ' . ($m['country_code'] ?? '')) }}"
                        @if((string)old('content_set_id', $selectedSetId) === (string)$s->id) selected @endif>
                  #{{ $s->id }} — {{ $s->title }}
                </option>
              @endforeach
            </select>
          </div>

          <!-- Documents multi-select -->
          <div id="scope_docs">
            <label class="text-sm font-semibold">Select documents</label>
            <input id="doc_search" type="text"
                   class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900"
                   placeholder="Search documents">

            <select id="document_ids" name="document_ids[]" multiple size="10"
                    class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900">
              @foreach($documents as $d)
                @php
                  $m = $d->metadata ?? [];
                  $label = "#{$d->id} — {$d->title} ({$d->doc_type}, {$d->status})";
                  $search = strtolower($d->title . ' ' . $d->doc_type . ' ' . ($m['subject'] ?? '') . ' ' . ($m['grade_level'] ?? '') . ' ' . ($m['country_code'] ?? ''));
                  $isSelected = in_array((string)$d->id, array_map('strval', $selectedDocIds), true);
                @endphp
                <option value="{{ $d->id }}" data-label="{{ $search }}" @if($isSelected) selected @endif>
                  {{ $label }}
                </option>
              @endforeach
            </select>
          </div>

          <div>
            <label class="text-sm font-semibold">Search mode</label>
            <select name="search_mode"
                    class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900">
              @foreach($modes as $k => $label)
                <option value="{{ $k }}" @if(old('search_mode', $defaults['search_mode'] ?? 'auto') === $k) selected @endif>
                  {{ $label }}
                </option>
              @endforeach
            </select>
          </div>

          <div>
            <label class="text-sm font-semibold">Query (optional)</label>
            <input name="query" value="{{ old('query', $defaults['query'] ?? '') }}"
                   class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900"
                   placeholder="e.g. assessment, objectives, grading">
            <p class="text-xs text-gray-500 mt-1">If empty, returns the first chunks by order.</p>
          </div>

          <div>
            <label class="text-sm font-semibold">Limit</label>
            <input name="limit" type="number" min="1" max="50"
                   value="{{ old('limit', $defaults['limit'] ?? 8) }}"
                   class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900">
          </div>

          <!-- Optional filters -->
          <div class="border-t pt-4 space-y-3">
            <div class="text-sm font-semibold">Optional filters</div>

            <div>
              <label class="text-sm font-semibold">Allowed doc types</label>
              <div class="mt-2 space-y-2 text-sm text-gray-700">
                @foreach(['syllabus'=>'Syllabus','textbook'=>'Textbook','past_paper'=>'Past Paper','other'=>'Other'] as $k=>$v)
                  <label class="inline-flex items-center gap-2">
                    <input type="checkbox" name="doc_type_allow[]" value="{{ $k }}" class="rounded border-gray-300"
                           @if(in_array($k, $docTypeAllow, true)) checked @endif>
                    {{ $v }}
                  </label>
                @endforeach
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
              <div>
                <label class="text-sm font-semibold">Country</label>
                <input name="country_code" value="{{ old('country_code', $defaults['country_code'] ?? '') }}"
                       class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900"
                       placeholder="ET">
              </div>
              <div>
                <label class="text-sm font-semibold">Grade</label>
                <input name="grade_level" value="{{ old('grade_level', $defaults['grade_level'] ?? '') }}"
                       class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900"
                       placeholder="5">
              </div>
              <div>
                <label class="text-sm font-semibold">Subject</label>
                <input name="subject" value="{{ old('subject', $defaults['subject'] ?? '') }}"
                       class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900"
                       placeholder="Mathematics">
              </div>
            </div>
          </div>

          <div class="pt-2 flex items-center gap-3">
            <button type="submit"
              class="inline-flex items-center rounded-xl bg-gray-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-gray-800">
              Run retrieval
            </button>
            <a href="{{ route('ai.retrieval.index') }}"
               class="inline-flex items-center rounded-xl border px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
              Reset
            </a>
          </div>
        </form>
      </div>

      @if($error)
        <div class="mt-4 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
          <div class="font-semibold mb-1">Error</div>
          <div class="text-xs whitespace-pre-wrap">{{ $error }}</div>
        </div>
      @endif
    </div>

    <!-- Results -->
    <div class="lg:col-span-2">
      <div class="rounded-2xl border bg-white shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b">
          <div class="font-semibold">Result</div>
          <div class="text-xs text-gray-500 mt-0.5">
            Scope + selected chunks + citations
            @if(!empty($result['mode_used']))
              · mode_used: <span class="font-semibold text-gray-800">{{ $result['mode_used'] }}</span>
            @endif
          </div>
        </div>

        @if(!$result)
          <div class="p-6 text-sm text-gray-600">Run retrieval to see results.</div>
        @else
          @php
            $scope = $result['scope'] ?? [];
            $docsUsed = $scope['documents'] ?? [];
            $chunks = $result['chunks'] ?? [];
            $cites = $result['citations'] ?? [];
          @endphp

          <div class="p-5 border-b bg-gray-50">
            <div class="text-sm font-semibold text-gray-900">
              Scope: {{ $scope['type'] ?? '—' }} · docs={{ is_array($docsUsed) ? count($docsUsed) : 0 }}
            </div>

            @if(!empty($docsUsed) && is_array($docsUsed))
              <details class="mt-3">
                <summary class="cursor-pointer text-xs font-semibold text-gray-700">Documents used</summary>
                <ul class="mt-2 space-y-1 text-xs text-gray-700">
                  @foreach($docsUsed as $d)
                    @php $m = $d['metadata'] ?? []; @endphp
                    <li>
                      <span class="font-semibold">#{{ $d['id'] }}</span> — {{ $d['title'] }}
                      <span class="text-gray-500">({{ $d['doc_type'] }}, grade={{ $m['grade_level'] ?? '—' }}, subject={{ $m['subject'] ?? '—' }})</span>
                    </li>
                  @endforeach
                </ul>
              </details>
            @endif
          </div>

          <div class="p-5">
            <div class="flex items-center justify-between mb-3">
              <div class="text-sm font-semibold">Chunks ({{ count($chunks) }})</div>
              <div class="text-xs text-gray-500">Click to expand</div>
            </div>

            <div class="space-y-3">
              @foreach($chunks as $ch)
                @php $cid = $ch['chunk_id']; @endphp
                <div class="rounded-2xl border overflow-hidden">
                  <button type="button"
                          class="w-full text-left px-4 py-3 bg-white hover:bg-gray-50"
                          onclick="toggle('{{ $cid }}')">
                    <div class="flex items-start justify-between gap-4">
                      <div>
                        <div class="text-sm font-semibold text-gray-900">
                          #{{ $ch['chunk_index'] }} — {{ $ch['heading'] ?? '—' }}
                        </div>
                        <div class="text-xs text-gray-500 mt-0.5">
                          Doc {{ $ch['source_document_id'] ?? '—' }}
                          · Pages {{ $ch['page_start'] }}–{{ $ch['page_end'] }}
                          · type: {{ $ch['chunk_type'] ?? 'section_body' }}
                          · chunk_id: {{ $cid }}
                        </div>
                      </div>
                      <div class="text-xs text-gray-500">Expand</div>
                    </div>
                  </button>

                  <div id="chunk_{{ $cid }}" class="hidden px-4 pb-4 bg-gray-50">
                    <pre class="whitespace-pre-wrap text-xs bg-white border rounded-xl p-4 overflow-auto max-h-80">{{ $ch['text_preview'] ?? '' }}</pre>
                  </div>
                </div>
              @endforeach
            </div>

            <div class="mt-6">
              <div class="text-sm font-semibold mb-2">Citations ({{ count($cites) }})</div>
              <div class="rounded-2xl border bg-white overflow-hidden">
                <table class="min-w-full text-sm">
                  <thead class="bg-gray-50 text-gray-600">
                    <tr>
                      <th class="text-left font-semibold px-4 py-2.5">Chunk</th>
                      <th class="text-left font-semibold px-4 py-2.5">Pages</th>
                      <th class="text-left font-semibold px-4 py-2.5">Heading</th>
                      <th class="text-left font-semibold px-4 py-2.5">Ref</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y">
                    @foreach($cites as $c)
                      <tr>
                        <td class="px-4 py-2.5 text-gray-700">{{ $c['chunk_id'] }}</td>
                        <td class="px-4 py-2.5 text-gray-700">{{ $c['page_start'] }}–{{ $c['page_end'] }}</td>
                        <td class="px-4 py-2.5 text-gray-700">{{ $c['heading'] ?? '—' }}</td>
                        <td class="px-4 py-2.5 text-gray-700">{{ $c['ref_key'] ?? '—' }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            </div>

            <details class="mt-6">
              <summary class="cursor-pointer text-xs font-semibold text-gray-700">Raw JSON</summary>
              <pre class="mt-2 text-xs bg-gray-50 border rounded-xl p-3 overflow-auto">{{ json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
            </details>
          </div>
        @endif
      </div>
    </div>
  </div>

  <script>
    function applyScopeVisibility() {
      const scope = document.querySelector('input[name="scope_type"]:checked')?.value || 'content_set';
      document.getElementById('scope_set').style.display = (scope === 'content_set') ? 'block' : 'none';
      document.getElementById('scope_docs').style.display = (scope === 'documents') ? 'block' : 'none';
    }
    document.querySelectorAll('input[name="scope_type"]').forEach(r => r.addEventListener('change', applyScopeVisibility));
    applyScopeVisibility();

    const setSearch = document.getElementById('set_search');
    const setSelect = document.getElementById('content_set_id');
    if (setSearch && setSelect) {
      setSearch.addEventListener('input', () => {
        const q = (setSearch.value || '').toLowerCase().trim();
        Array.from(setSelect.options).forEach(opt => {
          if (!opt.value) return;
          const label = opt.getAttribute('data-label') || '';
          opt.hidden = q && !label.includes(q);
        });
      });
    }

    const docSearch = document.getElementById('doc_search');
    const docSelect = document.getElementById('document_ids');
    if (docSearch && docSelect) {
      docSearch.addEventListener('input', () => {
        const q = (docSearch.value || '').toLowerCase().trim();
        Array.from(docSelect.options).forEach(opt => {
          const label = opt.getAttribute('data-label') || '';
          opt.hidden = q && !label.includes(q);
        });
      });
    }

    function toggle(id) {
      const el = document.getElementById('chunk_' + id);
      if (!el) return;
      el.classList.toggle('hidden');
    }
  </script>
</x-admin-layout>