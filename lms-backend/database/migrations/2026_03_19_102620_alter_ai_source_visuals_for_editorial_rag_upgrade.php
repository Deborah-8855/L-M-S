<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ai.source_visuals', function (Blueprint $table) {
            $table->longText('ocr_text')->nullable()->after('alt_text');
            $table->longText('reviewed_summary')->nullable()->after('ocr_text');
            $table->longText('embedding_text')->nullable()->after('reviewed_summary');

            $table->string('pedagogical_role')->nullable()->after('visual_type');
            // core_explanation|supporting_example|activity_prompt|assessment_figure|decoration|reference

            $table->string('importance_level')->default('medium')->after('pedagogical_role');
            // low|medium|high|critical

            $table->boolean('contains_labels')->default(false)->after('importance_level');
            $table->boolean('contains_text_in_image')->default(false)->after('contains_labels');
            $table->boolean('is_decorative')->default(false)->after('contains_text_in_image');

            $table->boolean('needs_reembedding')->default(false)->after('is_decorative');

            $table->index(['pedagogical_role']);
            $table->index(['importance_level']);
            $table->index(['needs_reembedding']);
        });

        DB::statement("
            UPDATE ai.source_visuals
            SET
                embedding_text = COALESCE(caption_text, alt_text, surrounding_text),
                needs_reembedding = false
        ");
    }

    public function down(): void
    {
        Schema::table('ai.source_visuals', function (Blueprint $table) {
            $table->dropIndex(['pedagogical_role']);
            $table->dropIndex(['importance_level']);
            $table->dropIndex(['needs_reembedding']);

            $table->dropColumn([
                'ocr_text',
                'reviewed_summary',
                'embedding_text',
                'pedagogical_role',
                'importance_level',
                'contains_labels',
                'contains_text_in_image',
                'is_decorative',
                'needs_reembedding',
            ]);
        });
    }
};