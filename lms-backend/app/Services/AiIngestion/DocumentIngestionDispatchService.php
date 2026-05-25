<?php

namespace App\Services\AiIngestion;

use App\Models\Ai\SourceDocument;
use App\Services\Mq\RabbitMqPublisher;

class DocumentIngestionDispatchService
{
    public function __construct(
        protected RabbitMqPublisher $publisher
    ) {
    }

    public function dispatch(SourceDocument $document): void
    {
        $payload = [
            'doc_id' => $document->id,
            'storage_disk' => $document->storage_disk,
            'bucket' => $document->bucket,
            'storage_path' => $document->storage_path,
            'doc_type' => $document->doc_type,
            'input_format' => $document->file_format ?: $this->inferFormat($document),
            'mime_type' => $document->mime_type,
            'metadata' => $document->metadata ?? [],
        ];

        $document->update([
            'status' => 'queued',
            'status_message' => 'Queued for ingestion',
            'review_status' => 'unreviewed',
            'retrieval_readiness' => 'draft',
        ]);

        $this->publisher->publish('ingest_document', $payload);
    }

    protected function inferFormat(SourceDocument $document): string
    {
        $name = strtolower((string) $document->original_file_name);

        if (str_ends_with($name, '.docx')) {
            return 'docx';
        }

        if (str_ends_with($name, '.doc')) {
            return 'doc';
        }

        return 'pdf';
    }
}