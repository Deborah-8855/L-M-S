<?php

namespace App\Http\Controllers;

use App\Models\Ai\ContentSet;
use App\Models\Ai\ContentSetDocument;
use App\Models\Ai\SourceDocument;
use App\Services\AiIngestion\DocumentIngestionDispatchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ContentSetController extends Controller
{
    public function index()
    {
        $sets = ContentSet::query()
            ->withCount([
                'items',
                'documents',
            ])
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.ai.content_sets.index', compact('sets'));
    }

    public function create()
    {
        return view('admin.ai.content_sets.create');
    }

    public function store(Request $request, DocumentIngestionDispatchService $dispatchService)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'status' => 'nullable|string|in:active,archived',

            'country_code' => 'nullable|string|max:10',
            'grade_level' => 'nullable|integer|min:1|max:20',
            'subject' => 'nullable|string|max:120',

            'docs' => 'nullable|array|max:25',

            'docs.*.doc_type' => 'required_with:docs|string|in:syllabus,textbook,past_paper,other',
            'docs.*.title' => 'required_with:docs|string|max:255',
            'docs.*.language_code' => 'nullable|string|max:10',
            'docs.*.published_year' => 'nullable|integer|min:1900|max:2100',
            'docs.*.role' => 'nullable|string|max:50',
            'docs.*.file' => 'required_with:docs|file|mimes:pdf,doc,docx|max:204800',

            'auto_enqueue' => 'nullable|boolean',
        ]);

        $autoEnqueue = (bool) ($data['auto_enqueue'] ?? false);
        $bucket = env('AWS_BUCKET', 'lms-content');

        DB::beginTransaction();

        try {
            $set = ContentSet::create([
                'title' => $data['title'],
                'status' => $data['status'] ?? 'active',
                'created_by' => auth()->id(),
                'metadata' => [
                    'country_code' => $data['country_code'] ?? null,
                    'grade_level' => $data['grade_level'] ?? null,
                    'subject' => $data['subject'] ?? null,
                ],
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->with('status', 'Failed to create content set: ' . $e->getMessage());
        }

        $docs = $request->input('docs', []);
        if (empty($docs)) {
            return redirect()
                ->route('ai.sets.show', ['set' => $set->id])
                ->with('status', 'Content set created. Now add documents.');
        }

        $createdDocIds = [];
        $errors = [];

        foreach ($docs as $i => $docRow) {
            try {
                /** @var \Illuminate\Http\UploadedFile|null $file */
                $file = $request->file("docs.$i.file");
                if (!$file) {
                    throw new \RuntimeException("Missing file for docs[$i]");
                }

                $extension = strtolower($file->getClientOriginalExtension());

                $doc = SourceDocument::create([
                    'doc_type' => $docRow['doc_type'],
                    'title' => $docRow['title'],
                    'language_code' => $docRow['language_code'] ?? null,
                    'published_year' => $docRow['published_year'] ?? null,

                    'file_format' => $extension,
                    'mime_type' => $file->getMimeType(),

                    'storage_disk' => 's3',
                    'bucket' => $bucket,
                    'storage_path' => 'TEMP',
                    'original_file_name' => $file->getClientOriginalName(),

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

                Storage::disk('s3')->putFileAs($dir, $file, $filename);

                $doc->update([
                    'storage_path' => "{$dir}/{$filename}",
                    'status' => 'pending',
                    'status_message' => 'Uploaded successfully. Ready for ingestion.',
                ]);

                ContentSetDocument::create([
                    'content_set_id' => $set->id,
                    'source_document_id' => $doc->id,
                    'sort_order' => ($i + 1) * 10,
                    'role' => $docRow['role'] ?? null,
                    'metadata' => [
                        'doc_type' => $doc->doc_type,
                    ],
                ]);

                if ($autoEnqueue) {
                    $dispatchService->dispatch($doc->fresh());
                }

                $createdDocIds[] = $doc->id;
            } catch (\Throwable $e) {
                $errors[] = "docs[$i]: " . $e->getMessage();
            }
        }

        $msg = "Content set created.";
        if ($createdDocIds) {
            $msg .= " Uploaded docs: " . implode(', ', $createdDocIds) . ".";
        }
        if ($autoEnqueue) {
            $msg .= " Enqueued for ingestion.";
        }
        if ($errors) {
            $msg .= " Some uploads failed:\n" . implode("\n", $errors);
        }

        return redirect()
            ->route('ai.sets.show', ['set' => $set->id])
            ->with('status', $msg);
    }

    public function show(ContentSet $set)
    {
        $set->load([
            'items.document' => function ($q) {
                $q->withCount([
                    'chunks',
                    'approvedChunks',
                    'pages',
                    'visuals',
                    'tables',
                    'elements',
                    'activeVisuals',
                    'activeTables',
                ]);
            },
        ]);

        $documents = SourceDocument::query()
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
            ->limit(400)
            ->get([
                'id',
                'title',
                'doc_type',
                'file_format',
                'status',
                'review_status',
                'retrieval_readiness',
                'page_count',
                'has_multimodal_content',
                'has_tables_structured',
                'has_equations',
                'metadata',
                'created_at',
                'embedded_at',
                'reviewed_at',
            ]);

        $attached = $set->items
            ->pluck('source_document_id')
            ->map(fn ($x) => (int) $x)
            ->all();

        $setStats = [
            'total_documents' => (int) $set->items->count(),
            'done_documents' => (int) $set->items->filter(fn ($item) => optional($item->document)->status === 'done')->count(),
            'processing_documents' => (int) $set->items->filter(fn ($item) => in_array(optional($item->document)->status, ['queued', 'processing'], true))->count(),
            'reviewed_documents' => (int) $set->items->filter(fn ($item) => in_array(optional($item->document)->review_status, ['reviewed', 'approved'], true))->count(),
            'approved_documents' => (int) $set->items->filter(fn ($item) => optional($item->document)->review_status === 'approved')->count(),
            'ready_documents' => (int) $set->items->filter(fn ($item) => in_array(optional($item->document)->retrieval_readiness, ['ready', 'approved'], true))->count(),
            'multimodal_documents' => (int) $set->items->filter(fn ($item) => (bool) optional($item->document)->has_multimodal_content)->count(),
            'table_ready_documents' => (int) $set->items->filter(fn ($item) => (bool) optional($item->document)->has_tables_structured)->count(),
            'equation_documents' => (int) $set->items->filter(fn ($item) => (bool) optional($item->document)->has_equations)->count(),
        ];

        return view('admin.ai.content_sets.show', compact('set', 'documents', 'attached', 'setStats'));
    }

    public function attachDocument(Request $request, ContentSet $set)
    {
        $data = $request->validate([
            'source_document_id' => 'required|integer|min:1',
            'role' => 'nullable|string|max:50',
            'sort_order' => 'nullable|integer|min:0|max:100000',
        ]);

        $docId = (int) $data['source_document_id'];

        $exists = ContentSetDocument::query()
            ->where('content_set_id', $set->id)
            ->where('source_document_id', $docId)
            ->exists();

        if ($exists) {
            return back()->with('status', 'Document already attached to this set.');
        }

        $doc = SourceDocument::query()->findOrFail($docId);

        ContentSetDocument::create([
            'content_set_id' => $set->id,
            'source_document_id' => $docId,
            'role' => $data['role'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'metadata' => [
                'doc_type' => $doc->doc_type,
                'file_format' => $doc->file_format,
            ],
        ]);

        return back()->with('status', "Document #{$docId} attached.");
    }

    public function detachDocument(ContentSet $set, ContentSetDocument $item)
    {
        if ((int) $item->content_set_id !== (int) $set->id) {
            abort(404);
        }

        $item->delete();

        return back()->with('status', 'Document detached from set.');
    }

    public function enqueueAll(ContentSet $set, DocumentIngestionDispatchService $dispatchService)
    {
        $set->load(['items.document']);

        $queued = 0;
        $skipped = 0;
        $errors = [];

        foreach ($set->items as $item) {
            $doc = $item->document;

            if (!$doc) {
                $skipped++;
                continue;
            }

            if (!$doc->storage_path || $doc->storage_path === 'TEMP') {
                $skipped++;
                continue;
            }

            if (in_array($doc->status, ['queued', 'processing'], true)) {
                $skipped++;
                continue;
            }

            try {
                $dispatchService->dispatch($doc);
                $queued++;
            } catch (\Throwable $e) {
                $errors[] = "Document #{$doc->id}: " . $e->getMessage();
            }
        }

        $message = "Enqueued {$queued} document(s). Skipped {$skipped}.";
        if (!empty($errors)) {
            $message .= " Errors: " . implode(' | ', $errors);
        }

        return back()->with('status', $message);
    }
}