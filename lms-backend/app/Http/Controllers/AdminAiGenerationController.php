<?php

namespace App\Http\Controllers;

use App\Models\Ai\Artifact;
use App\Models\Ai\ArtifactCitation;
use App\Models\Ai\ArtifactVersion;
use App\Models\Ai\ContentSet;
use App\Models\Ai\SourceDocument;
use App\Services\Ai\OrchestratorClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminAiGenerationController extends Controller
{
    public function index(Request $request, OrchestratorClient $client)
    {
        $documents = SourceDocument::query()
            ->withCount('chunks')
            ->orderByDesc('created_at')
            ->limit(400)
            ->get(['id', 'title', 'doc_type', 'status', 'metadata', 'created_at']);

        $contentSets = ContentSet::query()
            ->where('status', 'active')
            ->orderByDesc('created_at')
            ->limit(200)
            ->get(['id', 'title', 'metadata', 'created_at']);

        $defaults = [
            // scope
            'scope_type' => $request->input('scope_type', 'content_set'), // content_set|documents
            'content_set_id' => $request->input('content_set_id', ''),
            'document_ids' => $request->input('document_ids', []),

            // shared
            'topic' => $request->input('topic', ''),
            'limit' => (int)($request->input('limit', 12) ?: 12),
            'search_mode' => $request->input('search_mode', 'semantic'),

            // quiz/exam extras
            'num_questions' => (int)($request->input('num_questions', 10) ?: 10),
            'difficulty' => $request->input('difficulty', 'mixed'),
            'question_types' => $request->input('question_types', ['mcq', 'short_answer', 'true_false']),

            'duration_minutes' => (int)($request->input('duration_minutes', 60) ?: 60),
            'total_marks' => (int)($request->input('total_marks', 50) ?: 50),

            // which generator action (notes|lesson_plan|quiz|exam)
            'artifact_type' => $request->input('artifact_type', 'notes'),
        ];

        return view('admin.ai.generate.index', [
            'health' => $client->health(),
            'documents' => $documents,
            'contentSets' => $contentSets,
            'defaults' => $defaults,
            'preview' => null,
            'error' => null,
        ]);
    }

    // -----------------------------
    // PREVIEW (Notes / Lesson Plan / Quiz / Exam)
    // -----------------------------

    public function preview(Request $request, OrchestratorClient $client)
    {
        $data = $this->validatePreviewRequest($request);

        $documents = SourceDocument::query()
            ->withCount('chunks')
            ->orderByDesc('created_at')
            ->limit(400)
            ->get(['id', 'title', 'doc_type', 'status', 'metadata', 'created_at']);

        $contentSets = ContentSet::query()
            ->where('status', 'active')
            ->orderByDesc('created_at')
            ->limit(200)
            ->get(['id', 'title', 'metadata', 'created_at']);

        try {
            $payload = $this->buildScopePayload($data);

            // shared retrieval params
            $payload['topic'] = trim($data['topic']);
            $payload['limit'] = (int)$data['limit'];
            $payload['search_mode'] = $data['search_mode'];

            // Call appropriate orchestrator endpoint based on artifact_type
            $artifactType = $data['artifact_type'];

            if ($artifactType === 'notes') {
                $preview = $client->generateNotes($payload);
            } elseif ($artifactType === 'lesson_plan') {
                $preview = $client->generateLessonPlan($payload);
            } elseif ($artifactType === 'quiz') {
                $payload['num_questions'] = (int)$data['num_questions'];
                $payload['difficulty'] = $data['difficulty'] ?? 'mixed';
                $payload['question_types'] = $data['question_types'] ?? ['mcq', 'short_answer', 'true_false'];
                $preview = $client->generateQuiz($payload);
            } elseif ($artifactType === 'exam') {
                $payload['duration_minutes'] = (int)$data['duration_minutes'];
                $payload['total_marks'] = (int)$data['total_marks'];
                $preview = $client->generateExam($payload);
            } else {
                throw new \RuntimeException("Unsupported artifact_type: {$artifactType}");
            }

            return view('admin.ai.generate.index', [
                'health' => $client->health(),
                'documents' => $documents,
                'contentSets' => $contentSets,
                'defaults' => $data,
                'preview' => $preview,
                'error' => null,
            ]);
        } catch (\Throwable $e) {
            return view('admin.ai.generate.index', [
                'health' => $client->health(),
                'documents' => $documents,
                'contentSets' => $contentSets,
                'defaults' => $data,
                'preview' => null,
                'error' => $e->getMessage(),
            ]);
        }
    }

    // -----------------------------
    // SAVE (Notes / Lesson Plan / Quiz / Exam)
    // -----------------------------

    public function save(Request $request)
    {
        // The preview response is sent back via hidden inputs
        $data = $request->validate([
            'artifact_type' => 'required|string|in:notes,lesson_plan,quiz,exam',

            // scope values (saved for traceability)
            'scope_json' => 'required|string',   // JSON scope object
            'document_json' => 'required|string',// JSON document object (legacy "document" response)
            'citations_json' => 'required|string', // JSON citations array

            // prompt params
            'topic' => 'required|string|min:2|max:300',
            'limit' => 'required|integer|min:1|max:40',
            'search_mode' => 'required|string|in:auto,semantic,keyword',

            // output
            'output_text' => 'nullable|string',     // notes markdown
            'output_payload_json' => 'nullable|string', // JSON for lesson_plan/quiz/exam

            'mode_used' => 'nullable|string|max:50',
        ]);

        $artifactType = $data['artifact_type'];

        $scope = json_decode($data['scope_json'], true) ?: [];
        $docObj = json_decode($data['document_json'], true) ?: [];
        $cites = json_decode($data['citations_json'], true) ?: [];

        $outputPayload = null;
        if (!empty($data['output_payload_json'])) {
            $outputPayload = json_decode($data['output_payload_json'], true);
            if (!is_array($outputPayload)) {
                $outputPayload = null;
            }
        }

        DB::beginTransaction();
        try {
            $titlePrefix = match ($artifactType) {
                'notes' => 'Notes',
                'lesson_plan' => 'Lesson Plan',
                'quiz' => 'Quiz',
                'exam' => 'Exam',
                default => 'Artifact',
            };

            $docTitle = $docObj['title'] ?? 'Scope';
            $title = "{$docTitle} — {$titlePrefix}: {$data['topic']}";

            $artifact = Artifact::create([
                'artifact_type' => $artifactType,
                'title' => $title,
                'status' => 'draft',
                'created_by' => auth()->id(),
                'metadata' => [
                    'topic' => $data['topic'],
                    'search_mode' => $data['search_mode'],
                    'mode_used' => $data['mode_used'] ?? null,
                    'document' => $docObj,
                    'scope' => $scope,
                ],
            ]);

            $promptPayload = [
                'topic' => $data['topic'],
                'limit' => (int)$data['limit'],
                'search_mode' => $data['search_mode'],
                'mode_used' => $data['mode_used'] ?? null,
                'scope' => $scope,
            ];

            $version = ArtifactVersion::create([
                'artifact_id' => $artifact->id,
                'model_provider' => 'openai',
                'model_name' => config('services.ai_orchestrator.gen_model', null),
                'prompt_payload' => $promptPayload,
                'output_text' => ($artifactType === 'notes') ? ($data['output_text'] ?? null) : null,
                'output_payload' => ($artifactType !== 'notes') ? $outputPayload : null,
                'status' => 'draft',
                'created_by' => auth()->id(),
            ]);

            foreach ($cites as $c) {
                ArtifactCitation::create([
                    'artifact_version_id' => $version->id,
                    'chunk_id' => (int)($c['chunk_id'] ?? 0),
                    'ref_key' => $c['ref_key'] ?? null, // NEW
                    'page_start' => $c['page_start'] ?? null,
                    'page_end' => $c['page_end'] ?? null,
                    'snippet' => null,
                    'metadata' => [
                        'heading' => $c['heading'] ?? null,
                        'source_document_id' => $c['source_document_id'] ?? null,
                    ],
                ]);
            }

            DB::commit();

            return redirect()
                ->route('ai.artifacts.show', ['artifact' => $artifact->id])
                ->with('status', ucfirst($artifactType) . ' saved as artifact.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('status', 'Failed to save artifact: ' . $e->getMessage());
        }
    }

    public function showArtifact(Artifact $artifact)
    {
        $artifact->load(['latestVersion.citations.chunk']);

        return view('admin.ai.artifacts.show', [
            'artifact' => $artifact,
            'version' => $artifact->latestVersion,
        ]);
    }

    // -----------------------------
    // Helpers
    // -----------------------------

    private function validatePreviewRequest(Request $request): array
    {
        // No document_id required. We require a scope selection:
        // - content_set_id OR document_ids[]
        $data = $request->validate([
            'artifact_type' => 'required|string|in:notes,lesson_plan,quiz,exam',

            'scope_type' => 'required|string|in:content_set,documents',
            'content_set_id' => 'nullable|integer|min:1',
            'document_ids' => 'nullable|array',
            'document_ids.*' => 'integer|min:1',

            'topic' => 'required|string|min:2|max:300',
            'limit' => 'required|integer|min:1|max:40',
            'search_mode' => 'required|string|in:auto,semantic,keyword',

            // quiz extras
            'num_questions' => 'nullable|integer|min:1|max:50',
            'difficulty' => 'nullable|string|in:easy,medium,hard,mixed',
            'question_types' => 'nullable|array',
            'question_types.*' => 'string|in:mcq,short_answer,true_false',

            // exam extras
            'duration_minutes' => 'nullable|integer|min:10|max:600',
            'total_marks' => 'nullable|integer|min:1|max:500',
        ]);

        // Enforce scope requirements
        if ($data['scope_type'] === 'content_set' && empty($data['content_set_id'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'content_set_id' => 'Please select a content set.',
            ]);
        }

        if ($data['scope_type'] === 'documents') {
            $ids = $data['document_ids'] ?? [];
            if (empty($ids)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'document_ids' => 'Please select at least one document.',
                ]);
            }
        }

        return $data;
    }

    private function buildScopePayload(array $data): array
    {
        if (($data['scope_type'] ?? '') === 'content_set') {
            return [
                'content_set_id' => (int)$data['content_set_id'],
            ];
        }

        // ad-hoc multi-doc selection
        $ids = array_values(array_unique(array_map('intval', $data['document_ids'] ?? [])));
        return [
            'document_ids' => $ids,
        ];
    }
}