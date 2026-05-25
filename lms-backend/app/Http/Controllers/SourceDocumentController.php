<?php

namespace App\Http\Controllers;

use App\Models\Ai\ChunkEmbedding;
use App\Models\Ai\ContentSet;
use App\Models\Ai\ContentSetDocument;
use App\Models\Ai\SourceDocument;
use App\Services\AiIngestion\DocumentIngestionDispatchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SourceDocumentController extends Controller
{
    public function index()
    {
        $docs = SourceDocument::query()
            ->withCount([
                'chunks',
                'approvedChunks',
                'pages',
                'visuals',
                'tables',
                'elements',
                'activeVisuals',
                'activeTables',
            ])
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.ai.documents.index', compact('docs'));
    }

    public function create()
    {
        $sets = ContentSet::query()
            ->where('status', 'active')
            ->orderByDesc('created_at')
            ->limit(200)
            ->get(['id', 'title', 'metadata']);

        return view('admin.ai.documents.create', compact('sets'));
    }

    public function store(Request $request, DocumentIngestionDispatchService $dispatchService)
    {
        $data = $request->validate([
            'doc_type' => 'required|string|in:syllabus,textbook,past_paper,other',
            'title' => 'required|string|max:255',
            'language_code' => 'nullable|string|max:10',
            'published_year' => 'nullable|integer|min:1900|max:2100',

            'country_code' => 'nullable|string|max:10',
            'grade_level' => 'nullable|integer|min:1|max:20',
            'subject' => 'nullable|string|max:120',

            'content_set_id' => 'nullable|integer|min:1',
            'role' => 'nullable|string|max:50',
            'auto_enqueue' => 'nullable|boolean',

            'file' => 'required|file|mimes:pdf,doc,docx|max:204800',
        ]);

        /** @var \Illuminate\Http\UploadedFile $file */
        $file = $data['file'];
        $bucket = env('AWS_BUCKET', 'lms-content');
        $extension = strtolower($file->getClientOriginalExtension());

        $doc = SourceDocument::create([
            'doc_type' => $data['doc_type'],
            'title' => $data['title'],
            'language_code' => $data['language_code'] ?? null,
            'published_year' => $data['published_year'] ?? null,

            'file_format' => $extension,
            'mime_type' => $file->getMimeType(),

            'storage_disk' => 's3',
            'bucket' => $bucket,
            'storage_path' => 'TEMP',
            'original_file_name' => $file->getClientOriginalName(),

            'derived_preview_storage_disk' => null,
            'derived_preview_bucket' => null,
            'derived_preview_storage_path' => null,

            'status' => 'pending',
            'status_message' => null,
            'conversion_status' => in_array($extension, ['doc', 'docx'], true) ? 'pending' : null,
            'conversion_message' => null,

            'page_count' => null,
            'has_multimodal_content' => false,
            'has_tables_structured' => false,
            'has_equations' => false,

            'review_status' => 'unreviewed',
            'retrieval_readiness' => 'draft',

            'extraction_version' => null,
            'layout_version' => null,
            'table_extraction_version' => null,
            'vision_version' => null,
            'chunking_version' => null,

            'extracted_at' => null,
            'chunked_at' => null,
            'layout_processed_at' => null,
            'tables_processed_at' => null,
            'vision_processed_at' => null,
            'converted_at' => null,
            'embedded_at' => null,

            'reviewed_by' => null,
            'reviewed_at' => null,
            'last_reviewed_pass_at' => null,

            'metadata' => [
                'country_code' => $data['country_code'] ?? null,
                'grade_level' => $data['grade_level'] ?? null,
                'subject' => $data['subject'] ?? null,
            ],
        ]);

        $dir = "ai-docs/{$doc->id}";
        $filename = $file->getClientOriginalName();

        try {
            Storage::disk('s3')->putFileAs($dir, $file, $filename);

            $doc->update([
                'storage_path' => "{$dir}/{$filename}",
                'status' => 'pending',
                'status_message' => 'Uploaded successfully. Ready for ingestion.',
            ]);
        } catch (\Throwable $e) {
            $doc->update([
                'status' => 'failed',
                'status_message' => 'Upload to storage failed: ' . $e->getMessage(),
            ]);

            return redirect()
                ->route('ai.docs.show', ['doc' => $doc->id])
                ->with('status', 'Upload failed: ' . $e->getMessage());
        }

        if (!empty($data['content_set_id'])) {
            $setId = (int) $data['content_set_id'];

            $setExists = ContentSet::query()->where('id', $setId)->exists();
            if ($setExists) {
                ContentSetDocument::firstOrCreate(
                    [
                        'content_set_id' => $setId,
                        'source_document_id' => $doc->id,
                    ],
                    [
                        'sort_order' => 0,
                        'role' => $data['role'] ?? null,
                        'metadata' => null,
                    ]
                );
            }
        }

        if (!empty($data['auto_enqueue'])) {
            try {
                $dispatchService->dispatch($doc->fresh());

                return redirect()
                    ->route('ai.docs.show', ['doc' => $doc->id])
                    ->with('status', 'Uploaded successfully and enqueued for ingestion.');
            } catch (\Throwable $e) {
                $doc->update([
                    'status' => 'failed',
                    'status_message' => 'Queue publish failed: ' . $e->getMessage(),
                ]);

                return redirect()
                    ->route('ai.docs.show', ['doc' => $doc->id])
                    ->with('status', 'Uploaded but enqueue failed: ' . $e->getMessage());
            }
        }

        return redirect()
            ->route('ai.docs.show', ['doc' => $doc->id])
            ->with('status', 'Uploaded successfully. Now click "Send to ingestion queue".');
    }

    public function show(SourceDocument $doc)
    {
        $doc->loadCount([
            'chunks',
            'approvedChunks',
            'pages',
            'visuals',
            'tables',
            'elements',
            'activeVisuals',
            'activeTables',
        ]);

        $chunks = $doc->chunks()
            ->withCount([
                'visuals',
                'tables',
            ])
            ->orderBy('sort_key')
            ->orderBy('chunk_index')
            ->paginate(25, ['*'], 'chunks_page')
            ->withQueryString();

        $pages = $doc->pages()
            ->orderBy('page_number')
            ->get();

        $visuals = $doc->visuals()
            ->orderBy('page_start')
            ->orderBy('visual_index')
            ->limit(100)
            ->get();

        $tables = $doc->tables()
            ->withCount('cells')
            ->orderBy('page_start')
            ->orderBy('table_index')
            ->limit(100)
            ->get();

        $elements = $doc->elements()
            ->orderBy('page_number')
            ->orderBy('reading_order')
            ->orderBy('element_index')
            ->limit(200)
            ->get();

        $fileUrl = null;
        if ($doc->storage_path && $doc->storage_path !== 'TEMP') {
            try {
                $fileUrl = Storage::disk($doc->storage_disk ?? 's3')
                    ->temporaryUrl($doc->storage_path, now()->addMinutes(30));
            } catch (\Throwable) {
                $fileUrl = null;
            }
        }

        $previewFileUrl = null;
        if ($doc->derived_preview_storage_path) {
            try {
                $previewFileUrl = Storage::disk($doc->derived_preview_storage_disk ?? ($doc->storage_disk ?? 's3'))
                    ->temporaryUrl($doc->derived_preview_storage_path, now()->addMinutes(30));
            } catch (\Throwable) {
                $previewFileUrl = null;
            }
        }

        $embeddingModel = config('services.ai_embeddings.model', env('EMBEDDING_MODEL', 'text-embedding-3-small'));

        $embeddedCount = ChunkEmbedding::query()
            ->join('ai.source_chunks as c', 'c.id', '=', 'ai.chunk_embeddings.chunk_id')
            ->where('c.source_document_id', $doc->id)
            ->where('c.is_active', true)
            ->where('c.status', 'approved')
            ->where('ai.chunk_embeddings.is_active', true)
            ->where('ai.chunk_embeddings.model', $embeddingModel)
            ->count();

        $latestEmbeddedAt = ChunkEmbedding::query()
            ->join('ai.source_chunks as c', 'c.id', '=', 'ai.chunk_embeddings.chunk_id')
            ->where('c.source_document_id', $doc->id)
            ->where('c.is_active', true)
            ->where('c.status', 'approved')
            ->where('ai.chunk_embeddings.is_active', true)
            ->where('ai.chunk_embeddings.model', $embeddingModel)
            ->max('ai.chunk_embeddings.created_at');

        $sampleEmbeddings = ChunkEmbedding::query()
            ->select(
                'ai.chunk_embeddings.chunk_id',
                'ai.chunk_embeddings.model',
                'ai.chunk_embeddings.dims',
                'ai.chunk_embeddings.embedding',
                'ai.chunk_embeddings.created_at'
            )
            ->join('ai.source_chunks as c', 'c.id', '=', 'ai.chunk_embeddings.chunk_id')
            ->where('c.source_document_id', $doc->id)
            ->where('c.is_active', true)
            ->where('c.status', 'approved')
            ->where('ai.chunk_embeddings.is_active', true)
            ->where('ai.chunk_embeddings.model', $embeddingModel)
            ->orderBy('ai.chunk_embeddings.chunk_id')
            ->limit(3)
            ->get();

        $reviewStats = [
            'total_chunks' => (int) $doc->chunks_count,
            'approved_chunks' => (int) $doc->approved_chunks_count,
            'draft_chunks' => (int) $doc->chunks()->where('status', 'draft')->count(),
            'reviewed_chunks' => (int) $doc->chunks()->where('status', 'reviewed')->count(),
            'inactive_chunks' => (int) $doc->chunks()->where('is_active', false)->count(),
            'manual_chunks' => (int) $doc->chunks()->where('is_manual', true)->count(),

            'page_count' => (int) ($doc->page_count ?? $doc->pages_count ?? 0),
            'visual_count' => (int) $doc->visuals_count,
            'active_visual_count' => (int) $doc->activeVisuals_count,
            'table_count' => (int) $doc->tables_count,
            'active_table_count' => (int) $doc->activeTables_count,
            'element_count' => (int) $doc->elements_count,

            'manual_visual_count' => (int) $doc->visuals()->where('is_manual', true)->count(),
            'manual_table_count' => (int) $doc->tables()->where('is_manual', true)->count(),
            'chunks_needing_reembedding' => (int) $doc->chunks()->where('needs_reembedding', true)->count(),
            'instructional_chunks' => (int) $doc->chunks()->where('is_instructional', true)->count(),
            'assessment_chunks' => (int) $doc->chunks()->where('is_assessment_content', true)->count(),
        ];

        $processingStats = [
            'status' => $doc->status,
            'review_status' => $doc->review_status,
            'retrieval_readiness' => $doc->retrieval_readiness,
            'file_format' => $doc->file_format,
            'mime_type' => $doc->mime_type,
            'conversion_status' => $doc->conversion_status,
            'has_multimodal_content' => (bool) $doc->has_multimodal_content,
            'has_tables_structured' => (bool) $doc->has_tables_structured,
            'has_equations' => (bool) $doc->has_equations,
            'extraction_version' => $doc->extraction_version,
            'layout_version' => $doc->layout_version,
            'table_extraction_version' => $doc->table_extraction_version,
            'vision_version' => $doc->vision_version,
            'chunking_version' => $doc->chunking_version,
            'extracted_at' => $doc->extracted_at,
            'chunked_at' => $doc->chunked_at,
            'layout_processed_at' => $doc->layout_processed_at,
            'tables_processed_at' => $doc->tables_processed_at,
            'vision_processed_at' => $doc->vision_processed_at,
            'converted_at' => $doc->converted_at,
            'embedded_at' => $doc->embedded_at,
            'reviewed_at' => $doc->reviewed_at,
            'last_reviewed_pass_at' => $doc->last_reviewed_pass_at,
        ];

        return view('admin.ai.documents.show', compact(
            'doc',
            'chunks',
            'pages',
            'visuals',
            'tables',
            'elements',
            'fileUrl',
            'previewFileUrl',
            'embeddingModel',
            'embeddedCount',
            'latestEmbeddedAt',
            'sampleEmbeddings',
            'reviewStats',
            'processingStats'
        ));
    }

    public function enqueue(SourceDocument $doc, DocumentIngestionDispatchService $dispatchService)
    {
        if (!$doc->storage_path || $doc->storage_path === 'TEMP') {
            $doc->update([
                'status' => 'failed',
                'status_message' => 'Cannot enqueue: storage_path is TEMP (file not uploaded). Re-upload the document.',
            ]);

            return redirect()
                ->route('ai.docs.show', ['doc' => $doc->id])
                ->with('status', 'Cannot enqueue: storage_path is TEMP. Re-upload the document.');
        }

        try {
            $dispatchService->dispatch($doc);

            return redirect()
                ->route('ai.docs.show', ['doc' => $doc->id])
                ->with('status', 'Ingestion job published.');
        } catch (\Throwable $e) {
            $doc->update([
                'status' => 'failed',
                'status_message' => 'Queue publish failed: ' . $e->getMessage(),
            ]);

            return redirect()
                ->route('ai.docs.show', ['doc' => $doc->id])
                ->with('status', 'Failed to enqueue job: ' . $e->getMessage());
        }
    }
}