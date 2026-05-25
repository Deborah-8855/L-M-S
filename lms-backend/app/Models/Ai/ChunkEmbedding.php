<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChunkEmbedding extends Model
{
    protected $table = 'ai.chunk_embeddings';

    protected $fillable = [
        'chunk_id',
        'model',
        'dims',
        'embedding',
        'is_active',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'is_active' => 'boolean',
    ];

    public function chunk(): BelongsTo
    {
        return $this->belongsTo(SourceChunk::class, 'chunk_id');
    }
}