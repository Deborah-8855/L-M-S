<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS ai;');

        Schema::create('ai.artifact_versions', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('artifact_id');

            // Which model generated this version
            $table->string('model_provider')->nullable(); // openai|local|deepseek
            $table->string('model_name')->nullable();     // gpt-... / llama / etc

            // Inputs/outputs (store full request + response)
            $table->json('prompt_payload')->nullable();  // retrieval params, instructions, etc
            $table->longText('output_text')->nullable(); // markdown text (MVP)
            $table->json('output_payload')->nullable();  // structured JSON later

            $table->string('status')->default('draft');  // draft|approved|published
            $table->unsignedBigInteger('created_by')->nullable();

            $table->timestampsTz();

            $table->index(['artifact_id', 'created_at']);
            $table->index(['model_provider', 'model_name']);

        });

        DB::statement('ALTER TABLE ai.artifact_versions
            ADD CONSTRAINT fk_ai_artifact_versions_artifact
            FOREIGN KEY (artifact_id)
            REFERENCES ai.artifacts(id)
            ON DELETE CASCADE;
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('ai.artifact_versions');
    }
};