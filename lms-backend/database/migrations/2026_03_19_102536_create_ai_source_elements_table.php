<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS ai;');

        Schema::create('ai.source_elements', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('source_document_id');
            $table->unsignedBigInteger('source_page_id')->nullable();
            $table->unsignedBigInteger('parent_element_id')->nullable();

            $table->integer('element_index')->default(0);
            $table->integer('page_number')->nullable();

            $table->string('element_type');
            // heading|subheading|paragraph|list|list_item|table|figure|caption|equation|activity|question|answer|note|callout|example

            $table->string('hierarchy_path')->nullable();
            $table->unsignedInteger('heading_level')->nullable();

            $table->string('title')->nullable();
            $table->longText('text')->nullable();
            $table->longText('normalized_text')->nullable();

            $table->json('bbox')->nullable();
            $table->integer('reading_order')->default(0);

            $table->boolean('is_structural')->default(false);
            $table->boolean('is_instructional')->default(true);
            $table->boolean('is_assessment_content')->default(false);

            $table->string('status')->default('detected');
            // detected|reviewed|approved|inactive

            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestampTz('reviewed_at')->nullable();

            $table->json('metadata')->nullable();

            $table->timestampsTz();

            $table->index(['source_document_id']);
            $table->index(['source_page_id']);
            $table->index(['parent_element_id']);
            $table->index(['source_document_id', 'page_number']);
            $table->index(['source_document_id', 'element_index']);
            $table->index(['element_type', 'status']);
        });

        DB::statement('ALTER TABLE ai.source_elements
            ADD CONSTRAINT fk_ai_source_elements_doc
            FOREIGN KEY (source_document_id)
            REFERENCES ai.source_documents(id)
            ON DELETE CASCADE;
        ');

        DB::statement('ALTER TABLE ai.source_elements
            ADD CONSTRAINT fk_ai_source_elements_page
            FOREIGN KEY (source_page_id)
            REFERENCES ai.source_pages(id)
            ON DELETE SET NULL;
        ');

        DB::statement('ALTER TABLE ai.source_elements
            ADD CONSTRAINT fk_ai_source_elements_parent
            FOREIGN KEY (parent_element_id)
            REFERENCES ai.source_elements(id)
            ON DELETE SET NULL;
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('ai.source_elements');
    }
};