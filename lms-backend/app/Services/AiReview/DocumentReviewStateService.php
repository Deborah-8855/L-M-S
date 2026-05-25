<?php

namespace App\Services\AiReview;

use App\Models\Ai\SourceDocument;

class DocumentReviewStateService
{
    public function markInReview(SourceDocument $document, array $extra = []): void
    {
        $payload = array_merge([
            'review_status' => 'in_review',
            'retrieval_readiness' => 'partial',
            'last_reviewed_pass_at' => now(),
        ], $extra);

        $document->update($payload);
    }

    public function markReviewed(SourceDocument $document, ?int $reviewedBy = null, array $extra = []): void
    {
        $payload = array_merge([
            'review_status' => 'reviewed',
            'retrieval_readiness' => 'ready',
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => now(),
            'last_reviewed_pass_at' => now(),
        ], $extra);

        $document->update($payload);
    }

    public function markApproved(SourceDocument $document, ?int $reviewedBy = null, array $extra = []): void
    {
        $payload = array_merge([
            'review_status' => 'approved',
            'retrieval_readiness' => 'approved',
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => now(),
            'last_reviewed_pass_at' => now(),
        ], $extra);

        $document->update($payload);
    }

    public function markStale(SourceDocument $document, array $extra = []): void
    {
        $payload = array_merge([
            'retrieval_readiness' => 'partial',
            'last_reviewed_pass_at' => now(),
        ], $extra);

        $document->update($payload);
    }
}