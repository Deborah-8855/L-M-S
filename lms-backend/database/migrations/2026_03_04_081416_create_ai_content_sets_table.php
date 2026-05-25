<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS ai;');

        Schema::create('ai.content_sets', function (Blueprint $table) {
            $table->id();

            // Multi-tenant hooks (nullable for now)
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->unsignedBigInteger('institution_id')->nullable();

            // Human label
            $table->string('title'); // e.g. "ET Grade 8 Social Studies (Syllabus + Textbook)"

            // Workflow (optional now, useful later)
            $table->string('status')->default('active'); // active|archived
            $table->unsignedBigInteger('created_by')->nullable();

            // Metadata: grade/subject/country, policy rules, etc.
            $table->json('metadata')->nullable();

            $table->timestampsTz();

            $table->index(['tenant_id', 'institution_id']);
            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai.content_sets');
    }
};