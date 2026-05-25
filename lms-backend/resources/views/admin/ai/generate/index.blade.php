@php
  $title = "AI Generator";

  $modes = [
    'semantic' => 'Semantic (embeddings/pgvector)',
    'auto' => 'Auto (semantic → keyword fallback)',
    'keyword' => 'Keyword (ILIKE)',
  ];

  $artifactTypes = [
    'notes' => 'Notes (Markdown)',
    'lesson_plan' => 'Lesson Plan (JSON)',
    'quiz' => 'Quiz (JSON + answer key)',
    'exam' => 'Exam (JSON + marking guide)',
  ];

  $scopeType = old('scope_type', $defaults['scope_type'] ?? 'content_set');
  $artifactType = old('artifact_type', $defaults['artifact_type'] ?? 'notes');

  $selectedSetId = old('content_set_id', $defaults['content_set_id'] ?? '');
  $selectedDocIds = old('document_ids', $defaults['document_ids'] ?? []);
  if (!is_array($selectedDocIds)) $selectedDocIds = [];

  // Preview helpers
  $previewDoc = $preview['document'] ?? [];
  $previewScope = $preview['scope'] ?? [];
  $previewMode = $preview['mode_used'] ?? null;
  $previewCites = $preview['citations'] ?? [];

  $notes = $preview['notes_markdown'] ?? null;
  $lessonPlan = $preview['lesson_plan'] ?? null;
  $quiz = $preview['quiz'] ?? null;
  $exam = $preview['exam'] ?? null;

  // Output payload (JSON) for saving
  $outputPayload = $lessonPlan ?: ($quiz ?: ($exam ?: null));
@endphp

