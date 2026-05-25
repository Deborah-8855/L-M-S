<?php

namespace App\Services\AiReview;

use App\Models\Ai\SourceTable;
use App\Models\Ai\SourceTableCell;

class TableStructureService
{
    public function rebuildFromCells(SourceTable $table, ?int $reviewedBy = null): SourceTable
    {
        $table->load([
            'cells' => function ($q) {
                $q->orderBy('row_index')->orderBy('col_index');
            },
        ]);

        $grouped = $table->cells->groupBy('row_index')->sortKeys();

        $headers = [];
        $rows = [];

        foreach ($grouped as $cells) {
            $ordered = $cells->sortBy('col_index')->values();

            $rowValues = $ordered->map(function (SourceTableCell $cell) {
                return trim((string) ($cell->normalized_text ?: $cell->text ?: ''));
            })->all();

            $isHeaderRow = $ordered->every(fn (SourceTableCell $cell) => (bool) $cell->is_header);

            if ($isHeaderRow && empty($headers)) {
                $headers = $rowValues;
            } else {
                $rows[] = $rowValues;
            }
        }

        $normalizedText = $this->buildNormalizedTableText(
            $table->title,
            $table->caption_text,
            $headers,
            $rows
        );

        $embeddingText = $this->buildEmbeddingText(
            $table->title,
            $table->caption_text,
            $normalizedText,
            $table->reviewed_summary
        );

        $table->update([
            'headers_json' => !empty($headers) ? array_values($headers) : null,
            'rows_json' => !empty($rows) ? array_values($rows) : null,
            'normalized_text' => $normalizedText !== '' ? $normalizedText : null,
            'embedding_text' => $embeddingText !== '' ? $embeddingText : null,
            'needs_reembedding' => true,
            'status' => 'reviewed',
            'is_active' => true,
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => now(),
        ]);

        return $table->fresh(['cells']);
    }

    public function replaceCells(SourceTable $table, array $cells, ?int $reviewedBy = null): SourceTable
    {
        $table->cells()->delete();

        foreach ($cells as $cell) {
            SourceTableCell::create([
                'source_table_id' => $table->id,
                'row_index' => (int) ($cell['row_index'] ?? 0),
                'col_index' => (int) ($cell['col_index'] ?? 0),
                'row_span' => (int) ($cell['row_span'] ?? 1),
                'col_span' => (int) ($cell['col_span'] ?? 1),
                'is_header' => (bool) ($cell['is_header'] ?? false),
                'text' => $cell['text'] ?? null,
                'normalized_text' => $cell['normalized_text'] ?? ($cell['text'] ?? null),
                'bbox' => $cell['bbox'] ?? null,
                'metadata' => $cell['metadata'] ?? null,
            ]);
        }

        return $this->rebuildFromCells($table->fresh(), $reviewedBy);
    }

    public function buildEmbeddingText(
        ?string $title,
        ?string $captionText,
        ?string $normalizedText,
        ?string $reviewedSummary
    ): string {
        $parts = [];

        if (!empty($title)) {
            $parts[] = 'Table title: ' . trim($title) . '.';
        }

        if (!empty($captionText)) {
            $parts[] = 'Caption: ' . trim($captionText);
        }

        if (!empty($reviewedSummary)) {
            $parts[] = 'Reviewed summary: ' . trim($reviewedSummary);
        }

        if (!empty($normalizedText)) {
            $parts[] = trim($normalizedText);
        }

        return trim(implode("\n\n", $parts));
    }

    public function buildNormalizedTableText(
        ?string $title,
        ?string $caption,
        array $headers,
        array $rows
    ): string {
        $parts = [];

        if (!empty($title)) {
            $parts[] = 'Table title: ' . trim($title) . '.';
        }

        if (!empty($caption) && trim((string) $caption) !== trim((string) $title)) {
            $parts[] = 'Caption: ' . trim($caption) . '.';
        }

        if (!empty($headers)) {
            $parts[] = 'Columns: ' . implode(' | ', array_map('trim', $headers)) . '.';
        }

        foreach ($rows as $i => $row) {
            $parts[] = 'Row ' . ($i + 1) . ': ' . implode(' | ', array_map(
                fn ($v) => trim((string) $v),
                $row
            )) . '.';
        }

        return trim(implode("\n", $parts));
    }
}