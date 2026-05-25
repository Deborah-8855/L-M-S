<?php

namespace App\Http\Controllers;

use App\Models\Ai\SourceDocument;
use App\Models\Ai\SourceVisual;
use App\Services\AiReview\ChunkLinkSyncService;
use App\Services\AiReview\DocumentReviewStateService;
use App\Services\AiReview\EmbeddingInvalidationService;
use App\Services\AiReview\VisualStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SourceVisualReviewController extends Controller
{
    public function __construct(
        protected DocumentReviewStateService $documentReviewStateService,
        protected EmbeddingInvalidationService $embeddingInvalidationService,
        protected ChunkLinkSyncService $chunkLinkSyncService,
        protected VisualStorageService $visualStorageService,
    ) {
    }

    public function show(SourceDocument $doc, SourceVisual $visual)
    {
        $this->assertVisualBelongsToDoc($doc, $visual);

        $visual->load([
            'chunks' => function ($q) {
                $q->orderBy('sort_key')->orderBy('chunk_index');
            },
            'page',
            'replacedFrom',
            'replacements',
        ]);

        $availableChunks = $doc->chunks()
            ->where('is_active', true)
            ->orderBy('sort_key')
            ->orderBy('chunk_index')
            ->get();

        return view('admin.ai.visuals.show', compact('doc', 'visual', 'availableChunks'));
    }

    public function update(Request $request, SourceDocument $doc, SourceVisual $visual)
    {
        $this->assertVisualBelongsToDoc($doc, $visual);

        $data = $request->validate([
            'title' => 'nullable|string|max:500',
            'caption_text' => 'nullable|string',
            'alt_text' => 'nullable|string',
            'ocr_text' => 'nullable|string',
            'reviewed_summary' => 'nullable|string',
            'embedding_text' => 'nullable|string',
            'visual_type' => 'required|string|in:figure,diagram,chart,photo,map,table_image,equation_image,other',
            'pedagogical_role' => 'nullable|string|in:core_explanation,supporting_example,activity_prompt,assessment_figure,decoration,reference',
            'importance_level' => 'required|string|in:low,medium,high,critical',
            'page_start' => 'required|integer|min:1',
            'page_end' => 'required|integer|min:1|gte:page_start',
            'contains_labels' => 'nullable|boolean',
            'contains_text_in_image' => 'nullable|boolean',
            'is_decorative' => 'nullable|boolean',
            'review_notes' => 'nullable|string',
            'chunk_ids' => 'nullable|array',
            'chunk_ids.*' => 'integer|min:1',
            'relation_type' => 'nullable|string|max:50',
        ]);

        DB::transaction(function () use ($doc, $visual, $data) {
            $metadata = $visual->metadata ?? [];
            $metadata['review_notes'] = $data['review_notes'] ?? null;

            $embeddingText = $this->resolveVisualEmbeddingText(
                $data['embedding_text'] ?? null,
                $data['title'] ?? null,
                $data['caption_text'] ?? null,
                $data['reviewed_summary'] ?? null,
                $data['ocr_text'] ?? null,
                $visual->surrounding_text
            );

            $visual->update([
                'title' => $data['title'] ?: null,
                'caption_text' => $data['caption_text'] ?: null,
                'alt_text' => $data['alt_text'] ?: null,
                'ocr_text' => $data['ocr_text'] ?: null,
                'reviewed_summary' => $data['reviewed_summary'] ?: null,
                'embedding_text' => $embeddingText,
                'visual_type' => $data['visual_type'],
                'pedagogical_role' => $data['pedagogical_role'] ?? $visual->pedagogical_role,
                'importance_level' => $data['importance_level'],
                'page_start' => (int) $data['page_start'],
                'page_end' => (int) $data['page_end'],
                'contains_labels' => $this->toBool($data['contains_labels'] ?? $visual->contains_labels ?? false),
                'contains_text_in_image' => $this->toBool($data['contains_text_in_image'] ?? $visual->contains_text_in_image ?? false),
                'is_decorative' => $this->toBool($data['is_decorative'] ?? $visual->is_decorative ?? false),
                'needs_reembedding' => true,
                'is_active' => true,
                'status' => 'reviewed',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'metadata' => $metadata,
            ]);

            if (!empty($data['chunk_ids'] ?? [])) {
                $this->chunkLinkSyncService->syncVisualChunks(
                    $visual,
                    $data['chunk_ids'],
                    $data['relation_type'] ?? 'supporting_figure'
                );
            } else {
                foreach ($visual->chunks as $chunk) {
                    $this->chunkLinkSyncService->syncChunkMetadata($chunk);
                }
            }

            $this->embeddingInvalidationService->invalidateForVisual($visual);
            $this->documentReviewStateService->markInReview($doc);
        });

        return back()->with('status', "Visual #{$visual->id} updated.");
    }

    public function storeManual(Request $request, SourceDocument $doc)
    {
        $data = $request->validate([
            'image' => 'required|file|image|max:20480',
            'title' => 'nullable|string|max:500',
            'caption_text' => 'nullable|string',
            'alt_text' => 'nullable|string',
            'ocr_text' => 'nullable|string',
            'reviewed_summary' => 'nullable|string',
            'embedding_text' => 'nullable|string',
            'visual_type' => 'required|string|in:figure,diagram,chart,photo,map,table_image,equation_image,other',
            'pedagogical_role' => 'nullable|string|in:core_explanation,supporting_example,activity_prompt,assessment_figure,decoration,reference',
            'importance_level' => 'required|string|in:low,medium,high,critical',
            'page_start' => 'required|integer|min:1',
            'page_end' => 'required|integer|min:1|gte:page_start',
            'contains_labels' => 'nullable|boolean',
            'contains_text_in_image' => 'nullable|boolean',
            'is_decorative' => 'nullable|boolean',
            'chunk_ids' => 'nullable|array',
            'chunk_ids.*' => 'integer|min:1',
            'relation_type' => 'nullable|string|max:50',
            'review_notes' => 'nullable|string',
            'bbox' => 'nullable|array',
        ]);

        $visual = DB::transaction(function () use ($doc, $data) {
            $storage = $this->visualStorageService->storeManualVisualImage($doc, $data['image']);

            $embeddingText = $this->resolveVisualEmbeddingText(
                $data['embedding_text'] ?? null,
                $data['title'] ?? null,
                $data['caption_text'] ?? null,
                $data['reviewed_summary'] ?? null,
                $data['ocr_text'] ?? null,
                null
            );

            $nextVisualIndex = ((int) $doc->visuals()->max('visual_index')) + 1;

            $visual = SourceVisual::create([
                'source_document_id' => $doc->id,
                'source_page_id' => null,
                'visual_index' => $nextVisualIndex,
                'is_manual' => true,
                'source_origin' => 'manual',
                'visual_type' => $data['visual_type'],
                'pedagogical_role' => $data['pedagogical_role'] ?? null,
                'importance_level' => $data['importance_level'],
                'title' => $data['title'] ?: null,
                'caption_text' => $data['caption_text'] ?: null,
                'alt_text' => $data['alt_text'] ?: null,
                'ocr_text' => $data['ocr_text'] ?: null,
                'reviewed_summary' => $data['reviewed_summary'] ?: null,
                'embedding_text' => $embeddingText,
                'surrounding_text' => null,
                'page_start' => (int) $data['page_start'],
                'page_end' => (int) $data['page_end'],
                'bbox' => $data['bbox'] ?? null,
                'storage_disk' => $storage['storage_disk'],
                'bucket' => $storage['bucket'],
                'storage_path' => $storage['storage_path'],
                'contains_labels' => $this->toBool($data['contains_labels'] ?? false),
                'contains_text_in_image' => $this->toBool($data['contains_text_in_image'] ?? false),
                'is_decorative' => $this->toBool($data['is_decorative'] ?? false),
                'needs_reembedding' => true,
                'is_active' => true,
                'status' => 'reviewed',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'metadata' => [
                    'review_notes' => $data['review_notes'] ?? null,
                    'created_manually' => true,
                ],
            ]);

            if (!empty($data['chunk_ids'] ?? [])) {
                $this->chunkLinkSyncService->syncVisualChunks(
                    $visual,
                    $data['chunk_ids'],
                    $data['relation_type'] ?? 'supporting_figure'
                );
            }

            $this->embeddingInvalidationService->invalidateForVisual($visual);
            $this->documentReviewStateService->markInReview($doc, [
                'has_multimodal_content' => true,
            ]);

            return $visual;
        });

        return redirect()
                ->route('ai.docs.visuals.show', ['doc' => $doc->id, 'visual' => $visual->id])
                ->with('status', "Manual visual #{$visual->id} created.");
    }

    public function replaceImage(Request $request, SourceDocument $doc, SourceVisual $visual)
    {
        $this->assertVisualBelongsToDoc($doc, $visual);

        $data = $request->validate([
            'replacement_image' => 'required|file|image|max:20480',
            'replacement_reason' => 'nullable|string',
        ]);

        DB::transaction(function () use ($doc, $visual, $data) {
            $this->visualStorageService->replaceVisualImage(
                $visual,
                $data['replacement_image'],
                auth()->id(),
                $data['replacement_reason'] ?? null
            );

            $this->embeddingInvalidationService->invalidateForVisual($visual);
            $this->documentReviewStateService->markInReview($doc, [
                'has_multimodal_content' => true,
            ]);
        });

        return back()->with('status', "Visual #{$visual->id} image replaced.");
    }

    public function approve(SourceDocument $doc, SourceVisual $visual)
    {
        $this->assertVisualBelongsToDoc($doc, $visual);

        DB::transaction(function () use ($doc, $visual) {
            $visual->update([
                'status' => 'approved',
                'is_active' => true,
                'needs_reembedding' => true,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            foreach ($visual->chunks as $chunk) {
                $this->chunkLinkSyncService->syncChunkMetadata($chunk);
            }

            $this->embeddingInvalidationService->invalidateForVisual($visual);
            $this->documentReviewStateService->markInReview($doc);
        });

        return back()->with('status', "Visual #{$visual->id} approved.");
    }

    public function deactivate(SourceDocument $doc, SourceVisual $visual)
    {
        $this->assertVisualBelongsToDoc($doc, $visual);

        DB::transaction(function () use ($doc, $visual) {
            $visual->update([
                'status' => 'inactive',
                'is_active' => false,
                'needs_reembedding' => false,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            foreach ($visual->chunks as $chunk) {
                $this->chunkLinkSyncService->syncChunkMetadata($chunk);
            }

            $this->embeddingInvalidationService->invalidateForVisual($visual);
            $this->documentReviewStateService->markInReview($doc);
        });

        return back()->with('status', "Visual #{$visual->id} deactivated.");
    }

    public function reactivate(SourceDocument $doc, SourceVisual $visual)
    {
        $this->assertVisualBelongsToDoc($doc, $visual);

        DB::transaction(function () use ($doc, $visual) {
            $visual->update([
                'status' => 'reviewed',
                'is_active' => true,
                'needs_reembedding' => true,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            foreach ($visual->chunks as $chunk) {
                $this->chunkLinkSyncService->syncChunkMetadata($chunk);
            }

            $this->embeddingInvalidationService->invalidateForVisual($visual);
            $this->documentReviewStateService->markInReview($doc);
        });

        return back()->with('status', "Visual #{$visual->id} reactivated.");
    }

    public function preview(SourceDocument $doc, SourceVisual $visual): StreamedResponse
    {
        $this->assertVisualBelongsToDoc($doc, $visual);

        $disk = $visual->storage_disk ?: ($doc->storage_disk ?? 's3');
        $path = $visual->storage_path;

        abort_unless($path, 404, 'Visual preview not available.');

        if (!Storage::disk($disk)->exists($path)) {
            abort(404, 'Visual preview file not found in storage.');
        }

        $stream = Storage::disk($disk)->readStream($path);

        if ($stream === false) {
            abort(404, 'Unable to read visual preview.');
        }

        return response()->stream(function () use ($stream) {
            fpassthru($stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => Storage::disk($disk)->mimeType($path) ?: 'image/png',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    protected function assertVisualBelongsToDoc(SourceDocument $doc, SourceVisual $visual): void
    {
        if ((int) $visual->source_document_id !== (int) $doc->id) {
            abort(404);
        }
    }

    protected function toBool($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_string($value)) {
            return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
        }

        return (bool) $value;
    }

    protected function resolveVisualEmbeddingText(
        ?string $manualEmbeddingText,
        ?string $title,
        ?string $captionText,
        ?string $reviewedSummary,
        ?string $ocrText,
        ?string $surroundingText
    ): string {
        $manualEmbeddingText = trim((string) $manualEmbeddingText);
        if ($manualEmbeddingText !== '') {
            return $manualEmbeddingText;
        }

        $parts = [];

        if (!empty($title)) {
            $parts[] = 'Visual title: ' . trim($title) . '.';
        }

        if (!empty($captionText)) {
            $parts[] = 'Caption: ' . trim($captionText);
        }

        if (!empty($reviewedSummary)) {
            $parts[] = 'Reviewed summary: ' . trim($reviewedSummary);
        }

        if (!empty($ocrText)) {
            $parts[] = 'OCR text: ' . trim($ocrText);
        }

        if (!empty($surroundingText)) {
            $parts[] = 'Nearby text: ' . trim($surroundingText);
        }

        return trim(implode("\n\n", $parts));
    }
}