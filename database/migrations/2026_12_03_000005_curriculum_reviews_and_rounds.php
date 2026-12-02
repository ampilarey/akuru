<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Akuru Curriculum S6 (CURRICULUM_BUILD_SPEC §10): review comments from the
 * faculty, the committee on courses and the MQA, with replies and status;
 * and revision rounds that assign subjects to members with a due date.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curriculum_reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained('curriculum_workspaces')->cascadeOnDelete();
            $t->foreignId('course_id')->constrained('curriculum_courses')->cascadeOnDelete();
            $t->foreignId('subject_id')->nullable()->constrained('curriculum_subjects')->nullOnDelete();
            $t->foreignId('round_id')->nullable();
            $t->string('body', 10);
            $t->text('comment');
            $t->string('status', 10)->default('open');
            $t->text('reply')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('replied_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('replied_at')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->timestamps();
            $t->index(['workspace_id', 'course_id', 'status']);
        });

        Schema::create('curriculum_rounds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained('curriculum_workspaces')->cascadeOnDelete();
            $t->foreignId('course_id')->constrained('curriculum_courses')->cascadeOnDelete();
            $t->string('title', 160);
            $t->date('due_on')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('curriculum_round_subjects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained('curriculum_workspaces')->cascadeOnDelete();
            $t->foreignId('round_id')->constrained('curriculum_rounds')->cascadeOnDelete();
            $t->foreignId('subject_id')->constrained('curriculum_subjects')->cascadeOnDelete();
            $t->foreignId('assignee_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('done_at')->nullable();
            $t->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $t->unique(['round_id', 'subject_id']);
            $t->index(['workspace_id', 'assignee_user_id', 'done_at'], 'curriculum_round_subjects_outstanding');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curriculum_round_subjects');
        Schema::dropIfExists('curriculum_rounds');
        Schema::dropIfExists('curriculum_reviews');
    }
};
