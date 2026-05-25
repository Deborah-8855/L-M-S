<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SourceChunkVisual extends Model
{
    protected $table = 'ai.source_chunk_visuals';

    protected $fillable = [
        'chunk_id',
        'visual_id',
        'relation_type',
        'sort_order',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function chunk(): BelongsTo
    {
        return $this->belongsTo(SourceChunk::class, 'chunk_id');
    }

    public function visual(): BelongsTo
    {
        return $this->belongsTo(SourceVisual::class, 'visual_id');
    }
}