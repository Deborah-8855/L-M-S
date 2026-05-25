<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ai.source_documents', function (Blueprint $table) {
            $table->string('layout_version')->nullable()->after('chunking_version');
            $table->string('table_extraction_version')->nullable()->after('layout_version');
            $table->string('vision_version')->nullable()->after('table_extraction_version');

            $table->boolean('has_tables_structured')->default(false)->after('has_multimodal_content');
            $table->boolean('has_equations')->default(false)->after('has_tables_structured');

            $table->timestampTz('layout_processed_at')->nullable()->after('chunked_at');
            $table->timestampTz('tables_processed_at')->nullable()->after('layout_processed_at');
            $table->timestampTz('vision_processed_at')->nullable()->after('tables_processed_at');

            $table->timestampTz('last_reviewed_pass_at')->nullable()->after('reviewed_at');
            $table->string('retrieval_readiness')->default('draft')->after('review_status'); 
            // draft|partial|ready|approved

            $table->index(['retrieval_readiness']);
            $table->index(['has_tables_structured']);
            $table->index(['has_equations']);
        });
    }

    public function down(): void
    {
        Schema::table('ai.source_documents', function (Blueprint $table) {
            // $table->dropIndex(['retrieval_readiness']);
            // $table->dropIndex(['has_tables_structured']);
            // $table->dropIndex(['has_equations']);

            $table->dropColumn([
                'layout_version',
                'table_extraction_version',
                'vision_version',
                'has_tables_structured',
                'has_equations',
                'layout_processed_at',
                'tables_processed_at',
                'vision_processed_at',
                'last_reviewed_pass_at',
                'retrieval_readiness',
            ]);
        });
    }
};