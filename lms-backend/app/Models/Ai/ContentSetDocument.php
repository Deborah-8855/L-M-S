<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentSetDocument extends Model
{
    protected $table = 'ai.content_set_documents';

    protected $fillable = [
        'content_set_id',
        'source_document_id',
        'sort_order',
        'role',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function contentSet(): BelongsTo
    {
        return $this->belongsTo(ContentSet::class, 'content_set_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(SourceDocument::class, 'source_document_id');
    }
}