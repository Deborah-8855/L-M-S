<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS ai;');

        Schema::create('ai.source_chunk_tables', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('chunk_id');
            $table->unsignedBigInteger('table_id');

            $table->string('relation_type')->default('supporting_table');
            // supporting_table|primary_table|derived_summary|caption_for

            $table->integer('sort_order')->default(0);
            $table->json('metadata')->nullable();

            $table->timestampsTz();

            $table->index(['chunk_id']);
            $table->index(['table_id']);
            $table->unique(
                ['chunk_id', 'table_id', 'relation_type'],
                'ai_source_chunk_tables_unique'
            );
        });

        DB::statement('ALTER TABLE ai.source_chunk_tables
            ADD CONSTRAINT fk_ai_source_chunk_tables_chunk
            FOREIGN KEY (chunk_id)
            REFERENCES ai.source_chunks(id)
            ON DELETE CASCADE;
        ');

        DB::statement('ALTER TABLE ai.source_chunk_tables
            ADD CONSTRAINT fk_ai_source_chunk_tables_table
            FOREIGN KEY (table_id)
            REFERENCES ai.source_tables(id)
            ON DELETE CASCADE;
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('ai.source_chunk_tables');
    }
};