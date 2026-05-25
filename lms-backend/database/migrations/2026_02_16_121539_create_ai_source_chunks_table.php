<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS ai;');
        Schema::create('ai.source_chunks', function (Blueprint $table) {
            $table->id(); // BIGINT

            $table->unsignedBigInteger('source_document_id');

            $table->integer('chunk_index');
            $table->string('heading')->nullable();
            $table->integer('page_start');
            $table->integer('page_end');

            $table->longText('text');
            $table->json('metadata')->nullable();

            $table->timestampsTz();

            $table->index(['source_document_id', 'chunk_index']);
            $table->index(['source_document_id', 'page_start', 'page_end']);
        });

        DB::statement('ALTER TABLE ai.source_chunks
            ADD CONSTRAINT fk_ai_chunks_doc
            FOREIGN KEY (source_document_id)
            REFERENCES ai.source_documents(id)
            ON DELETE CASCADE;
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('ai.source_chunks');
    }
};
