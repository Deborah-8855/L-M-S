<?php

namespace App\Services\AiReview;

use App\Models\Ai\SourceChunk;
use App\Models\Ai\SourceTable;
use App\Models\Ai\SourceVisual;
use Illuminate\Support\Facades\DB;

class ChunkLinkSyncService
{
    public function syncChunkVisuals(SourceChunk $chunk, array $visualIds, string $relationType = 'supporting_figure'): void
    {
        $visualIds = $this->normalizeIds($visualIds);

        DB::table('ai.source_chunk_visuals')
            ->where('chunk_id', $chunk->id)
            ->delete();

        $rows = [];
        foreach ($visualIds as $i => $visualId) {
            $rows[] = [
                'chunk_id' => $chunk->id,
                'visual_id' => $visualId,
                'relation_type' => $relationType,
                'sort_order' => ($i + 1) * 10,
                'metadata' => json_encode([
                    'linked_by' => 'manual_review',
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if (!empty($rows)) {
            DB::table('ai.source_chunk_visuals')->insert($rows);
        }

        $this->syncChunkMetadata($chunk);
    }

    public function syncChunkTables(SourceChunk $chunk, array $tableIds, string $relationType = 'supporting_table'): void
    {
        $tableIds = $this->normalizeIds($tableIds);

        DB::table('ai.source_chunk_tables')
            ->where('chunk_id', $chunk->id)
            ->delete();

        $rows = [];
        foreach ($tableIds as $i => $tableId) {
            $rows[] = [
                'chunk_id' => $chunk->id,
                'table_id' => $tableId,
                'relation_type' => $relationType,
                'sort_order' => ($i + 1) * 10,
                'metadata' => json_encode([
                    'linked_by' => 'manual_review',
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if (!empty($rows)) {
            DB::table('ai.source_chunk_tables')->insert($rows);
        }

        $this->syncChunkMetadata($chunk);
    }

    public function attachVisualsToChunk(SourceChunk $chunk, array $visualIds, string $relationType = 'supporting_figure'): void
    {
        $visualIds = $this->normalizeIds($visualIds);

        foreach ($visualIds as $index => $visualId) {
            DB::table('ai.source_chunk_visuals')->updateOrInsert(
                [
                    'chunk_id' => $chunk->id,
                    'visual_id' => $visualId,
                    'relation_type' => $relationType,
                ],
                [
                    'sort_order' => ($index + 1) * 10,
                    'metadata' => json_encode(['linked_by' => 'manual_review']),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        $this->syncChunkMetadata($chunk);
    }

    public function attachTablesToChunk(SourceChunk $chunk, array $tableIds, string $relationType = 'supporting_table'): void
    {
        $tableIds = $this->normalizeIds($tableIds);

        foreach ($tableIds as $index => $tableId) {
            DB::table('ai.source_chunk_tables')->updateOrInsert(
                [
                    'chunk_id' => $chunk->id,
                    'table_id' => $tableId,
                    'relation_type' => $relationType,
                ],
                [
                    'sort_order' => ($index + 1) * 10,
                    'metadata' => json_encode(['linked_by' => 'manual_review']),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        $this->syncChunkMetadata($chunk);
    }

    public function detachVisualsFromChunk(SourceChunk $chunk, array $visualIds): void
    {
        $visualIds = $this->normalizeIds($visualIds);

        if (!empty($visualIds)) {
            DB::table('ai.source_chunk_visuals')
                ->where('chunk_id', $chunk->id)
                ->whereIn('visual_id', $visualIds)
                ->delete();
        }

        $this->syncChunkMetadata($chunk);
    }

    public function detachTablesFromChunk(SourceChunk $chunk, array $tableIds): void
    {
        $tableIds = $this->normalizeIds($tableIds);

        if (!empty($tableIds)) {
            DB::table('ai.source_chunk_tables')
                ->where('chunk_id', $chunk->id)
                ->whereIn('table_id', $tableIds)
                ->delete();
        }

        $this->syncChunkMetadata($chunk);
    }

    public function syncVisualChunks(SourceVisual $visual, array $chunkIds, string $relationType = 'supporting_figure'): void
    {
        $chunkIds = $this->normalizeIds($chunkIds);

        DB::table('ai.source_chunk_visuals')
            ->where('visual_id', $visual->id)
            ->delete();

        $rows = [];
        foreach ($chunkIds as $i => $chunkId) {
            $rows[] = [
                'chunk_id' => $chunkId,
                'visual_id' => $visual->id,
                'relation_type' => $relationType,
                'sort_order' => ($i + 1) * 10,
                'metadata' => json_encode(['linked_by' => 'manual_review']),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if (!empty($rows)) {
            DB::table('ai.source_chunk_visuals')->insert($rows);
        }

        foreach ($chunkIds as $chunkId) {
            $chunk = SourceChunk::query()->find($chunkId);
            if ($chunk) {
                $this->syncChunkMetadata($chunk);
            }
        }
    }

    public function syncTableChunks(SourceTable $table, array $chunkIds, string $relationType = 'supporting_table'): void
    {
        $chunkIds = $this->normalizeIds($chunkIds);

        DB::table('ai.source_chunk_tables')
            ->where('table_id', $table->id)
            ->delete();

        $rows = [];
        foreach ($chunkIds as $i => $chunkId) {
            $rows[] = [
                'chunk_id' => $chunkId,
                'table_id' => $table->id,
                'relation_type' => $relationType,
                'sort_order' => ($i + 1) * 10,
                'metadata' => json_encode(['linked_by' => 'manual_review']),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if (!empty($rows)) {
            DB::table('ai.source_chunk_tables')->insert($rows);
        }

        foreach ($chunkIds as $chunkId) {
            $chunk = SourceChunk::query()->find($chunkId);
            if ($chunk) {
                $this->syncChunkMetadata($chunk);
            }
        }
    }

    public function syncChunkMetadata(SourceChunk $chunk): void
    {
        $visualIds = DB::table('ai.source_chunk_visuals')
            ->where('chunk_id', $chunk->id)
            ->pluck('visual_id')
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->values()
            ->all();

        $tableIds = DB::table('ai.source_chunk_tables')
            ->where('chunk_id', $chunk->id)
            ->pluck('table_id')
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->values()
            ->all();

        $metadata = $chunk->metadata ?? [];
        $metadata['linked_visual_ids'] = $visualIds;
        $metadata['linked_table_ids'] = $tableIds;

        $chunk->update([
            'metadata' => $metadata,
            'updated_at' => now(),
        ]);
    }

    protected function normalizeIds(array $ids): array
    {
        return array_values(array_unique(array_filter(array_map(
            fn ($v) => is_numeric($v) ? (int) $v : null,
            $ids
        ))));
    }
}