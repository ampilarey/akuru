<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Akuru Curriculum S8 (CURRICULUM_BUILD_SPEC §10): an old outline uploaded
 * to be read into the form. The assistant proposes values, each with the
 * passage it came from; a person accepts or corrects each; only then is a
 * subject saved. The file stays on the private disk, the workspace's own.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curriculum_imports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained('curriculum_workspaces')->cascadeOnDelete();
            $t->foreignId('course_id')->constrained('curriculum_courses')->cascadeOnDelete();
            $t->foreignId('subject_id')->nullable()->constrained('curriculum_subjects')->nullOnDelete();
            $t->foreignId('run_id')->nullable()->constrained('curriculum_assistant_runs')->nullOnDelete();
            $t->string('path', 255);
            $t->string('original_name', 200);
            $t->string('mime', 100);
            $t->string('status', 10)->default('queued');
            $t->json('proposal')->nullable();
            $t->json('accepted')->nullable();
            $t->string('error', 300)->nullable();
            $t->boolean('confirmed_own')->default(false);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['workspace_id', 'course_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curriculum_imports');
    }
};
