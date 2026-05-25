<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS ai;');

        Schema::create('ai.source_visuals', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('source_document_id');
            $table->unsignedBigInteger('source_page_id')->nullable();

            $table->integer('visual_index')->default(0);

            // figure|diagram|chart|table_image|photo|map|equation_image|other
            $table->string('visual_type')->default('figure');

            $table->string('title')->nullable();
            $table->longText('caption_text')->nullable();
            $table->longText('alt_text')->nullable();         // generated summary / vision summary
            $table->longText('surrounding_text')->nullable(); // nearby text blocks for context

            $table->integer('page_start')->nullable();
            $table->integer('page_end')->nullable();

            // Bounding box on page if detected: {x0,y0,x1,y1}
            $table->json('bbox')->nullable();

            // Stored visual crop / extracted image
            $table->string('storage_disk')->nullable();
            $table->string('bucket')->nullable();
            $table->string('storage_path')->nullable();

            $table->boolean('is_active')->default(true);
            $table->string('status')->default('detected'); // detected|reviewed|approved|inactive

            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestampTz('reviewed_at')->nullable();

            $table->json('metadata')->nullable();

            $table->timestampsTz();

            $table->index(['source_document_id']);
            $table->index(['source_page_id']);
            $table->index(['source_document_id', 'page_start', 'page_end']);
            $table->index(['visual_type', 'status']);
            $table->index(['is_active']);
        });

        DB::statement('ALTER TABLE ai.source_visuals
            ADD CONSTRAINT fk_ai_source_visuals_doc
            FOREIGN KEY (source_document_id)
            REFERENCES ai.source_documents(id)
            ON DELETE CASCADE;
        ');

        DB::statement('ALTER TABLE ai.source_visuals
            ADD CONSTRAINT fk_ai_source_visuals_page
            FOREIGN KEY (source_page_id)
            REFERENCES ai.source_pages(id)
            ON DELETE SET NULL;
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('ai.source_visuals');
    }
};