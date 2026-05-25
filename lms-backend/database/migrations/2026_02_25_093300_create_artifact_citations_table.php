<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS ai;');

        Schema::create('ai.artifact_citations', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('artifact_version_id');
            $table->unsignedBigInteger('chunk_id'); // ai.source_chunks.id

            $table->integer('page_start')->nullable();
            $table->integer('page_end')->nullable();

            // Optional: store a short snippet/quote that was used
            $table->text('snippet')->nullable();

            $table->json('metadata')->nullable(); // heading, chunk_type, scores, etc

            $table->timestampsTz();

            $table->index(['artifact_version_id']);
            $table->index(['chunk_id']);
        });

        DB::statement('ALTER TABLE ai.artifact_citations
            ADD CONSTRAINT fk_ai_artifact_citations_version
            FOREIGN KEY (artifact_version_id)
            REFERENCES ai.artifact_versions(id)
            ON DELETE CASCADE;
        ');

        DB::statement('ALTER TABLE ai.artifact_citations
            ADD CONSTRAINT fk_ai_artifact_citations_chunk
            FOREIGN KEY (chunk_id)
            REFERENCES ai.source_chunks(id)
            ON DELETE CASCADE;
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('ai.artifact_citations');
    }
};