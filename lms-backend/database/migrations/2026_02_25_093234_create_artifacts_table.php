<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS ai;');

        Schema::create('ai.artifacts', function (Blueprint $table) {
            $table->id();

            // Multi-tenant hooks (keep nullable for now)
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->unsignedBigInteger('institution_id')->nullable();

            // What this artifact is
            $table->string('artifact_type'); // notes|lesson_plan|quiz|slides|exam|...
            $table->string('title');

            // Workflow
            $table->string('status')->default('draft'); // draft|approved|published|archived
            $table->unsignedBigInteger('created_by')->nullable(); // user id (later FK)

            $table->json('metadata')->nullable(); // country/grade/subject/topic etc.

            $table->timestampsTz();

            $table->index(['artifact_type', 'status']);
            $table->index(['tenant_id', 'institution_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai.artifacts');
    }
};