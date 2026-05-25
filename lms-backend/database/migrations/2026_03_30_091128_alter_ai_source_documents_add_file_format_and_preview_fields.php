<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ai.source_documents', function (Blueprint $table) {
            $table->string('file_format', 20)->nullable()->after('published_year');
            // pdf|doc|docx

            $table->string('mime_type')->nullable()->after('file_format');

            $table->string('conversion_status')->nullable()->after('status_message');
            // pending|queued|processing|done|failed

            $table->text('conversion_message')->nullable()->after('conversion_status');

            $table->string('derived_preview_storage_disk')->nullable()->after('storage_path');
            $table->string('derived_preview_bucket')->nullable()->after('derived_preview_storage_disk');
            $table->string('derived_preview_storage_path')->nullable()->after('derived_preview_bucket');

            $table->timestampTz('converted_at')->nullable()->after('vision_processed_at');

            $table->index(['file_format'], 'ai_source_documents_file_format_idx');
            $table->index(['mime_type'], 'ai_source_documents_mime_type_idx');
            $table->index(['conversion_status'], 'ai_source_documents_conversion_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('ai.source_documents', function (Blueprint $table) {
            $table->dropIndex('ai_source_documents_file_format_idx');
            $table->dropIndex('ai_source_documents_mime_type_idx');
            $table->dropIndex('ai_source_documents_conversion_status_idx');

            $table->dropColumn([
                'file_format',
                'mime_type',
                'conversion_status',
                'conversion_message',
                'derived_preview_storage_disk',
                'derived_preview_bucket',
                'derived_preview_storage_path',
                'converted_at',
            ]);
        });
    }
};