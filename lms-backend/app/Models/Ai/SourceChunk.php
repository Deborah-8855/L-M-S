<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SourceChunk extends Model
{
    protected $table = 'ai.source_chunks';

    protected $fillable = [
        'source_document_id',
        'chunk_index',
        'heading',
        'section_path',
        'page_start',
        'page_end',
        'text',
        'embedding_text',
        'needs_reembedding',
        'metadata',

        'chunk_type',
        'pedagogical_role',
        'is_instructional',
        'is_assessment_content',
        'status',
        'is_manual',
        'is_active',
        'review_notes',
        'reviewed_by',
        'reviewed_at',
        'parent_chunk_id',
        'source_page_start_id',
        'source_page_end_id',
        'source_element_start_id',
        'source_element_end_id',
        'token_count',
        'sort_key',
        'review_priority',
    ];

    protected $casts = [
        'metadata' => 'array',
        'is_manual' => 'boolean',
        'is_active' => 'boolean',
        'needs_reembedding' => 'boolean',
        'is_instructional' => 'boolean',
        'is_assessment_content' => 'boolean',
        'reviewed_at' => 'datetime',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(SourceDocument::class, 'source_document_id');
    }

    public function embeddings(): HasMany
    {
        return $this->hasMany(ChunkEmbedding::class, 'chunk_id');
    }

    public function activeEmbedding()
    {
        return $this->hasOne(ChunkEmbedding::class, 'chunk_id')
            ->where('is_active', true);
    }

    public function pageStart(): BelongsTo
    {
        return $this->belongsTo(SourcePage::class, 'source_page_start_id');
    }

    public function pageEnd(): BelongsTo
    {
        return $this->belongsTo(SourcePage::class, 'source_page_end_id');
    }

    public function elementStart(): BelongsTo
    {
        return $this->belongsTo(SourceElement::class, 'source_element_start_id');
    }

    public function elementEnd(): BelongsTo
    {
        return $this->belongsTo(SourceElement::class, 'source_element_end_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(SourceChunk::class, 'parent_chunk_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(SourceChunk::class, 'parent_chunk_id');
    }

    public function visuals(): BelongsToMany
    {
        return $this->belongsToMany(
            SourceVisual::class,
            'ai.source_chunk_visuals',
            'chunk_id',
            'visual_id'
        )->withPivot(['id', 'relation_type', 'sort_order', 'metadata', 'created_at', 'updated_at']);
    }

    public function tables(): BelongsToMany
    {
        return $this->belongsToMany(
            SourceTable::class,
            'ai.source_chunk_tables',
            'chunk_id',
            'table_id'
        )->withPivot(['id', 'relation_type', 'sort_order', 'metadata', 'created_at', 'updated_at']);
    }
}