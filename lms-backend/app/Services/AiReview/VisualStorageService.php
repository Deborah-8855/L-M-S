<?php

namespace App\Services\AiReview;

use App\Models\Ai\SourceDocument;
use App\Models\Ai\SourceVisual;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class VisualStorageService
{
    public function storeManualVisualImage(
        SourceDocument $document,
        UploadedFile $file,
        ?string $disk = null,
        ?string $bucket = null
    ): array {
        $disk = $disk ?: ($document->storage_disk ?: 's3');
        $bucket = $bucket ?: ($document->bucket ?: env('AWS_BUCKET', 'lms-content'));

        $extension = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = Str::uuid()->toString() . '.' . $extension;
        $dir = "ai-docs/{$document->id}/visuals/manual";
        $path = "{$dir}/{$filename}";

        Storage::disk($disk)->putFileAs($dir, $file, $filename);

        return [
            'storage_disk' => $disk,
            'bucket' => $bucket,
            'storage_path' => $path,
        ];
    }

    public function replaceVisualImage(
        SourceVisual $visual,
        UploadedFile $file,
        ?int $replacedBy = null,
        ?string $reason = null
    ): array {
        $document = $visual->document;
        $disk = $visual->storage_disk ?: ($document?->storage_disk ?: 's3');
        $bucket = $visual->bucket ?: ($document?->bucket ?: env('AWS_BUCKET', 'lms-content'));

        $extension = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = now()->format('Ymd_His') . '_' . Str::uuid()->toString() . '.' . $extension;
        $dir = "ai-docs/{$visual->source_document_id}/visuals/replacements/{$visual->id}";
        $path = "{$dir}/{$filename}";

        Storage::disk($disk)->putFileAs($dir, $file, $filename);

        $originalStorageDisk = $visual->original_storage_disk ?: $visual->storage_disk;
        $originalBucket = $visual->original_bucket ?: $visual->bucket;
        $originalStoragePath = $visual->original_storage_path ?: $visual->storage_path;

        $metadata = $visual->metadata ?? [];
        $metadata['replacement_history'] = $metadata['replacement_history'] ?? [];
        $metadata['replacement_history'][] = [
            'old_storage_disk' => $visual->storage_disk,
            'old_bucket' => $visual->bucket,
            'old_storage_path' => $visual->storage_path,
            'new_storage_disk' => $disk,
            'new_bucket' => $bucket,
            'new_storage_path' => $path,
            'reason' => $reason,
            'replaced_by' => $replacedBy,
            'replaced_at' => now()->toIso8601String(),
        ];

        $payload = [
            'storage_disk' => $disk,
            'bucket' => $bucket,
            'storage_path' => $path,
            'original_storage_disk' => $originalStorageDisk,
            'original_bucket' => $originalBucket,
            'original_storage_path' => $originalStoragePath,
            'source_origin' => 'replacement',
            'replacement_reason' => $reason,
            'last_replaced_by' => $replacedBy,
            'last_replaced_at' => now(),
            'needs_reembedding' => true,
            'metadata' => $metadata,
        ];

        $visual->update($payload);

        return $payload;
    }
}