<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS ai;');

        Schema::create('ai.source_pages', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('source_document_id');
            $table->integer('page_number'); // 1-based page number

            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->integer('rotation')->default(0);

            // Extracted / normalized page text if needed
            $table->longText('text_content')->nullable();

            // Quick flags
            $table->boolean('has_images')->default(false);
            $table->boolean('has_tables')->default(false);
            $table->boolean('has_diagrams')->default(false);

            // Optional rendered page image
            $table->string('render_storage_disk')->nullable();
            $table->string('render_bucket')->nullable();
            $table->string('render_path')->nullable();

            $table->json('metadata')->nullable();

            $table->timestampsTz();

            $table->unique(['source_document_id', 'page_number'], 'ai_source_pages_doc_page_unique');
            $table->index(['source_document_id']);
            $table->index(['source_document_id', 'page_number']);
        });

        DB::statement('ALTER TABLE ai.source_pages
            ADD CONSTRAINT fk_ai_source_pages_doc
            FOREIGN KEY (source_document_id)
            REFERENCES ai.source_documents(id)
            ON DELETE CASCADE;
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('ai.source_pages');
    }
};