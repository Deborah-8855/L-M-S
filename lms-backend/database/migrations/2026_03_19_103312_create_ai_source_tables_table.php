<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS ai;');

        Schema::create('ai.source_tables', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('source_document_id');
            $table->unsignedBigInteger('source_page_id')->nullable();
            $table->unsignedBigInteger('source_element_id')->nullable();

            $table->integer('table_index')->default(0);
            $table->integer('page_start')->nullable();
            $table->integer('page_end')->nullable();

            $table->string('title')->nullable();
            $table->longText('caption_text')->nullable();

            $table->json('bbox')->nullable();

            $table->json('headers_json')->nullable();
            $table->json('rows_json')->nullable();

            $table->longText('normalized_text')->nullable();
            $table->longText('reviewed_summary')->nullable();
            $table->longText('embedding_text')->nullable();

            $table->string('table_type')->default('data_table');
            // data_table|comparison_table|schedule|grading_scheme|formula_table|marking_scheme|other

            $table->string('pedagogical_role')->nullable();
            $table->string('importance_level')->default('medium');

            $table->boolean('is_active')->default(true);
            $table->boolean('needs_reembedding')->default(false);

            $table->string('status')->default('detected');
            // detected|reviewed|approved|inactive

            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestampTz('reviewed_at')->nullable();

            $table->json('metadata')->nullable();

            $table->timestampsTz();

            $table->index(['source_document_id']);
            $table->index(['source_page_id']);
            $table->index(['source_element_id']);
            $table->index(['table_type', 'status']);
            $table->index(['is_active']);
            $table->index(['needs_reembedding']);
        });

        DB::statement('ALTER TABLE ai.source_tables
            ADD CONSTRAINT fk_ai_source_tables_doc
            FOREIGN KEY (source_document_id)
            REFERENCES ai.source_documents(id)
            ON DELETE CASCADE;
        ');

        DB::statement('ALTER TABLE ai.source_tables
            ADD CONSTRAINT fk_ai_source_tables_page
            FOREIGN KEY (source_page_id)
            REFERENCES ai.source_pages(id)
            ON DELETE SET NULL;
        ');

        DB::statement('ALTER TABLE ai.source_tables
            ADD CONSTRAINT fk_ai_source_tables_element
            FOREIGN KEY (source_element_id)
            REFERENCES ai.source_elements(id)
            ON DELETE SET NULL;
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('ai.source_tables');
    }
};