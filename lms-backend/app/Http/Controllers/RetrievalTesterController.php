<?php

namespace App\Http\Controllers;

use App\Models\Ai\ContentSet;
use App\Models\Ai\SourceDocument;
use App\Services\Ai\OrchestratorClient;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RetrievalTesterController extends Controller
{
    public function index(Request $request, OrchestratorClient $client)
    {
        $defaults = [
            'scope_type' => $request->input('scope_type', 'content_set'),
            'content_set_id' => $request->input('content_set_id', ''),
            'document_ids' => $request->input('document_ids', []),

            'query'       => $request->input('query', ''),
            'limit'       => (int) ($request->input('limit', 8) ?: 8),
            'search_mode' => $request->input('search_mode', 'auto'),

            // optional filters
            'doc_type_allow' => $request->input('doc_type_allow', []),
            'country_code' => $request->input('country_code', ''),
            'grade_level' => $request->input('grade_level', ''),
            'subject' => $request->input('subject', ''),
        ];

        $health = $client->health();

        $documents = SourceDocument::query()
            ->orderByDesc('created_at')
            ->limit(400)
            ->get(['id', 'title', 'doc_type', 'status', 'metadata', 'created_at']);

        $contentSets = ContentSet::query()
            ->where('status', 'active')
            ->orderByDesc('created_at')
            ->limit(200)
            ->get(['id', 'title', 'metadata', 'created_at']);

        return view('admin.ai.retrieval.index', [
            'defaults' => $defaults,
            'health' => $health,
            'documents' => $documents,
            'contentSets' => $contentSets,
            'result' => null,
            'error' => null,
        ]);
    }

    public function run(Request $request, OrchestratorClient $client)
    {
        $data = $request->validate([
            'scope_type' => 'required|string|in:content_set,documents',
            'content_set_id' => 'nullable|integer|min:1',
            'document_ids' => 'nullable|array',
            'document_ids.*' => 'integer|min:1',

            'query'       => 'nullable|string|max:500',
            'limit'       => 'required|integer|min:1|max:50',
            'search_mode' => 'required|string|in:auto,semantic,keyword',

            // filters
            'doc_type_allow' => 'nullable|array',
            'doc_type_allow.*' => 'string|in:syllabus,textbook,past_paper,other',
            'country_code' => 'nullable|string|max:10',
            'grade_level' => 'nullable|string|max:20',
            'subject' => 'nullable|string|max:120',
        ]);

        // enforce scope selection
        if ($data['scope_type'] === 'content_set' && empty($data['content_set_id'])) {
            throw ValidationException::withMessages(['content_set_id' => 'Please select a content set.']);
        }
        if ($data['scope_type'] === 'documents' && empty($data['document_ids'])) {
            throw ValidationException::withMessages(['document_ids' => 'Please select at least one document.']);
        }

        $payload = [
            'limit' => (int) $data['limit'],
            'search_mode' => $data['search_mode'],
        ];

        if (!empty(trim($data['query'] ?? ''))) {
            $payload['query'] = trim($data['query']);
        }

        // scope fields
        if ($data['scope_type'] === 'content_set') {
            $payload['content_set_id'] = (int)$data['content_set_id'];
        } else {
            $payload['document_ids'] = array_values(array_unique(array_map('intval', $data['document_ids'] ?? [])));
        }

        // filters (optional)
        $filters = [];
        if (!empty($data['doc_type_allow'] ?? [])) $filters['doc_type_allow'] = array_values($data['doc_type_allow']);
        if (!empty($data['country_code'] ?? '')) $filters['country_code'] = $data['country_code'];
        if (!empty($data['grade_level'] ?? '')) $filters['grade_level'] = $data['grade_level'];
        if (!empty($data['subject'] ?? '')) $filters['subject'] = $data['subject'];

        if (!empty($filters)) {
            $payload['filters'] = $filters;
        }

        $health = $client->health();

        $documents = SourceDocument::query()
            ->orderByDesc('created_at')
            ->limit(400)
            ->get(['id', 'title', 'doc_type', 'status', 'metadata', 'created_at']);

        $contentSets = ContentSet::query()
            ->where('status', 'active')
            ->orderByDesc('created_at')
            ->limit(200)
            ->get(['id', 'title', 'metadata', 'created_at']);

        try {
            $result = $client->generate($payload);

            return view('admin.ai.retrieval.index', [
                'defaults' => $data,
                'health' => $health,
                'documents' => $documents,
                'contentSets' => $contentSets,
                'result' => $result,
                'error' => null,
            ]);
        } catch (\Throwable $e) {
            return view('admin.ai.retrieval.index', [
                'defaults' => $data,
                'health' => $health,
                'documents' => $documents,
                'contentSets' => $contentSets,
                'result' => null,
                'error' => $e->getMessage(),
            ]);
        }
    }
}