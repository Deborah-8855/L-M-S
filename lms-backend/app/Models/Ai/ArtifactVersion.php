<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;

class ArtifactVersion extends Model
{
    protected $table = 'ai.artifact_versions';

    protected $fillable = [
        'artifact_id',
        'model_provider',
        'model_name',
        'prompt_payload',
        'output_text',
        'output_payload',
        'status',
        'created_by',
    ];

    protected $casts = [
        'prompt_payload' => 'array',
        'output_payload' => 'array',
    ];

    public function artifact()
    {
        return $this->belongsTo(Artifact::class, 'artifact_id');
    }

    public function citations()
    {
        return $this->hasMany(ArtifactCitation::class, 'artifact_version_id');
    }
}