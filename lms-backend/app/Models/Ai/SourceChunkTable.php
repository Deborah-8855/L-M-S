<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SourceChunkTable extends Model
{
    protected $table = 'ai.source_chunk_tables';

    protected $fillable = [
        'chunk_id',
        'table_id',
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

    public function table(): BelongsTo
    {
        return $this->belongsTo(SourceTable::class, 'table_id');
    }
}