<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS ai;');
    
        // Note: Laravel Schema builder doesn't natively "create table in schema" cleanly,
        // but it does work when you include schema in the table name like 'ai.source_documents'
        Schema::create('ai.source_documents', function (Blueprint $table) {
            $table->id(); // BIGINT auto-increment

            // Optional multi-tenant fields (keep nullable for now)
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->unsignedBigInteger('institution_id')->nullable();

            // Document info
            $table->string('doc_type'); // syllabus|textbook|past_paper|other
            $table->string('title');
            $table->string('language_code', 10)->nullable();
            $table->integer('published_year')->nullable();

            // Storage info (MinIO/S3)
            $table->string('storage_disk')->default('s3');
            $table->string('bucket')->nullable();
            $table->string('storage_path'); // key/path in bucket
            $table->string('original_file_name')->nullable();

            // Processing status
            $table->string('status')->default('pending'); // pending|queued|processing|done|failed
            $table->text('status_message')->nullable();

            // Extra metadata (country, grade, subject...)
            $table->json('metadata')->nullable();

            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai.source_documents');
    }
};