<x-admin-layout :title="$title" header="AI Generator">
  <div class="flex items-start justify-between gap-4 mb-5">
    <div>
      <h1 class="text-2xl font-semibold">AI Generator (Internal)</h1>
      <p class="text-sm text-gray-600 mt-1">
        Choose a scope (Content Set or Documents), generate outputs (notes/lesson plan/quiz/exam), then save to Artifacts.
      </p>
    </div>

    <span class="inline-flex items-center rounded-lg border px-2 py-1 text-xs
      {{ $health ? 'bg-green-50 text-green-700 border-green-200' : 'bg-red-50 text-red-700 border-red-200' }}">
      Orchestrator: {{ $health ? 'healthy' : 'unreachable' }}
    </span>
  </div>

  @if($error)
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 whitespace-pre-wrap">
      {{ $error }}
    </div>
  @endif

  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form -->
    <div class="lg:col-span-1">
      <div class="rounded-2xl border bg-white shadow-sm p-6">
        <form method="POST" action="{{ route('ai.generate.preview') }}" class="space-y-4">
          @csrf

          <div>
            <label class="text-sm font-semibold">Output type</label>
            <select name="artifact_type" class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900">
              @foreach($artifactTypes as $k => $label)
                <option value="{{ $k }}" @if(old('artifact_type', $artifactType) === $k) selected @endif>{{ $label }}</option>
              @endforeach
            </select>
          </div>

          <!-- Scope switch -->
          <div class="border-t pt-4">
            <div class="text-sm font-semibold mb-2">Scope</div>

            <div class="flex items-center gap-3">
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

            <!-- Content set selector -->
            <div id="scope_set" class="mt-3">
              <label class="text-sm font-semibold">Select content set</label>

              <!-- search box for sets -->
              <input id="set_search" type="text"
                     class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900"
                     placeholder="Search content sets (e.g., Grade 5 Math)">

              <select id="content_set_id" name="content_set_id"
                      class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900">
                <option value="">-- Choose content set --</option>
                @foreach($contentSets as $s)
                  @php $m = $s->metadata ?? []; @endphp
                  <option value="{{ $s->id }}"
                    data-label="{{ strtolower($s->title . ' ' . ($m['subject'] ?? '') . ' ' . ($m['grade_level'] ?? '') . ' ' . ($m['country_code'] ?? '')) }}"
                    @if((string)old('content_set_id', $selectedSetId) === (string)$s->id) selected @endif>
                    #{{ $s->id }} — {{ $s->title }}
                    (grade={{ $m['grade_level'] ?? '—' }}, subject={{ $m['subject'] ?? '—' }})
                  </option>
                @endforeach
              </select>

              <p class="text-xs text-gray-500 mt-1">
                Recommended: content sets ensure consistent scope across teachers.
              </p>
            </div>

            <!-- Documents multi-select -->
            <div id="scope_docs" class="mt-3">
              <label class="text-sm font-semibold">Select documents</label>

              <input id="doc_search" type="text"
                     class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900"
                     placeholder="Search documents (e.g., Grade 5 Math textbook)">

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

              <p class="text-xs text-gray-500 mt-1">
                Hold Ctrl/⌘ to select multiple. This is flexible but less consistent than content sets.
              </p>
            </div>
          </div>

          <div>
            <label class="text-sm font-semibold">Topic / prompt</label>
            <input name="topic" value="{{ old('topic', $defaults['topic'] ?? '') }}" required
                   class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900"
                   placeholder="e.g. fractions: equivalent fractions">
          </div>

          <div>
            <label class="text-sm font-semibold">Search mode</label>
            <select name="search_mode" class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900">
              @foreach($modes as $k => $label)
                <option value="{{ $k }}" @if(old('search_mode', $defaults['search_mode'] ?? 'semantic') === $k) selected @endif>
                  {{ $label }}
                </option>
              @endforeach
            </select>
          </div>

          <div>
            <label class="text-sm font-semibold">Chunks to retrieve</label>
            <input name="limit" type="number" min="1" max="40"
                   value="{{ old('limit', $defaults['limit'] ?? 12) }}"
                   class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900">
          </div>

          <!-- Quiz options -->
          <div id="quiz_opts" class="border-t pt-4 space-y-3">
            <div class="text-sm font-semibold">Quiz options</div>

            <div>
              <label class="text-sm font-semibold">Number of questions</label>
              <input name="num_questions" type="number" min="1" max="50"
                     value="{{ old('num_questions', $defaults['num_questions'] ?? 10) }}"
                     class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900">
            </div>

            <div>
              <label class="text-sm font-semibold">Difficulty</label>
              <select name="difficulty" class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900">
                @foreach(['mixed'=>'Mixed','easy'=>'Easy','medium'=>'Medium','hard'=>'Hard'] as $k=>$v)
                  <option value="{{ $k }}" @if(old('difficulty', $defaults['difficulty'] ?? 'mixed') === $k) selected @endif>{{ $v }}</option>
                @endforeach
              </select>
            </div>

            <div>
              <label class="text-sm font-semibold">Question types</label>
              @php
                $qt = old('question_types', $defaults['question_types'] ?? ['mcq','short_answer','true_false']);
                if (!is_array($qt)) $qt = ['mcq','short_answer','true_false'];
              @endphp
              <div class="mt-2 space-y-2 text-sm text-gray-700">
                @foreach(['mcq'=>'MCQ','short_answer'=>'Short Answer','true_false'=>'True/False'] as $k=>$v)
                  <label class="inline-flex items-center gap-2">
                    <input type="checkbox" name="question_types[]" value="{{ $k }}" class="rounded border-gray-300"
                           @if(in_array($k, $qt, true)) checked @endif>
                    {{ $v }}
                  </label>
                @endforeach
              </div>
            </div>
          </div>

          <!-- Exam options -->
          <div id="exam_opts" class="border-t pt-4 space-y-3">
            <div class="text-sm font-semibold">Exam options</div>

            <div>
              <label class="text-sm font-semibold">Duration (minutes)</label>
              <input name="duration_minutes" type="number" min="10" max="600"
                     value="{{ old('duration_minutes', $defaults['duration_minutes'] ?? 60) }}"
                     class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900">
            </div>

            <div>
              <label class="text-sm font-semibold">Total marks</label>
              <input name="total_marks" type="number" min="1" max="500"
                     value="{{ old('total_marks', $defaults['total_marks'] ?? 50) }}"
                     class="mt-2 w-full rounded-xl border-gray-300 focus:border-gray-900 focus:ring-gray-900">
            </div>
          </div>

          <button type="submit"
            class="w-full inline-flex justify-center items-center rounded-xl bg-gray-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-gray-800">
            Generate (Preview)
          </button>
        </form>
      </div>
    </div>

    <!-- Preview + Save -->
    <div class="lg:col-span-2">
      <div class="rounded-2xl border bg-white shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b">
          <div class="font-semibold">Preview</div>
          <div class="text-xs text-gray-500 mt-0.5">
            @if(!empty($previewMode))
              mode_used: <span class="font-semibold text-gray-800">{{ $previewMode }}</span>
            @else
              Generate to see output
            @endif
          </div>
        </div>

        @if(!$preview)
          <div class="p-6 text-sm text-gray-600">No preview yet.</div>
        @else
          <div class="p-5 border-b bg-gray-50">
            <div class="text-sm font-semibold text-gray-900">
              {{ $previewDoc['title'] ?? '—' }}
            </div>
            <div class="text-xs text-gray-600 mt-1">
              @php
                $docsUsed = $previewScope['documents'] ?? [];
              @endphp
              Scope: <span class="font-semibold">{{ $previewScope['type'] ?? '—' }}</span>
              · docs={{ is_array($docsUsed) ? count($docsUsed) : 0 }}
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
              <div class="text-sm font-semibold">
                Output
                <span class="text-xs text-gray-500 font-normal">({{ $artifactTypes[$artifactType] ?? $artifactType }})</span>
              </div>

              <!-- Save -->
              <form method="POST" action="{{ route('ai.generate.save') }}">
                @csrf

                <input type="hidden" name="artifact_type" value="{{ $artifactType }}">

                <input type="hidden" name="topic" value="{{ $defaults['topic'] ?? '' }}">
                <input type="hidden" name="limit" value="{{ $defaults['limit'] ?? 12 }}">
                <input type="hidden" name="search_mode" value="{{ $defaults['search_mode'] ?? 'semantic' }}">
                <input type="hidden" name="mode_used" value="{{ $preview['mode_used'] ?? '' }}">

                <input type="hidden" name="scope_json" value="{{ json_encode($previewScope) }}">
                <input type="hidden" name="document_json" value="{{ json_encode($previewDoc) }}">
                <input type="hidden" name="citations_json" value="{{ json_encode($previewCites) }}">

                <!-- Output -->
                <input type="hidden" name="output_text" value="{{ $notes ?? '' }}">
                <input type="hidden" name="output_payload_json" value="{{ $outputPayload ? json_encode($outputPayload) : '' }}">

                <button type="submit"
                  class="inline-flex items-center rounded-xl bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">
                  Save as Artifact
                </button>
              </form>
            </div>

            <!-- Render output -->
            @if($artifactType === 'notes')
              <pre class="whitespace-pre-wrap text-sm bg-white border rounded-xl p-4 overflow-auto max-h-[520px]">{{ $notes }}</pre>
            @else
              <pre class="whitespace-pre-wrap text-xs bg-white border rounded-xl p-4 overflow-auto max-h-[520px]">{{ json_encode($outputPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
            @endif

            <div class="mt-6">
              <div class="text-sm font-semibold mb-2">Citations ({{ count($previewCites) }})</div>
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
                    @foreach($previewCites as $c)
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
              <p class="text-xs text-gray-500 mt-2">
                Ref is used for quiz/exam to map citations per question (e.g., q_1 or A:q_3).
              </p>
            </div>

            <details class="mt-6">
              <summary class="cursor-pointer text-xs font-semibold text-gray-700">Raw preview JSON</summary>
              <pre class="mt-2 text-xs bg-gray-50 border rounded-xl p-3 overflow-auto">{{ json_encode($preview, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
            </details>
          </div>
        @endif
      </div>
    </div>
  </div>

  <script>
    // ----- scope toggle -----
    function applyScopeVisibility() {
      const scope = document.querySelector('input[name="scope_type"]:checked')?.value || 'content_set';
      document.getElementById('scope_set').style.display = (scope === 'content_set') ? 'block' : 'none';
      document.getElementById('scope_docs').style.display = (scope === 'documents') ? 'block' : 'none';
    }
    document.querySelectorAll('input[name="scope_type"]').forEach(r => r.addEventListener('change', applyScopeVisibility));
    applyScopeVisibility();

    // ----- artifact type toggle -----
    function applyArtifactVisibility() {
      const t = document.querySelector('select[name="artifact_type"]')?.value || 'notes';
      document.getElementById('quiz_opts').style.display = (t === 'quiz') ? 'block' : 'none';
      document.getElementById('exam_opts').style.display = (t === 'exam') ? 'block' : 'none';
    }
    document.querySelector('select[name="artifact_type"]')?.addEventListener('change', applyArtifactVisibility);
    applyArtifactVisibility();

    // ----- search/filter for content sets -----
    const setSearch = document.getElementById('set_search');
    const setSelect = document.getElementById('content_set_id');
    if (setSearch && setSelect) {
      setSearch.addEventListener('input', () => {
        const q = (setSearch.value || '').toLowerCase().trim();
        Array.from(setSelect.options).forEach(opt => {
          if (!opt.value) return; // keep placeholder
          const label = opt.getAttribute('data-label') || '';
          opt.hidden = q && !label.includes(q);
        });
      });
    }

    // ----- search/filter for documents multi-select -----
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
  </script>
</x-admin-layout>