<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;

class Artifact extends Model
{
    protected $table = 'ai.artifacts';

    protected $fillable = [
        'tenant_id',
        'institution_id',
        'artifact_type',
        'title',
        'status',
        'created_by',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function versions()
    {
        return $this->hasMany(ArtifactVersion::class, 'artifact_id');
    }

    public function latestVersion()
    {
        return $this->hasOne(ArtifactVersion::class, 'artifact_id')->latestOfMany();
    }
}