<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;

class ArtifactCitation extends Model
{
    protected $table = 'ai.artifact_citations';

    protected $fillable = [
        'artifact_version_id',
        'chunk_id',
        'page_start',
        'page_end',
        'snippet',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function version()
    {
        return $this->belongsTo(ArtifactVersion::class, 'artifact_version_id');
    }

    public function chunk()
    {
        return $this->belongsTo(SourceChunk::class, 'chunk_id');
    }
}