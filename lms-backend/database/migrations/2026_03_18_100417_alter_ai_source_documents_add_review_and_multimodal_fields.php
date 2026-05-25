<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ai.source_documents', function (Blueprint $table) {
            $table->integer('page_count')->nullable();

            $table->boolean('has_multimodal_content')->default(false);
            $table->string('review_status')->default('unreviewed'); // unreviewed|in_review|reviewed|approved

            $table->string('extraction_version')->nullable();
            $table->string('chunking_version')->nullable();

            $table->timestampTz('extracted_at')->nullable();
            $table->timestampTz('chunked_at')->nullable();
            $table->timestampTz('embedded_at')->nullable();

            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestampTz('reviewed_at')->nullable();

            $table->index(['review_status']);
            $table->index(['has_multimodal_content']);
        });
    }

    public function down(): void
    {
        Schema::table('ai.source_documents', function (Blueprint $table) {
            $table->dropIndex(['review_status']);
            $table->dropIndex(['has_multimodal_content']);

            $table->dropColumn([
                'page_count',
                'has_multimodal_content',
                'review_status',
                'extraction_version',
                'chunking_version',
                'extracted_at',
                'chunked_at',
                'embedded_at',
                'reviewed_by',
                'reviewed_at',
            ]);
        });
    }
};