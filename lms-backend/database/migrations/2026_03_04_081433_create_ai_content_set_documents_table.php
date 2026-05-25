<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS ai;');

        Schema::create('ai.content_set_documents', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('content_set_id');
            $table->unsignedBigInteger('source_document_id');

            // optional ordering / role flags
            $table->integer('sort_order')->default(0);
            $table->string('role')->nullable(); // e.g. "syllabus", "textbook", "past_paper" (optional)

            $table->json('metadata')->nullable();

            $table->timestampsTz();

            $table->index(['content_set_id']);
            $table->index(['source_document_id']);
            $table->unique(['content_set_id', 'source_document_id'], 'ai_content_set_docs_unique');
        });

        // FK -> ai.content_sets
        DB::statement('ALTER TABLE ai.content_set_documents
            ADD CONSTRAINT fk_ai_content_set_documents_set
            FOREIGN KEY (content_set_id)
            REFERENCES ai.content_sets(id)
            ON DELETE CASCADE;
        ');

        // FK -> ai.source_documents
        DB::statement('ALTER TABLE ai.content_set_documents
            ADD CONSTRAINT fk_ai_content_set_documents_doc
            FOREIGN KEY (source_document_id)
            REFERENCES ai.source_documents(id)
            ON DELETE CASCADE;
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('ai.content_set_documents');
    }
};