<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS ai;');

        Schema::table('ai.artifact_citations', function (Blueprint $table) {
            // Used to associate a citation to a sub-part of the artifact output
            // examples: "notes:intro", "q_12", "section_a:q_3"
            $table->string('ref_key', 120)->nullable()->after('chunk_id');
        });

        DB::statement('CREATE INDEX IF NOT EXISTS ai_artifact_citations_ref_key_idx
            ON ai.artifact_citations(ref_key);
        ');
    }

    public function down(): void
    {
        Schema::table('ai.artifact_citations', function (Blueprint $table) {
            $table->dropColumn('ref_key');
        });
    }
};