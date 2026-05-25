<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SourceTableCell extends Model
{
    protected $table = 'ai.source_table_cells';

    protected $fillable = [
        'source_table_id',
        'row_index',
        'col_index',
        'row_span',
        'col_span',
        'is_header',
        'text',
        'normalized_text',
        'bbox',
        'metadata',
    ];

    protected $casts = [
        'is_header' => 'boolean',
        'bbox' => 'array',
        'metadata' => 'array',
    ];

    public function table(): BelongsTo
    {
        return $this->belongsTo(SourceTable::class, 'source_table_id');
    }
}