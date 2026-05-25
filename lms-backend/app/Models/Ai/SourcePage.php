<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SourcePage extends Model
{
    protected $table = 'ai.source_pages';

    protected $fillable = [
        'source_document_id',
        'page_number',
        'width',
        'height',
        'rotation',
        'text_content',
        'has_images',
        'has_tables',
        'has_diagrams',
        'render_storage_disk',
        'render_bucket',
        'render_path',
        'metadata',
    ];

    protected $casts = [
        'has_images' => 'boolean',
        'has_tables' => 'boolean',
        'has_diagrams' => 'boolean',
        'metadata' => 'array',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(SourceDocument::class, 'source_document_id');
    }

    public function visuals(): HasMany
    {
        return $this->hasMany(SourceVisual::class, 'source_page_id');
    }

    public function elements(): HasMany
    {
        return $this->hasMany(SourceElement::class, 'source_page_id')
            ->orderBy('reading_order')
            ->orderBy('element_index');
    }

    public function tables(): HasMany
    {
        return $this->hasMany(SourceTable::class, 'source_page_id')
            ->orderBy('table_index');
    }

    public function chunksStartingHere(): HasMany
    {
        return $this->hasMany(SourceChunk::class, 'source_page_start_id');
    }

    public function chunksEndingHere(): HasMany
    {
        return $this->hasMany(SourceChunk::class, 'source_page_end_id');
    }
}