<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SourceElement extends Model
{
    protected $table = 'ai.source_elements';

    protected $fillable = [
        'source_document_id',
        'source_page_id',
        'parent_element_id',
        'element_index',
        'page_number',
        'element_type',
        'hierarchy_path',
        'heading_level',
        'title',
        'text',
        'normalized_text',
        'bbox',
        'reading_order',
        'is_structural',
        'is_instructional',
        'is_assessment_content',
        'status',
        'reviewed_by',
        'reviewed_at',
        'metadata',
    ];

    protected $casts = [
        'bbox' => 'array',
        'metadata' => 'array',
        'is_structural' => 'boolean',
        'is_instructional' => 'boolean',
        'is_assessment_content' => 'boolean',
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

    public function parent(): BelongsTo
    {
        return $this->belongsTo(SourceElement::class, 'parent_element_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(SourceElement::class, 'parent_element_id');
    }

    public function tables(): HasMany
    {
        return $this->hasMany(SourceTable::class, 'source_element_id');
    }
}