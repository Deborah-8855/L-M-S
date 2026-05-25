<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ai.source_visuals', function (Blueprint $table) {
            $table->boolean('is_manual')->default(false)->after('visual_index');

            $table->string('source_origin')->default('detected')->after('is_manual');
            // detected|manual|replacement

            $table->unsignedBigInteger('replaced_from_visual_id')->nullable()->after('source_page_id');

            $table->text('replacement_reason')->nullable()->after('reviewed_summary');

            $table->string('original_storage_disk')->nullable()->after('storage_path');
            $table->string('original_bucket')->nullable()->after('original_storage_disk');
            $table->string('original_storage_path')->nullable()->after('original_bucket');

            $table->unsignedBigInteger('last_replaced_by')->nullable()->after('reviewed_by');
            $table->timestampTz('last_replaced_at')->nullable()->after('last_replaced_by');

            $table->index(['is_manual'], 'ai_source_visuals_is_manual_idx');
            $table->index(['source_origin'], 'ai_source_visuals_source_origin_idx');
            $table->index(['replaced_from_visual_id'], 'ai_source_visuals_replaced_from_idx');
        });

        DB::statement('ALTER TABLE ai.source_visuals
            ADD CONSTRAINT fk_ai_source_visuals_replaced_from
            FOREIGN KEY (replaced_from_visual_id)
            REFERENCES ai.source_visuals(id)
            ON DELETE SET NULL;
        ');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE ai.source_visuals DROP CONSTRAINT IF EXISTS fk_ai_source_visuals_replaced_from;');

        Schema::table('ai.source_visuals', function (Blueprint $table) {
            $table->dropIndex('ai_source_visuals_is_manual_idx');
            $table->dropIndex('ai_source_visuals_source_origin_idx');
            $table->dropIndex('ai_source_visuals_replaced_from_idx');

            $table->dropColumn([
                'is_manual',
                'source_origin',
                'replaced_from_visual_id',
                'replacement_reason',
                'original_storage_disk',
                'original_bucket',
                'original_storage_path',
                'last_replaced_by',
                'last_replaced_at',
            ]);
        });
    }
};