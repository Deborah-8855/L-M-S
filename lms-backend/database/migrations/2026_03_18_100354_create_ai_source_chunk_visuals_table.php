<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS ai;');

        Schema::create('ai.source_chunk_visuals', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('chunk_id');
            $table->unsignedBigInteger('visual_id');

            // inline_reference|primary_figure|supporting_figure|caption_for|derived_summary
            $table->string('relation_type')->default('supporting_figure');
            $table->integer('sort_order')->default(0);

            $table->json('metadata')->nullable();

            $table->timestampsTz();

            $table->index(['chunk_id']);
            $table->index(['visual_id']);
            $table->unique(['chunk_id', 'visual_id', 'relation_type'], 'ai_source_chunk_visuals_unique');
        });

        DB::statement('ALTER TABLE ai.source_chunk_visuals
            ADD CONSTRAINT fk_ai_source_chunk_visuals_chunk
            FOREIGN KEY (chunk_id)
            REFERENCES ai.source_chunks(id)
            ON DELETE CASCADE;
        ');

        DB::statement('ALTER TABLE ai.source_chunk_visuals
            ADD CONSTRAINT fk_ai_source_chunk_visuals_visual
            FOREIGN KEY (visual_id)
            REFERENCES ai.source_visuals(id)
            ON DELETE CASCADE;
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('ai.source_chunk_visuals');
    }
};