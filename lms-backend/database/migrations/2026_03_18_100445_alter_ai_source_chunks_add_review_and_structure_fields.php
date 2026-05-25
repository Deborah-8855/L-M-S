<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ai.source_chunks', function (Blueprint $table) {
            $table->string('chunk_type')->default('section_body');
            $table->string('status')->default('draft'); // draft|reviewed|approved|inactive

            $table->boolean('is_manual')->default(false);
            $table->boolean('is_active')->default(true);

            $table->text('review_notes')->nullable();

            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestampTz('reviewed_at')->nullable();

            $table->unsignedBigInteger('parent_chunk_id')->nullable();

            $table->unsignedBigInteger('source_page_start_id')->nullable();
            $table->unsignedBigInteger('source_page_end_id')->nullable();

            $table->integer('token_count')->nullable();
            $table->integer('sort_key')->default(0);

            $table->index(['status']);
            $table->index(['is_active']);
            $table->index(['chunk_type']);
            $table->index(['source_document_id', 'sort_key']);
            $table->index(['parent_chunk_id']);
        });

        // Backfill existing rows
        DB::statement("
            UPDATE ai.source_chunks
            SET
                chunk_type = COALESCE(NULLIF(metadata->>'chunk_type', ''), 'section_body'),
                status = 'approved',
                is_manual = false,
                is_active = true,
                sort_key = chunk_index * 10
        ");

        DB::statement('ALTER TABLE ai.source_chunks
            ADD CONSTRAINT fk_ai_source_chunks_parent
            FOREIGN KEY (parent_chunk_id)
            REFERENCES ai.source_chunks(id)
            ON DELETE SET NULL;
        ');

        DB::statement('ALTER TABLE ai.source_chunks
            ADD CONSTRAINT fk_ai_source_chunks_page_start
            FOREIGN KEY (source_page_start_id)
            REFERENCES ai.source_pages(id)
            ON DELETE SET NULL;
        ');

        DB::statement('ALTER TABLE ai.source_chunks
            ADD CONSTRAINT fk_ai_source_chunks_page_end
            FOREIGN KEY (source_page_end_id)
            REFERENCES ai.source_pages(id)
            ON DELETE SET NULL;
        ');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE ai.source_chunks DROP CONSTRAINT IF EXISTS fk_ai_source_chunks_parent;');
        DB::statement('ALTER TABLE ai.source_chunks DROP CONSTRAINT IF EXISTS fk_ai_source_chunks_page_start;');
        DB::statement('ALTER TABLE ai.source_chunks DROP CONSTRAINT IF EXISTS fk_ai_source_chunks_page_end;');

        Schema::table('ai.source_chunks', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['is_active']);
            $table->dropIndex(['chunk_type']);
            $table->dropIndex(['source_document_id', 'sort_key']);
            $table->dropIndex(['parent_chunk_id']);

            $table->dropColumn([
                'chunk_type',
                'status',
                'is_manual',
                'is_active',
                'review_notes',
                'reviewed_by',
                'reviewed_at',
                'parent_chunk_id',
                'source_page_start_id',
                'source_page_end_id',
                'token_count',
                'sort_key',
            ]);
        });
    }
};