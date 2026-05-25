<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ContentSet extends Model
{
    protected $table = 'ai.content_sets';

    protected $fillable = [
        'tenant_id',
        'institution_id',
        'title',
        'status',
        'created_by',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(ContentSetDocument::class, 'content_set_id');
    }

    public function documents(): BelongsToMany
    {
        return $this->belongsToMany(
            SourceDocument::class,
            'ai.content_set_documents',
            'content_set_id',
            'source_document_id'
        )
        ->withPivot(['id', 'sort_order', 'role', 'metadata', 'created_at', 'updated_at'])
        ->orderBy('pivot_sort_order');
    }
}