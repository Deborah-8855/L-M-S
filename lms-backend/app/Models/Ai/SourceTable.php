<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SourceTable extends Model
{
    protected $table = 'ai.source_tables';

    protected $fillable = [
        'source_document_id',
        'source_page_id',
        'source_element_id',

        'table_index',
        'is_manual',
        'source_origin',

        'page_start',
        'page_end',

        'title',
        'caption_text',
        'bbox',

        'headers_json',
        'rows_json',
        'normalized_text',
        'reviewed_summary',
        'embedding_text',

        'table_type',
        'pedagogical_role',
        'importance_level',
        'structure_confidence',

        'is_active',
        'needs_reembedding',
        'status',
        'reviewed_by',
        'reviewed_at',
        'metadata',
    ];

    protected $casts = [
        'bbox' => 'array',
        'headers_json' => 'array',
        'rows_json' => 'array',
        'metadata' => 'array',
        'is_manual' => 'boolean',
        'is_active' => 'boolean',
        'needs_reembedding' => 'boolean',
        'structure_confidence' => 'decimal:2',
        'reviewed_at' => 'datetime',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(SourceDocument::class, 'source_document_id');
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(SourcePage::class, 'source_page_id');
    }

    public function element(): BelongsTo
    {
        return $this->belongsTo(SourceElement::class, 'source_element_id');
    }

    public function cells(): HasMany
    {
        return $this->hasMany(SourceTableCell::class, 'source_table_id')
            ->orderBy('row_index')
            ->orderBy('col_index');
    }

    public function chunks(): BelongsToMany
    {
        return $this->belongsToMany(
            SourceChunk::class,
            'ai.source_chunk_tables',
            'table_id',
            'chunk_id'
        )->withPivot(['id', 'relation_type', 'sort_order', 'metadata', 'created_at', 'updated_at']);
    }

    public function isManualTable(): bool
    {
        return (bool) $this->is_manual || $this->source_origin === 'manual';
    }
}