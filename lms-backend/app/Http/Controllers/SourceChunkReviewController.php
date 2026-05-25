<?php

namespace App\Http\Controllers;

use App\Models\Ai\SourceChunk;
use App\Models\Ai\SourceDocument;
use App\Services\AiReview\ChunkLinkSyncService;
use App\Services\AiReview\DocumentReviewStateService;
use App\Services\AiReview\EmbeddingInvalidationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SourceChunkReviewController extends Controller
{
    public function __construct(
        protected DocumentReviewStateService $documentReviewStateService,
        protected EmbeddingInvalidationService $embeddingInvalidationService,
        protected ChunkLinkSyncService $chunkLinkSyncService,
    ) {
    }

     public function show(SourceDocument $doc, SourceChunk $chunk)
    {
        $this->assertChunkBelongsToDoc($doc, $chunk);

        $chunk->load([
            'visuals' => function ($q) {
                $q->orderBy('page_start')->orderBy('visual_index');
            },
            'tables' => function ($q) {
                $q->orderBy('page_start')->orderBy('table_index');
            },
            'parent',
            'children' => function ($q) {
                $q->orderBy('sort_key')->orderBy('chunk_index');
            },
            'pageStart',
            'pageEnd',
            'elementStart',
            'elementEnd',
        ]);

        $availableVisuals = $doc->visuals()
            ->orderBy('page_start')
            ->orderBy('visual_index')
            ->get();

        $availableTables = $doc->tables()
            ->orderBy('page_start')
            ->orderBy('table_index')
            ->get();

        $availableChunks = $doc->chunks()
            ->where('id', '!=', $chunk->id)
            ->orderBy('sort_key')
            ->orderBy('chunk_index')
            ->get();

        return view('admin.ai.chunks.show', compact(
            'doc',
            'chunk',
            'availableVisuals',
            'availableTables',
            'availableChunks'
        ));
    }

    public function update(Request $request, SourceDocument $doc, SourceChunk $chunk)
    {
        $this->assertChunkBelongsToDoc($doc, $chunk);

        $data = $request->validate([
            'heading' => 'nullable|string|max:500',
            'section_path' => 'nullable|string|max:2000',
            'text' => 'required|string|min:1',
            'embedding_text' => 'nullable|string',
            'chunk_type' => 'required|string|in:section_body,exercise,worked_example,learning_objectives,summary,figure_caption,table_caption,table,page_summary,visual_summary',
            'pedagogical_role' => 'nullable|string|in:concept_explanation,worked_example,activity,assessment,summary,reference,teacher_note',
            'page_start' => 'required|integer|min:1',
            'page_end' => 'required|integer|min:1|gte:page_start',
            'is_instructional' => 'nullable|boolean',
            'is_assessment_content' => 'nullable|boolean',
            'review_priority' => 'nullable|integer|min:0|max:1000',
            'review_notes' => 'nullable|string',
            'linked_visual_ids' => 'nullable|array',
            'linked_visual_ids.*' => 'integer|min:1',
            'linked_table_ids' => 'nullable|array',
            'linked_table_ids.*' => 'integer|min:1',
        ]);

        DB::transaction(function () use ($chunk, $doc, $data) {
            $metadata = $chunk->metadata ?? [];
            $metadata['chunk_type'] = $data['chunk_type'];
            $metadata['pedagogical_role'] = $data['pedagogical_role'] ?? $chunk->pedagogical_role;
            $metadata['section_path'] = $data['section_path'] ?? $chunk->section_path;
            $metadata['is_instructional'] = $this->toBool($data['is_instructional'] ?? $chunk->is_instructional ?? true);
            $metadata['is_assessment_content'] = $this->toBool($data['is_assessment_content'] ?? $chunk->is_assessment_content ?? false);
            $metadata['review_priority'] = (int) ($data['review_priority'] ?? $chunk->review_priority ?? 0);

            $linkedVisualIds = $data['linked_visual_ids'] ?? ($metadata['linked_visual_ids'] ?? []);
            $linkedTableIds = $data['linked_table_ids'] ?? ($metadata['linked_table_ids'] ?? []);

            $metadata['linked_visual_ids'] = array_values(array_unique(array_map('intval', $linkedVisualIds)));
            $metadata['linked_table_ids'] = array_values(array_unique(array_map('intval', $linkedTableIds)));

            $metadata['embedding_text'] = $this->resolveEmbeddingText(
                $data['embedding_text'] ?? null,
                $data['text'],
                $data['heading'] ?? $chunk->heading,
                $data['section_path'] ?? $chunk->section_path,
                $metadata['linked_visual_ids'],
                $metadata['linked_table_ids'],
            );

            $chunk->update([
                'heading' => $data['heading'] ?: null,
                'section_path' => $data['section_path'] ?: null,
                'text' => trim($data['text']),
                'embedding_text' => $metadata['embedding_text'],
                'needs_reembedding' => true,
                'chunk_type' => $data['chunk_type'],
                'pedagogical_role' => $data['pedagogical_role'] ?? $chunk->pedagogical_role,
                'page_start' => (int) $data['page_start'],
                'page_end' => (int) $data['page_end'],
                'is_instructional' => $metadata['is_instructional'],
                'is_assessment_content' => $metadata['is_assessment_content'],
                'review_priority' => $metadata['review_priority'],
                'review_notes' => $data['review_notes'] ?? null,
                'token_count' => $this->estimateTokens($metadata['embedding_text']),
                'status' => 'reviewed',
                'is_active' => true,
                'metadata' => $metadata,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            if (array_key_exists('linked_visual_ids', $data)) {
                $this->chunkLinkSyncService->syncChunkVisuals($chunk, $data['linked_visual_ids'] ?? []);
            }

            if (array_key_exists('linked_table_ids', $data)) {
                $this->chunkLinkSyncService->syncChunkTables($chunk, $data['linked_table_ids'] ?? []);
            }

            $this->embeddingInvalidationService->invalidateChunk($chunk);
            $this->documentReviewStateService->markInReview($doc);
        });

        return back()->with('status', "Chunk #{$chunk->id} updated.");
    }

    public function split(Request $request, SourceDocument $doc, SourceChunk $chunk)
    {
        $this->assertChunkBelongsToDoc($doc, $chunk);

        $data = $request->validate([
            'first_text' => 'required|string|min:1',
            'second_text' => 'required|string|min:1',
            'first_embedding_text' => 'nullable|string',
            'second_embedding_text' => 'nullable|string',
            'first_heading' => 'nullable|string|max:500',
            'second_heading' => 'nullable|string|max:500',
            'section_path' => 'nullable|string|max:2000',
            'first_chunk_type' => 'nullable|string|in:section_body,exercise,worked_example,learning_objectives,summary,figure_caption,table_caption,table,page_summary,visual_summary',
            'second_chunk_type' => 'nullable|string|in:section_body,exercise,worked_example,learning_objectives,summary,figure_caption,table_caption,table,page_summary,visual_summary',
            'first_pedagogical_role' => 'nullable|string|in:concept_explanation,worked_example,activity,assessment,summary,reference,teacher_note',
            'second_pedagogical_role' => 'nullable|string|in:concept_explanation,worked_example,activity,assessment,summary,reference,teacher_note',
            'page_start' => 'nullable|integer|min:1',
            'page_end' => 'nullable|integer|min:1',
        ]);

        DB::transaction(function () use ($doc, $chunk, $data) {
            $maxChunkIndex = (int) $doc->chunks()->max('chunk_index');
            $newChunkIndex = $maxChunkIndex + 1;

            $baseMeta = $chunk->metadata ?? [];

            $firstType = $data['first_chunk_type'] ?? $chunk->chunk_type ?? ($baseMeta['chunk_type'] ?? 'section_body');
            $secondType = $data['second_chunk_type'] ?? $firstType;

            $firstRole = $data['first_pedagogical_role'] ?? $chunk->pedagogical_role ?? ($baseMeta['pedagogical_role'] ?? 'concept_explanation');
            $secondRole = $data['second_pedagogical_role'] ?? $firstRole;

            $pageStart = (int) ($data['page_start'] ?? $chunk->page_start);
            $pageEnd = (int) ($data['page_end'] ?? $chunk->page_end);
            $sectionPath = $data['section_path'] ?? $chunk->section_path;

            $originalSortKey = (int) ($chunk->sort_key ?? ($chunk->chunk_index * 10));

            $meta1 = $baseMeta;
            $meta1['chunk_type'] = $firstType;
            $meta1['pedagogical_role'] = $firstRole;
            $meta1['section_path'] = $sectionPath;
            $meta1['split_from_chunk_id'] = $chunk->id;
            $meta1['embedding_text'] = $this->resolveEmbeddingText(
                $data['first_embedding_text'] ?? null,
                $data['first_text'],
                $data['first_heading'] ?: $chunk->heading,
                $sectionPath,
                $baseMeta['linked_visual_ids'] ?? [],
                $baseMeta['linked_table_ids'] ?? [],
            );

            $meta2 = $baseMeta;
            $meta2['chunk_type'] = $secondType;
            $meta2['pedagogical_role'] = $secondRole;
            $meta2['section_path'] = $sectionPath;
            $meta2['split_from_chunk_id'] = $chunk->id;
            $meta2['embedding_text'] = $this->resolveEmbeddingText(
                $data['second_embedding_text'] ?? null,
                $data['second_text'],
                $data['second_heading'] ?: null,
                $sectionPath,
                $baseMeta['linked_visual_ids'] ?? [],
                $baseMeta['linked_table_ids'] ?? [],
            );

            $chunk->update([
                'heading' => $data['first_heading'] ?: $chunk->heading,
                'section_path' => $sectionPath,
                'text' => trim($data['first_text']),
                'embedding_text' => $meta1['embedding_text'],
                'needs_reembedding' => true,
                'chunk_type' => $firstType,
                'pedagogical_role' => $firstRole,
                'page_start' => $pageStart,
                'page_end' => $pageEnd,
                'token_count' => $this->estimateTokens($meta1['embedding_text']),
                'status' => 'reviewed',
                'is_active' => true,
                'metadata' => $meta1,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            $newChunk = SourceChunk::create([
                'source_document_id' => $doc->id,
                'chunk_index' => $newChunkIndex,
                'heading' => $data['second_heading'] ?: null,
                'section_path' => $sectionPath,
                'page_start' => $pageStart,
                'page_end' => $pageEnd,
                'text' => trim($data['second_text']),
                'embedding_text' => $meta2['embedding_text'],
                'needs_reembedding' => true,
                'metadata' => $meta2,
                'chunk_type' => $secondType,
                'pedagogical_role' => $secondRole,
                'is_instructional' => $chunk->is_instructional ?? true,
                'is_assessment_content' => $chunk->is_assessment_content ?? false,
                'status' => 'reviewed',
                'is_manual' => false,
                'is_active' => true,
                'review_notes' => 'Created by split action.',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'parent_chunk_id' => $chunk->id,
                'source_page_start_id' => $chunk->source_page_start_id,
                'source_page_end_id' => $chunk->source_page_end_id,
                'source_element_start_id' => $chunk->source_element_start_id,
                'source_element_end_id' => $chunk->source_element_end_id,
                'token_count' => $this->estimateTokens($meta2['embedding_text']),
                'sort_key' => $originalSortKey + 5,
                'review_priority' => $chunk->review_priority ?? 0,
            ]);

            $this->embeddingInvalidationService->invalidateChunks([$chunk->id, $newChunk->id]);
            $this->documentReviewStateService->markInReview($doc);
        });

        return back()->with('status', "Chunk #{$chunk->id} split successfully.");
    }

    public function merge(Request $request, SourceDocument $doc, SourceChunk $chunk)
    {
        $this->assertChunkBelongsToDoc($doc, $chunk);

        $data = $request->validate([
            'merge_with_chunk_id' => 'required|integer|min:1',
            'merged_heading' => 'nullable|string|max:500',
            'merged_section_path' => 'nullable|string|max:2000',
            'merged_embedding_text' => 'nullable|string',
            'merged_chunk_type' => 'nullable|string|in:section_body,exercise,worked_example,learning_objectives,summary,figure_caption,table_caption,table,page_summary,visual_summary',
            'merged_pedagogical_role' => 'nullable|string|in:concept_explanation,worked_example,activity,assessment,summary,reference,teacher_note',
        ]);

        $other = SourceChunk::query()->findOrFail((int) $data['merge_with_chunk_id']);
        $this->assertChunkBelongsToDoc($doc, $other);

        if ((int) $other->id === (int) $chunk->id) {
            return back()->with('status', 'Cannot merge a chunk into itself.');
        }

        DB::transaction(function () use ($doc, $chunk, $other, $data) {
            $first = $chunk->sort_key <= $other->sort_key ? $chunk : $other;
            $second = $first->id === $chunk->id ? $other : $chunk;

            $mergedText = trim(($first->text ?? '') . "\n\n" . ($second->text ?? ''));

            $mergedType = $data['merged_chunk_type']
                ?? $first->chunk_type
                ?? (($first->metadata ?? [])['chunk_type'] ?? 'section_body');

            $mergedRole = $data['merged_pedagogical_role']
                ?? $first->pedagogical_role
                ?? (($first->metadata ?? [])['pedagogical_role'] ?? 'concept_explanation');

            $mergedHeading = $data['merged_heading']
                ?: ($first->heading ?: $second->heading);

            $mergedSectionPath = $data['merged_section_path']
                ?: ($first->section_path ?: $second->section_path);

            $linkedVisualIds = array_values(array_unique(array_merge(
                $first->metadata['linked_visual_ids'] ?? [],
                $second->metadata['linked_visual_ids'] ?? [],
            )));

            $linkedTableIds = array_values(array_unique(array_merge(
                $first->metadata['linked_table_ids'] ?? [],
                $second->metadata['linked_table_ids'] ?? [],
            )));

            $embeddingText = $this->resolveEmbeddingText(
                $data['merged_embedding_text'] ?? null,
                $mergedText,
                $mergedHeading,
                $mergedSectionPath,
                $linkedVisualIds,
                $linkedTableIds,
            );

            $meta = $first->metadata ?? [];
            $meta['chunk_type'] = $mergedType;
            $meta['pedagogical_role'] = $mergedRole;
            $meta['section_path'] = $mergedSectionPath;
            $meta['embedding_text'] = $embeddingText;
            $meta['linked_visual_ids'] = $linkedVisualIds;
            $meta['linked_table_ids'] = $linkedTableIds;
            $meta['merged_chunk_ids'] = [$first->id, $second->id];

            $first->update([
                'heading' => $mergedHeading,
                'section_path' => $mergedSectionPath,
                'text' => $mergedText,
                'embedding_text' => $embeddingText,
                'needs_reembedding' => true,
                'chunk_type' => $mergedType,
                'pedagogical_role' => $mergedRole,
                'page_start' => min((int) $first->page_start, (int) $second->page_start),
                'page_end' => max((int) $first->page_end, (int) $second->page_end),
                'is_instructional' => (bool) ($first->is_instructional || $second->is_instructional),
                'is_assessment_content' => (bool) ($first->is_assessment_content || $second->is_assessment_content),
                'token_count' => $this->estimateTokens($embeddingText),
                'status' => 'reviewed',
                'is_active' => true,
                'metadata' => $meta,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            $secondMeta = $second->metadata ?? [];
            $secondMeta['merged_into_chunk_id'] = $first->id;

            $second->update([
                'status' => 'inactive',
                'is_active' => false,
                'needs_reembedding' => false,
                'review_notes' => 'Merged into chunk #' . $first->id,
                'metadata' => $secondMeta,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            $this->embeddingInvalidationService->invalidateChunks([$first->id, $second->id]);
            $this->documentReviewStateService->markInReview($doc);
        });

        return back()->with('status', 'Chunks merged successfully.');
    }

    public function storeManual(Request $request, SourceDocument $doc)
    {
        $data = $request->validate([
            'heading' => 'nullable|string|max:500',
            'section_path' => 'nullable|string|max:2000',
            'text' => 'required|string|min:1',
            'embedding_text' => 'nullable|string',
            'chunk_type' => 'required|string|in:section_body,exercise,worked_example,learning_objectives,summary,figure_caption,table_caption,table,page_summary,visual_summary',
            'pedagogical_role' => 'nullable|string|in:concept_explanation,worked_example,activity,assessment,summary,reference,teacher_note',
            'page_start' => 'required|integer|min:1',
            'page_end' => 'required|integer|min:1|gte:page_start',
            'insert_after_chunk_id' => 'nullable|integer|min:1',
            'is_instructional' => 'nullable|boolean',
            'is_assessment_content' => 'nullable|boolean',
            'review_priority' => 'nullable|integer|min:0|max:1000',
            'review_notes' => 'nullable|string',
            'linked_visual_ids' => 'nullable|array',
            'linked_visual_ids.*' => 'integer|min:1',
            'linked_table_ids' => 'nullable|array',
            'linked_table_ids.*' => 'integer|min:1',
        ]);

        DB::transaction(function () use ($doc, $data) {
            $maxChunkIndex = (int) $doc->chunks()->max('chunk_index');
            $newChunkIndex = $maxChunkIndex + 1;

            $sortKey = ((int) $doc->chunks()->max('sort_key')) + 10;

            $afterChunk = null;
            $linkedVisualIds = $data['linked_visual_ids'] ?? [];
            $linkedTableIds = $data['linked_table_ids'] ?? [];

            if (!empty($data['insert_after_chunk_id'])) {
                $afterChunk = SourceChunk::query()->findOrFail((int) $data['insert_after_chunk_id']);
                $this->assertChunkBelongsToDoc($doc, $afterChunk);
                $sortKey = ((int) $afterChunk->sort_key) + 5;

                if (empty($linkedVisualIds)) {
                    $linkedVisualIds = $afterChunk->metadata['linked_visual_ids'] ?? [];
                }
                if (empty($linkedTableIds)) {
                    $linkedTableIds = $afterChunk->metadata['linked_table_ids'] ?? [];
                }
            }

            $embeddingText = $this->resolveEmbeddingText(
                $data['embedding_text'] ?? null,
                $data['text'],
                $data['heading'] ?: null,
                $data['section_path'] ?: null,
                $linkedVisualIds,
                $linkedTableIds,
            );

            $chunk = SourceChunk::create([
                'source_document_id' => $doc->id,
                'chunk_index' => $newChunkIndex,
                'heading' => $data['heading'] ?: null,
                'section_path' => $data['section_path'] ?: null,
                'page_start' => (int) $data['page_start'],
                'page_end' => (int) $data['page_end'],
                'text' => trim($data['text']),
                'embedding_text' => $embeddingText,
                'needs_reembedding' => true,
                'metadata' => [
                    'chunk_type' => $data['chunk_type'],
                    'pedagogical_role' => $data['pedagogical_role'] ?? 'concept_explanation',
                    'section_path' => $data['section_path'] ?? null,
                    'embedding_text' => $embeddingText,
                    'created_manually' => true,
                    'linked_visual_ids' => array_values(array_unique(array_map('intval', $linkedVisualIds))),
                    'linked_table_ids' => array_values(array_unique(array_map('intval', $linkedTableIds))),
                    'is_instructional' => $this->toBool($data['is_instructional'] ?? true),
                    'is_assessment_content' => $this->toBool($data['is_assessment_content'] ?? false),
                    'review_priority' => (int) ($data['review_priority'] ?? 0),
                ],
                'chunk_type' => $data['chunk_type'],
                'pedagogical_role' => $data['pedagogical_role'] ?? 'concept_explanation',
                'is_instructional' => $this->toBool($data['is_instructional'] ?? true),
                'is_assessment_content' => $this->toBool($data['is_assessment_content'] ?? false),
                'status' => 'reviewed',
                'is_manual' => true,
                'is_active' => true,
                'review_notes' => $data['review_notes'] ?? 'Created manually.',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'parent_chunk_id' => $afterChunk?->id,
                'source_page_start_id' => null,
                'source_page_end_id' => null,
                'source_element_start_id' => null,
                'source_element_end_id' => null,
                'token_count' => $this->estimateTokens($embeddingText),
                'sort_key' => $sortKey,
                'review_priority' => (int) ($data['review_priority'] ?? 0),
            ]);

            if (!empty($linkedVisualIds)) {
                $this->chunkLinkSyncService->syncChunkVisuals($chunk, $linkedVisualIds);
            }

            if (!empty($linkedTableIds)) {
                $this->chunkLinkSyncService->syncChunkTables($chunk, $linkedTableIds);
            }

            $this->documentReviewStateService->markInReview($doc);
        });

        return back()->with('status', 'Manual chunk added.');
    }

    public function deactivate(SourceDocument $doc, SourceChunk $chunk)
    {
        $this->assertChunkBelongsToDoc($doc, $chunk);

        DB::transaction(function () use ($doc, $chunk) {
            $chunk->update([
                'status' => 'inactive',
                'is_active' => false,
                'needs_reembedding' => false,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            $this->embeddingInvalidationService->invalidateChunk($chunk);
            $this->documentReviewStateService->markInReview($doc);
        });

        return back()->with('status', "Chunk #{$chunk->id} deactivated.");
    }

    public function reactivate(SourceDocument $doc, SourceChunk $chunk)
    {
        $this->assertChunkBelongsToDoc($doc, $chunk);

        $chunk->update([
            'status' => 'reviewed',
            'is_active' => true,
            'needs_reembedding' => true,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        $this->documentReviewStateService->markInReview($doc);

        return back()->with('status', "Chunk #{$chunk->id} reactivated.");
    }

    public function approve(SourceDocument $doc, SourceChunk $chunk)
    {
        $this->assertChunkBelongsToDoc($doc, $chunk);

        $chunk->update([
            'status' => 'approved',
            'is_active' => true,
            'needs_reembedding' => true,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        $this->documentReviewStateService->markInReview($doc);

        return back()->with('status', "Chunk #{$chunk->id} approved.");
    }

    public function markDocumentReviewed(SourceDocument $doc)
    {
        $this->documentReviewStateService->markReviewed($doc, auth()->id());

        return back()->with('status', "Document #{$doc->id} marked as reviewed.");
    }

    public function markDocumentApproved(SourceDocument $doc)
    {
        $this->documentReviewStateService->markApproved($doc, auth()->id());

        return back()->with('status', "Document #{$doc->id} marked as approved.");
    }

    protected function assertChunkBelongsToDoc(SourceDocument $doc, SourceChunk $chunk): void
    {
        if ((int) $chunk->source_document_id !== (int) $doc->id) {
            abort(404);
        }
    }

    protected function estimateTokens(string $text): int
    {
        return max(1, (int) ceil(mb_strlen(trim($text)) / 4));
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

    protected function resolveEmbeddingText(
        ?string $manualEmbeddingText,
        string $text,
        ?string $heading = null,
        ?string $sectionPath = null,
        array $linkedVisualIds = [],
        array $linkedTableIds = [],
    ): string {
        $manualEmbeddingText = trim((string) $manualEmbeddingText);
        if ($manualEmbeddingText !== '') {
            return $manualEmbeddingText;
        }

        $parts = [];

        if (!empty($sectionPath)) {
            $parts[] = 'Section path: ' . trim($sectionPath) . '.';
        } elseif (!empty($heading)) {
            $parts[] = 'Heading: ' . trim($heading) . '.';
        }

        $body = trim($text);
        if ($body !== '') {
            $parts[] = $body;
        }

        if (!empty($linkedVisualIds)) {
            $parts[] = 'Linked visuals present.';
        }

        if (!empty($linkedTableIds)) {
            $parts[] = 'Linked tables present.';
        }

        return trim(implode("\n\n", $parts));
    }
}