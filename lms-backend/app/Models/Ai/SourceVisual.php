<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SourceVisual extends Model
{
    protected $table = 'ai.source_visuals';

    protected $fillable = [
        'source_document_id',
        'source_page_id',
        'replaced_from_visual_id',

        'visual_index',
        'is_manual',
        'source_origin',

        'visual_type',
        'pedagogical_role',
        'importance_level',

        'title',
        'caption_text',
        'alt_text',
        'ocr_text',
        'reviewed_summary',
        'embedding_text',
        'replacement_reason',
        'surrounding_text',

        'page_start',
        'page_end',
        'bbox',

        'storage_disk',
        'bucket',
        'storage_path',

        'original_storage_disk',
        'original_bucket',
        'original_storage_path',

        'contains_labels',
        'contains_text_in_image',
        'is_decorative',
        'needs_reembedding',
        'is_active',
        'status',

        'reviewed_by',
        'reviewed_at',
        'last_replaced_by',
        'last_replaced_at',

        'metadata',
    ];

    protected $casts = [
        'bbox' => 'array',
        'metadata' => 'array',
        'is_manual' => 'boolean',
        'is_active' => 'boolean',
        'contains_labels' => 'boolean',
        'contains_text_in_image' => 'boolean',
        'is_decorative' => 'boolean',
        'needs_reembedding' => 'boolean',
        'reviewed_at' => 'datetime',
        'last_replaced_at' => 'datetime',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(SourceDocument::class, 'source_document_id');
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(SourcePage::class, 'source_page_id');
    }

    public function replacedFrom(): BelongsTo
    {
        return $this->belongsTo(SourceVisual::class, 'replaced_from_visual_id');
    }

    public function replacements(): HasMany
    {
        return $this->hasMany(SourceVisual::class, 'replaced_from_visual_id');
    }

    public function chunks(): BelongsToMany
    {
        return $this->belongsToMany(
            SourceChunk::class,
            'ai.source_chunk_visuals',
            'visual_id',
            'chunk_id'
        )->withPivot(['id', 'relation_type', 'sort_order', 'metadata', 'created_at', 'updated_at']);
    }

    public function isReplacement(): bool
    {
        return $this->source_origin === 'replacement';
    }

    public function isManualVisual(): bool
    {
        return (bool) $this->is_manual || $this->source_origin === 'manual';
    }
}