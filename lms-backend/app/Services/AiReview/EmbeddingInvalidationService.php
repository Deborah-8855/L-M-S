<?php

namespace App\Services\AiReview;

use App\Models\Ai\SourceChunk;
use App\Models\Ai\SourceTable;
use App\Models\Ai\SourceVisual;
use Illuminate\Support\Facades\DB;

class EmbeddingInvalidationService
{
    public function invalidateChunks(array $chunkIds): void
    {
        $chunkIds = $this->normalizeIds($chunkIds);

        if (empty($chunkIds)) {
            return;
        }

        DB::table('ai.source_chunks')
            ->whereIn('id', $chunkIds)
            ->update([
                'needs_reembedding' => true,
                'updated_at' => now(),
            ]);

        DB::table('ai.chunk_embeddings')
            ->whereIn('chunk_id', $chunkIds)
            ->where('is_active', true)
            ->update([
                'is_active' => false,
                'updated_at' => now(),
            ]);
    }

    public function invalidateChunk(SourceChunk $chunk): void
    {
        $this->invalidateChunks([$chunk->id]);
    }

    public function invalidateForVisual(SourceVisual $visual): array
    {
        $chunkIds = DB::table('ai.source_chunk_visuals')
            ->where('visual_id', $visual->id)
            ->pluck('chunk_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $this->invalidateChunks($chunkIds);

        return $chunkIds;
    }

    public function invalidateForTable(SourceTable $table): array
    {
        $chunkIds = DB::table('ai.source_chunk_tables')
            ->where('table_id', $table->id)
            ->pluck('chunk_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $this->invalidateChunks($chunkIds);

        return $chunkIds;
    }

    public function invalidateForElement(int $elementId): array
    {
        $chunkIds = DB::table('ai.source_chunks')
            ->where(function ($q) use ($elementId) {
                $q->where('source_element_start_id', $elementId)
                  ->orWhere('source_element_end_id', $elementId);
            })
            ->pluck('id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $this->invalidateChunks($chunkIds);

        return $chunkIds;
    }

    protected function normalizeIds(array $ids): array
    {
        return array_values(array_unique(array_filter(array_map(
            fn ($v) => is_numeric($v) ? (int) $v : null,
            $ids
        ))));
    }
}