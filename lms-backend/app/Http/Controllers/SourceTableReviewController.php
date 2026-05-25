<?php

namespace App\Http\Controllers;

use App\Models\Ai\SourceDocument;
use App\Models\Ai\SourceTable;
use App\Models\Ai\SourceTableCell;
use App\Services\AiReview\ChunkLinkSyncService;
use App\Services\AiReview\DocumentReviewStateService;
use App\Services\AiReview\EmbeddingInvalidationService;
use App\Services\AiReview\TableStructureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SourceTableReviewController extends Controller
{
    public function __construct(
        protected DocumentReviewStateService $documentReviewStateService,
        protected EmbeddingInvalidationService $embeddingInvalidationService,
        protected ChunkLinkSyncService $chunkLinkSyncService,
        protected TableStructureService $tableStructureService,
    ) {
    }

    public function show(SourceDocument $doc, SourceTable $table)
    {
        $this->assertTableBelongsToDoc($doc, $table);

        $table->load([
            'cells' => function ($q) {
                $q->orderBy('row_index')->orderBy('col_index');
            },
            'chunks' => function ($q) {
                $q->orderBy('sort_key')->orderBy('chunk_index');
            },
            'page',
            'element',
        ]);

        $availableChunks = $doc->chunks()
            ->where('is_active', true)
            ->orderBy('sort_key')
            ->orderBy('chunk_index')
            ->get();

        return view('admin.ai.tables.show', compact('doc', 'table', 'availableChunks'));
    }

    public function update(Request $request, SourceDocument $doc, SourceTable $table)
    {
        $this->assertTableBelongsToDoc($doc, $table);

        $data = $request->validate([
            'title' => 'nullable|string|max:500',
            'caption_text' => 'nullable|string',
            'normalized_text' => 'nullable|string',
            'reviewed_summary' => 'nullable|string',
            'embedding_text' => 'nullable|string',
            'table_type' => 'required|string|in:data_table,comparison_table,schedule,grading_scheme,formula_table,marking_scheme,other',
            'pedagogical_role' => 'nullable|string|in:concept_explanation,worked_example,activity,assessment,summary,reference,teacher_note',
            'importance_level' => 'required|string|in:low,medium,high,critical',
            'structure_confidence' => 'nullable|numeric|min:0|max:100',
            'page_start' => 'required|integer|min:1',
            'page_end' => 'required|integer|min:1|gte:page_start',
            'review_notes' => 'nullable|string',
            'chunk_ids' => 'nullable|array',
            'chunk_ids.*' => 'integer|min:1',
            'relation_type' => 'nullable|string|max:50',
        ]);

        DB::transaction(function () use ($doc, $table, $data) {
            $metadata = $table->metadata ?? [];
            $metadata['review_notes'] = $data['review_notes'] ?? null;

            $embeddingText = trim((string) ($data['embedding_text'] ?? ''));
            if ($embeddingText === '') {
                $embeddingText = $this->tableStructureService->buildEmbeddingText(
                    $data['title'] ?? null,
                    $data['caption_text'] ?? null,
                    $data['normalized_text'] ?? null,
                    $data['reviewed_summary'] ?? null
                );
            }

            $table->update([
                'title' => $data['title'] ?: null,
                'caption_text' => $data['caption_text'] ?: null,
                'normalized_text' => $data['normalized_text'] ?: null,
                'reviewed_summary' => $data['reviewed_summary'] ?: null,
                'embedding_text' => $embeddingText,
                'table_type' => $data['table_type'],
                'pedagogical_role' => $data['pedagogical_role'] ?? $table->pedagogical_role,
                'importance_level' => $data['importance_level'],
                'structure_confidence' => $data['structure_confidence'] ?? $table->structure_confidence,
                'page_start' => (int) $data['page_start'],
                'page_end' => (int) $data['page_end'],
                'needs_reembedding' => true,
                'is_active' => true,
                'status' => 'reviewed',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'metadata' => $metadata,
            ]);

            if (!empty($data['chunk_ids'] ?? [])) {
                $this->chunkLinkSyncService->syncTableChunks(
                    $table,
                    $data['chunk_ids'],
                    $data['relation_type'] ?? 'supporting_table'
                );
            } else {
                foreach ($table->chunks as $chunk) {
                    $this->chunkLinkSyncService->syncChunkMetadata($chunk);
                }
            }

            $this->embeddingInvalidationService->invalidateForTable($table);
            $this->documentReviewStateService->markInReview($doc, [
                'has_tables_structured' => true,
            ]);
        });

        return back()->with('status', "Table #{$table->id} updated.");
    }

    public function storeManual(Request $request, SourceDocument $doc)
    {
        $data = $request->validate([
            'title' => 'nullable|string|max:500',
            'caption_text' => 'nullable|string',
            'reviewed_summary' => 'nullable|string',
            'embedding_text' => 'nullable|string',
            'table_type' => 'required|string|in:data_table,comparison_table,schedule,grading_scheme,formula_table,marking_scheme,other',
            'pedagogical_role' => 'nullable|string|in:concept_explanation,worked_example,activity,assessment,summary,reference,teacher_note',
            'importance_level' => 'required|string|in:low,medium,high,critical',
            'structure_confidence' => 'nullable|numeric|min:0|max:100',
            'page_start' => 'required|integer|min:1',
            'page_end' => 'required|integer|min:1|gte:page_start',
            'bbox' => 'nullable|array',
            'review_notes' => 'nullable|string',
            'chunk_ids' => 'nullable|array',
            'chunk_ids.*' => 'integer|min:1',
            'relation_type' => 'nullable|string|max:50',

            'cells' => 'required|array|min:1',
            'cells.*.row_index' => 'required|integer|min:0',
            'cells.*.col_index' => 'required|integer|min:0',
            'cells.*.row_span' => 'nullable|integer|min:1|max:100',
            'cells.*.col_span' => 'nullable|integer|min:1|max:100',
            'cells.*.is_header' => 'nullable|boolean',
            'cells.*.text' => 'nullable|string',
            'cells.*.normalized_text' => 'nullable|string',
            'cells.*.bbox' => 'nullable|array',
            'cells.*.metadata' => 'nullable|array',
        ]);

        $this->assertUniqueCellPositions($data['cells']);

        $table = DB::transaction(function () use ($doc, $data) {
            $nextTableIndex = ((int) $doc->tables()->max('table_index')) + 1;

            $table = SourceTable::create([
                'source_document_id' => $doc->id,
                'source_page_id' => null,
                'source_element_id' => null,
                'table_index' => $nextTableIndex,
                'is_manual' => true,
                'source_origin' => 'manual',
                'page_start' => (int) $data['page_start'],
                'page_end' => (int) $data['page_end'],
                'title' => $data['title'] ?: null,
                'caption_text' => $data['caption_text'] ?: null,
                'bbox' => $data['bbox'] ?? null,
                'table_type' => $data['table_type'],
                'pedagogical_role' => $data['pedagogical_role'] ?? null,
                'importance_level' => $data['importance_level'],
                'structure_confidence' => $data['structure_confidence'] ?? null,
                'is_active' => true,
                'needs_reembedding' => true,
                'status' => 'reviewed',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'metadata' => [
                    'review_notes' => $data['review_notes'] ?? null,
                    'created_manually' => true,
                ],
            ]);

            $this->tableStructureService->replaceCells($table, $data['cells'], auth()->id());

            if (!empty($data['reviewed_summary'] ?? null) || !empty($data['embedding_text'] ?? null)) {
                $table->update([
                    'reviewed_summary' => $data['reviewed_summary'] ?: null,
                    'embedding_text' => trim((string) ($data['embedding_text'] ?? '')) !== ''
                        ? trim((string) $data['embedding_text'])
                        : $table->embedding_text,
                ]);
            }

            if (!empty($data['chunk_ids'] ?? [])) {
                $this->chunkLinkSyncService->syncTableChunks(
                    $table,
                    $data['chunk_ids'],
                    $data['relation_type'] ?? 'supporting_table'
                );
            }

            $this->embeddingInvalidationService->invalidateForTable($table);
            $this->documentReviewStateService->markInReview($doc, [
                'has_tables_structured' => true,
                'has_multimodal_content' => true,
            ]);

            return $table->fresh(['cells']);
        });

       return redirect()
            ->route('ai.docs.tables.show', ['doc' => $doc->id, 'table' => $table->id])
            ->with('status', "Manual table #{$table->id} created.");
    }

    public function updateCells(Request $request, SourceDocument $doc, SourceTable $table)
    {
        $this->assertTableBelongsToDoc($doc, $table);

        $data = $request->validate([
            'cells' => 'required|array|min:1',
            'cells.*.id' => 'required|integer|min:1',
            'cells.*.text' => 'nullable|string',
            'cells.*.normalized_text' => 'nullable|string',
            'cells.*.is_header' => 'nullable|boolean',
            'cells.*.row_span' => 'nullable|integer|min:1|max:100',
            'cells.*.col_span' => 'nullable|integer|min:1|max:100',
        ]);

        DB::transaction(function () use ($doc, $table, $data) {
            $cellIds = collect($data['cells'])->pluck('id')->map(fn ($v) => (int) $v)->all();

            $existingCells = SourceTableCell::query()
                ->where('source_table_id', $table->id)
                ->whereIn('id', $cellIds)
                ->get()
                ->keyBy('id');

            foreach ($data['cells'] as $cellRow) {
                $cell = $existingCells->get((int) $cellRow['id']);
                if (!$cell) {
                    continue;
                }

                $normalized = trim((string) ($cellRow['normalized_text'] ?? ''));
                if ($normalized === '') {
                    $normalized = trim((string) ($cellRow['text'] ?? ''));
                }

                $cell->update([
                    'text' => array_key_exists('text', $cellRow) ? $cellRow['text'] : $cell->text,
                    'normalized_text' => $normalized !== '' ? $normalized : null,
                    'is_header' => $this->toBool($cellRow['is_header'] ?? $cell->is_header),
                    'row_span' => (int) ($cellRow['row_span'] ?? $cell->row_span ?? 1),
                    'col_span' => (int) ($cellRow['col_span'] ?? $cell->col_span ?? 1),
                ]);
            }

            $this->tableStructureService->rebuildFromCells($table, auth()->id());

            foreach ($table->chunks as $chunk) {
                $this->chunkLinkSyncService->syncChunkMetadata($chunk);
            }

            $this->embeddingInvalidationService->invalidateForTable($table);
            $this->documentReviewStateService->markInReview($doc, [
                'has_tables_structured' => true,
            ]);
        });

        return back()->with('status', "Table #{$table->id} cells updated.");
    }

    public function replaceCells(Request $request, SourceDocument $doc, SourceTable $table)
    {
        $this->assertTableBelongsToDoc($doc, $table);

        $data = $request->validate([
            'cells' => 'required|array|min:1',
            'cells.*.row_index' => 'required|integer|min:0',
            'cells.*.col_index' => 'required|integer|min:0',
            'cells.*.row_span' => 'nullable|integer|min:1|max:100',
            'cells.*.col_span' => 'nullable|integer|min:1|max:100',
            'cells.*.is_header' => 'nullable|boolean',
            'cells.*.text' => 'nullable|string',
            'cells.*.normalized_text' => 'nullable|string',
            'cells.*.bbox' => 'nullable|array',
            'cells.*.metadata' => 'nullable|array',
        ]);

        $this->assertUniqueCellPositions($data['cells']);

        DB::transaction(function () use ($doc, $table, $data) {
            $this->tableStructureService->replaceCells($table, $data['cells'], auth()->id());

            foreach ($table->chunks as $chunk) {
                $this->chunkLinkSyncService->syncChunkMetadata($chunk);
            }

            $this->embeddingInvalidationService->invalidateForTable($table);
            $this->documentReviewStateService->markInReview($doc, [
                'has_tables_structured' => true,
            ]);
        });

        return back()->with('status', "Table #{$table->id} cells replaced.");
    }

    public function approve(SourceDocument $doc, SourceTable $table)
    {
        $this->assertTableBelongsToDoc($doc, $table);

        DB::transaction(function () use ($doc, $table) {
            $table->update([
                'status' => 'approved',
                'is_active' => true,
                'needs_reembedding' => true,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            foreach ($table->chunks as $chunk) {
                $this->chunkLinkSyncService->syncChunkMetadata($chunk);
            }

            $this->embeddingInvalidationService->invalidateForTable($table);
            $this->documentReviewStateService->markInReview($doc, [
                'has_tables_structured' => true,
            ]);
        });

        return back()->with('status', "Table #{$table->id} approved.");
    }

    public function deactivate(SourceDocument $doc, SourceTable $table)
    {
        $this->assertTableBelongsToDoc($doc, $table);

        DB::transaction(function () use ($doc, $table) {
            $table->update([
                'status' => 'inactive',
                'is_active' => false,
                'needs_reembedding' => false,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            foreach ($table->chunks as $chunk) {
                $this->chunkLinkSyncService->syncChunkMetadata($chunk);
            }

            $this->embeddingInvalidationService->invalidateForTable($table);
            $this->documentReviewStateService->markInReview($doc);
        });

        return back()->with('status', "Table #{$table->id} deactivated.");
    }

    public function reactivate(SourceDocument $doc, SourceTable $table)
    {
        $this->assertTableBelongsToDoc($doc, $table);

        DB::transaction(function () use ($doc, $table) {
            $table->update([
                'status' => 'reviewed',
                'is_active' => true,
                'needs_reembedding' => true,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            foreach ($table->chunks as $chunk) {
                $this->chunkLinkSyncService->syncChunkMetadata($chunk);
            }

            $this->embeddingInvalidationService->invalidateForTable($table);
            $this->documentReviewStateService->markInReview($doc, [
                'has_tables_structured' => true,
            ]);
        });

        return back()->with('status', "Table #{$table->id} reactivated.");
    }

    protected function assertTableBelongsToDoc(SourceDocument $doc, SourceTable $table): void
    {
        if ((int) $table->source_document_id !== (int) $doc->id) {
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

    protected function assertUniqueCellPositions(array $cells): void
    {
        $seen = [];

        foreach ($cells as $index => $cell) {
            $row = (int) ($cell['row_index'] ?? 0);
            $col = (int) ($cell['col_index'] ?? 0);
            $key = $row . '-' . $col;

            if (array_key_exists($key, $seen)) {
                $first = $seen[$key] + 1; // human-friendly index

                throw ValidationException::withMessages([
                    "cells.$index.row_index" => "Duplicate cell position r{$row} c{$col} (first seen in cell #{$first}). Use unique row/col combinations.",
                    "cells.$index.col_index" => "Duplicate cell position r{$row} c{$col} (first seen in cell #{$first}). Use unique row/col combinations.",
                ]);
            }

            $seen[$key] = $index;
        }
    }
}
