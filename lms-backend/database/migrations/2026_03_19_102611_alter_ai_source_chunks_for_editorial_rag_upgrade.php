<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ai.source_chunks', function (Blueprint $table) {
            $table->string('section_path')->nullable()->after('heading');
            $table->unsignedBigInteger('source_element_start_id')->nullable()->after('source_page_end_id');
            $table->unsignedBigInteger('source_element_end_id')->nullable()->after('source_element_start_id');

            $table->longText('embedding_text')->nullable()->after('text');
            $table->boolean('needs_reembedding')->default(false)->after('embedding_text');

            $table->string('pedagogical_role')->nullable()->after('chunk_type');
            // concept_explanation|worked_example|activity|assessment|summary|reference|teacher_note

            $table->boolean('is_instructional')->default(true)->after('pedagogical_role');
            $table->boolean('is_assessment_content')->default(false)->after('is_instructional');

            $table->integer('review_priority')->default(0)->after('sort_key');

            $table->index(['needs_reembedding']);
            $table->index(['pedagogical_role']);
            $table->index(['is_instructional']);
            $table->index(['is_assessment_content']);
        });

        DB::statement('ALTER TABLE ai.source_chunks
            ADD CONSTRAINT fk_ai_source_chunks_element_start
            FOREIGN KEY (source_element_start_id)
            REFERENCES ai.source_elements(id)
            ON DELETE SET NULL;
        ');

        DB::statement('ALTER TABLE ai.source_chunks
            ADD CONSTRAINT fk_ai_source_chunks_element_end
            FOREIGN KEY (source_element_end_id)
            REFERENCES ai.source_elements(id)
            ON DELETE SET NULL;
        ');

        DB::statement("
            UPDATE ai.source_chunks
            SET
                embedding_text = text,
                needs_reembedding = false,
                is_instructional = true,
                is_assessment_content = CASE
                    WHEN chunk_type IN ('exercise') THEN true
                    ELSE false
                END
        ");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE ai.source_chunks DROP CONSTRAINT IF EXISTS fk_ai_source_chunks_element_start;');
        DB::statement('ALTER TABLE ai.source_chunks DROP CONSTRAINT IF EXISTS fk_ai_source_chunks_element_end;');

        Schema::table('ai.source_chunks', function (Blueprint $table) {
            $table->dropIndex(['needs_reembedding']);
            $table->dropIndex(['pedagogical_role']);
            $table->dropIndex(['is_instructional']);
            $table->dropIndex(['is_assessment_content']);

            $table->dropColumn([
                'section_path',
                'source_element_start_id',
                'source_element_end_id',
                'embedding_text',
                'needs_reembedding',
                'pedagogical_role',
                'is_instructional',
                'is_assessment_content',
                'review_priority',
            ]);
        });
    }
};