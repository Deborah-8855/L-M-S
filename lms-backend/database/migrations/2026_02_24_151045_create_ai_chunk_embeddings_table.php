<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS ai;');

        // pgvector extension (works with pgvector/pgvector image)
        DB::statement('CREATE EXTENSION IF NOT EXISTS vector;');

        Schema::create('ai.chunk_embeddings', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('chunk_id'); // ai.source_chunks.id
            $table->string('model');                // e.g. text-embedding-3-small
            $table->unsignedSmallInteger('dims');   // e.g. 1536
            $table->boolean('is_active')->default(true);

            // Use raw "vector" type column
            // Laravel doesn't natively support this, so we add it with DB::statement below
            $table->json('metadata')->nullable();

            $table->timestampsTz();

            $table->index(['chunk_id', 'is_active']);
            $table->index(['model', 'is_active']);
        });

        // Add vector column (pgvector)
        DB::statement('ALTER TABLE ai.chunk_embeddings ADD COLUMN embedding vector(1536);');

        // FK
        DB::statement('ALTER TABLE ai.chunk_embeddings
            ADD CONSTRAINT fk_ai_chunk_embeddings_chunk
            FOREIGN KEY (chunk_id)
            REFERENCES ai.source_chunks(id)
            ON DELETE CASCADE;
        ');

        // Helpful uniqueness: only one active embedding per (chunk_id, model)
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS ai_chunk_embeddings_unique_active
            ON ai.chunk_embeddings(chunk_id, model)
            WHERE is_active = true;
        ');

        // Vector index (IVFFLAT) - good enough for MVP.
        // Note: requires ANALYZE for best results and works best once you have enough rows.
        DB::statement('CREATE INDEX IF NOT EXISTS ai_chunk_embeddings_embedding_ivfflat
            ON ai.chunk_embeddings USING ivfflat (embedding vector_l2_ops) WITH (lists = 100);
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('ai.chunk_embeddings');
        // keep extension; don't drop it in down (safe for other tables)
    }
};