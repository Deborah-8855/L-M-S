<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS ai;');

        Schema::create('ai.source_table_cells', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('source_table_id');

            $table->integer('row_index');
            $table->integer('col_index');

            $table->integer('row_span')->default(1);
            $table->integer('col_span')->default(1);

            $table->boolean('is_header')->default(false);

            $table->longText('text')->nullable();
            $table->longText('normalized_text')->nullable();

            $table->json('bbox')->nullable();
            $table->json('metadata')->nullable();

            $table->timestampsTz();

            $table->index(['source_table_id']);
            $table->index(['source_table_id', 'row_index', 'col_index']);
            $table->unique(
                ['source_table_id', 'row_index', 'col_index'],
                'ai_source_table_cells_unique_position'
            );
        });

        DB::statement('ALTER TABLE ai.source_table_cells
            ADD CONSTRAINT fk_ai_source_table_cells_table
            FOREIGN KEY (source_table_id)
            REFERENCES ai.source_tables(id)
            ON DELETE CASCADE;
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('ai.source_table_cells');
    }
};