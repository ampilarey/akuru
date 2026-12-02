<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Akuru Curriculum S4: every document made from a record — which one (D1…D5),
 * Word or PDF, the file on the private disk, and the checks as they stood
 * when it was made (CURRICULUM_BUILD_SPEC §10).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curriculum_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained('curriculum_workspaces')->cascadeOnDelete();
            $t->foreignId('course_id')->constrained('curriculum_courses')->cascadeOnDelete();
            $t->foreignId('subject_id')->nullable()->constrained('curriculum_subjects')->cascadeOnDelete();
            $t->string('type', 4);
            $t->string('format', 4);
            $t->string('path', 255);
            $t->unsignedInteger('size')->default(0);
            $t->json('checks_snapshot')->nullable();
            $t->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['workspace_id', 'subject_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curriculum_documents');
    }
};
