<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SourceDocument extends Model
{
    protected $table = 'ai.source_documents';

    protected $fillable = [
        'tenant_id',
        'institution_id',
        'doc_type',
        'title',
        'language_code',
        'published_year',

        'file_format',
        'mime_type',

        'storage_disk',
        'bucket',
        'storage_path',
        'original_file_name',

        'derived_preview_storage_disk',
        'derived_preview_bucket',
        'derived_preview_storage_path',

        'status',
        'status_message',
        'conversion_status',
        'conversion_message',

        'metadata',

        'page_count',
        'has_multimodal_content',
        'review_status',
        'retrieval_readiness',

        'extraction_version',
        'chunking_version',
        'layout_version',
        'table_extraction_version',
        'vision_version',

        'has_tables_structured',
        'has_equations',

        'extracted_at',
        'chunked_at',
        'layout_processed_at',
        'tables_processed_at',
        'vision_processed_at',
        'converted_at',
        'embedded_at',

        'reviewed_by',
        'reviewed_at',
        'last_reviewed_pass_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'has_multimodal_content' => 'boolean',
        'has_tables_structured' => 'boolean',
        'has_equations' => 'boolean',

        'extracted_at' => 'datetime',
        'chunked_at' => 'datetime',
        'layout_processed_at' => 'datetime',
        'tables_processed_at' => 'datetime',
        'vision_processed_at' => 'datetime',
        'converted_at' => 'datetime',
        'embedded_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'last_reviewed_pass_at' => 'datetime',
    ];

    public function chunks(): HasMany
    {
        return $this->hasMany(SourceChunk::class, 'source_document_id');
    }

    public function activeChunks(): HasMany
    {
        return $this->hasMany(SourceChunk::class, 'source_document_id')
            ->where('is_active', true);
    }

    public function approvedChunks(): HasMany
    {
        return $this->hasMany(SourceChunk::class, 'source_document_id')
            ->where('is_active', true)
            ->where('status', 'approved')
            ->orderBy('sort_key')
            ->orderBy('chunk_index');
    }

    public function pages(): HasMany
    {
        return $this->hasMany(SourcePage::class, 'source_document_id')
            ->orderBy('page_number');
    }

    public function visuals(): HasMany
    {
        return $this->hasMany(SourceVisual::class, 'source_document_id')
            ->orderBy('page_start')
            ->orderBy('visual_index');
    }

    public function activeVisuals(): HasMany
    {
        return $this->hasMany(SourceVisual::class, 'source_document_id')
            ->where('is_active', true)
            ->whereIn('status', ['reviewed', 'approved'])
            ->orderBy('page_start')
            ->orderBy('visual_index');
    }

    public function tables(): HasMany
    {
        return $this->hasMany(SourceTable::class, 'source_document_id')
            ->orderBy('page_start')
            ->orderBy('table_index');
    }

    public function activeTables(): HasMany
    {
        return $this->hasMany(SourceTable::class, 'source_document_id')
            ->where('is_active', true)
            ->whereIn('status', ['reviewed', 'approved'])
            ->orderBy('page_start')
            ->orderBy('table_index');
    }

    public function elements(): HasMany
    {
        return $this->hasMany(SourceElement::class, 'source_document_id')
            ->orderBy('page_number')
            ->orderBy('reading_order')
            ->orderBy('element_index');
    }

    public function contentSets(): BelongsToMany
    {
        return $this->belongsToMany(
            ContentSet::class,
            'ai.content_set_documents',
            'source_document_id',
            'content_set_id'
        )->withPivot(['id', 'sort_order', 'role', 'metadata', 'created_at', 'updated_at']);
    }

    public function hasPreviewFile(): bool
    {
        return !empty($this->derived_preview_storage_path);
    }

    public function isPdfLike(): bool
    {
        return in_array($this->file_format, ['pdf'], true);
    }

    public function isWordLike(): bool
    {
        return in_array($this->file_format, ['doc', 'docx'], true);
    }
}