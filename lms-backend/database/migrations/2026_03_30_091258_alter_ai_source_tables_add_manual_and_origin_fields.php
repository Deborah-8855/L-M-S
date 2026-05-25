<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ai.source_tables', function (Blueprint $table) {
            $table->boolean('is_manual')->default(false)->after('table_index');

            $table->string('source_origin')->default('detected')->after('is_manual');
            // detected|manual

            $table->decimal('structure_confidence', 5, 2)->nullable()->after('importance_level');

            $table->index(['is_manual'], 'ai_source_tables_is_manual_idx');
            $table->index(['source_origin'], 'ai_source_tables_source_origin_idx');
        });
    }

    public function down(): void
    {
        Schema::table('ai.source_tables', function (Blueprint $table) {
            $table->dropIndex('ai_source_tables_is_manual_idx');
            $table->dropIndex('ai_source_tables_source_origin_idx');

            $table->dropColumn([
                'is_manual',
                'source_origin',
                'structure_confidence',
            ]);
        });
    }
};