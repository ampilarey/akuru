<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Akuru Curriculum S2 (CURRICULUM_BUILD_SPEC §10): the course record and
 * every subject's — typed once, printed by every document later. Every row
 * carries `workspace_id` and is reached only through `CurriculumScope`
 * (ADR-049). Outcomes are rows, cited by id wherever a week or an
 * assessment covers one, so a week can never cite an outcome that does not
 * exist. Additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        $workspace = fn (Blueprint $t) => $t->foreignId('workspace_id')->constrained('curriculum_workspaces')->cascadeOnDelete();

        Schema::create('curriculum_courses', function (Blueprint $t) use ($workspace) {
            $t->id();
            $workspace($t);
            $t->string('title', 200);
            $t->string('short_name', 40)->nullable();
            $t->string('faculty', 160)->nullable();
            $t->string('department', 160)->nullable();
            $t->unsignedTinyInteger('mnqf_level')->nullable();
            $t->string('qualification_type', 40)->nullable();
            $t->json('study_modes')->nullable();
            $t->json('delivery_modes')->nullable();
            $t->json('duration')->nullable();
            $t->string('start_term', 60)->nullable();
            $t->json('leader')->nullable();
            // The course document's own sections (spec §7), filled in S5.
            $t->text('replaces')->nullable();
            $t->boolean('students_transfer')->nullable();
            $t->text('rationale')->nullable();
            $t->json('demand')->nullable();
            $t->text('entry_general')->nullable();
            $t->text('entry_alternative')->nullable();
            $t->text('subject_relationships')->nullable();
            $t->text('based_on')->nullable();
            $t->json('advanced_standing')->nullable();
            $t->json('benchmarks')->nullable();
            $t->text('support')->nullable();
            $t->json('monitoring')->nullable();
            $t->text('issues')->nullable();
            $t->text('staff')->nullable();
            $t->text('part_time_share')->nullable();
            $t->json('external')->nullable();
            $t->json('consultation')->nullable();
            $t->json('confirmations')->nullable();
            $t->json('summary_answers')->nullable();
            $t->string('stage', 20)->default('drafting');
            $t->date('accredited_on')->nullable();
            $t->date('accreditation_ends_on')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['workspace_id', 'stage']);
        });

        Schema::create('curriculum_course_versions', function (Blueprint $t) use ($workspace) {
            $t->id();
            $workspace($t);
            $t->foreignId('course_id')->constrained('curriculum_courses')->cascadeOnDelete();
            $t->unsignedSmallInteger('number');
            $t->string('label', 80)->nullable();
            $t->text('note')->nullable();
            $t->boolean('is_current')->default(false);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['course_id', 'number']);
        });

        Schema::create('curriculum_objectives', function (Blueprint $t) use ($workspace) {
            $t->id();
            $workspace($t);
            $t->foreignId('course_id')->constrained('curriculum_courses')->cascadeOnDelete();
            $t->unsignedSmallInteger('position')->default(0);
            $t->text('text');
            $t->timestamps();
        });

        Schema::create('curriculum_subjects', function (Blueprint $t) use ($workspace) {
            $t->id();
            $workspace($t);
            $t->foreignId('course_id')->constrained('curriculum_courses')->cascadeOnDelete();
            $t->string('code', 20)->nullable();
            $t->string('name', 200);
            $t->string('name_alt', 200)->nullable();
            $t->text('synopsis')->nullable();
            $t->unsignedSmallInteger('credits')->default(15);
            $t->unsignedSmallInteger('learning_hours')->default(150);
            // The stated time commitment: the contact hours the outline claims (checked against the weeks, K05).
            $t->unsignedSmallInteger('contact_hours')->nullable();
            $t->json('delivery_modes')->nullable();
            $t->text('lecturer_requirement')->nullable();
            $t->string('requisites_note', 200)->nullable();
            $t->unsignedTinyInteger('year')->nullable();
            $t->date('updated_on')->nullable();
            $t->json('vetters')->nullable();
            $t->json('mqa')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['course_id', 'code']);
        });

        Schema::create('curriculum_structure_rows', function (Blueprint $t) use ($workspace) {
            $t->id();
            $workspace($t);
            $t->foreignId('version_id')->constrained('curriculum_course_versions')->cascadeOnDelete();
            $t->foreignId('subject_id')->nullable()->constrained('curriculum_subjects')->nullOnDelete();
            $t->unsignedTinyInteger('semester')->nullable();
            $t->string('kind', 10)->default('core');
            $t->string('elective_group', 60)->nullable();
            $t->unsignedSmallInteger('position')->default(0);
            // A revised course's annex: the subject as it stood, and why it changed (S6).
            $t->json('snapshot')->nullable();
            $t->text('change_note')->nullable();
            $t->unique(['version_id', 'subject_id']);
        });

        Schema::create('curriculum_subject_objectives', function (Blueprint $t) use ($workspace) {
            $t->id();
            $workspace($t);
            $t->foreignId('subject_id')->constrained('curriculum_subjects')->cascadeOnDelete();
            $t->foreignId('objective_id')->constrained('curriculum_objectives')->cascadeOnDelete();
            $t->unique(['subject_id', 'objective_id']);
        });

        Schema::create('curriculum_subject_requisites', function (Blueprint $t) use ($workspace) {
            $t->id();
            $workspace($t);
            $t->foreignId('subject_id')->constrained('curriculum_subjects')->cascadeOnDelete();
            $t->foreignId('required_subject_id')->constrained('curriculum_subjects')->cascadeOnDelete();
            $t->string('kind', 4);
            $t->unique(['subject_id', 'required_subject_id', 'kind'], 'curriculum_requisites_unique');
        });

        Schema::create('curriculum_outcomes', function (Blueprint $t) use ($workspace) {
            $t->id();
            $workspace($t);
            $t->foreignId('subject_id')->constrained('curriculum_subjects')->cascadeOnDelete();
            $t->unsignedSmallInteger('position')->default(0);
            $t->text('text');
            // Which of the five MNQF descriptor domains the outcome meets (spec §7).
            $t->json('domains')->nullable();
            $t->timestamps();
        });

        Schema::create('curriculum_weeks', function (Blueprint $t) use ($workspace) {
            $t->id();
            $workspace($t);
            $t->foreignId('subject_id')->constrained('curriculum_subjects')->cascadeOnDelete();
            $t->unsignedTinyInteger('number');
            $t->text('topic')->nullable();
            $t->string('pedagogy', 200)->nullable();
            $t->decimal('credits', 4, 1)->nullable();
            $t->decimal('learning_hours', 5, 1)->nullable();
            $t->decimal('contact_hours', 5, 1)->nullable();
            $t->decimal('f2f_hours', 4, 1)->nullable();
            $t->string('block_label', 120)->nullable();
            $t->decimal('block_hours', 4, 1)->nullable();
            $t->decimal('sync_hours', 4, 1)->nullable();
            $t->decimal('async_hours', 4, 1)->nullable();
            $t->boolean('is_review')->default(false);
            $t->timestamps();
            $t->unique(['subject_id', 'number']);
        });

        Schema::create('curriculum_week_items', function (Blueprint $t) use ($workspace) {
            $t->id();
            $workspace($t);
            $t->foreignId('week_id')->constrained('curriculum_weeks')->cascadeOnDelete();
            $t->string('kind', 10);
            $t->unsignedSmallInteger('position')->default(0);
            $t->text('text');
            $t->string('pages', 40)->nullable();
            $t->index(['week_id', 'kind']);
        });

        Schema::create('curriculum_week_outcomes', function (Blueprint $t) use ($workspace) {
            $t->id();
            $workspace($t);
            $t->foreignId('week_id')->constrained('curriculum_weeks')->cascadeOnDelete();
            $t->foreignId('outcome_id')->constrained('curriculum_outcomes')->cascadeOnDelete();
            $t->unique(['week_id', 'outcome_id']);
        });

        Schema::create('curriculum_assessments', function (Blueprint $t) use ($workspace) {
            $t->id();
            $workspace($t);
            $t->foreignId('subject_id')->constrained('curriculum_subjects')->cascadeOnDelete();
            $t->unsignedSmallInteger('position')->default(0);
            $t->string('task', 200);
            $t->string('type', 40)->nullable();
            $t->string('length', 80)->nullable();
            $t->decimal('weight', 5, 2)->nullable();
            $t->string('due', 80)->nullable();
            $t->string('aided', 10)->nullable();
            $t->text('details')->nullable();
            $t->json('rubric')->nullable();
            $t->timestamps();
        });

        Schema::create('curriculum_assessment_outcomes', function (Blueprint $t) use ($workspace) {
            $t->id();
            $workspace($t);
            $t->foreignId('assessment_id')->constrained('curriculum_assessments')->cascadeOnDelete();
            $t->foreignId('outcome_id')->constrained('curriculum_outcomes')->cascadeOnDelete();
            $t->unique(['assessment_id', 'outcome_id']);
        });

        Schema::create('curriculum_texts', function (Blueprint $t) use ($workspace) {
            $t->id();
            $workspace($t);
            $t->foreignId('subject_id')->constrained('curriculum_subjects')->cascadeOnDelete();
            $t->string('kind', 15);
            $t->unsignedSmallInteger('position')->default(0);
            $t->string('author', 200)->nullable();
            $t->string('title', 300);
            $t->unsignedSmallInteger('year')->nullable();
            $t->string('publisher', 200)->nullable();
            $t->string('edition_note', 120)->nullable();
            $t->timestamps();
        });

        Schema::create('curriculum_clauses', function (Blueprint $t) use ($workspace) {
            $t->id();
            $workspace($t);
            $t->foreignId('course_id')->nullable()->constrained('curriculum_courses')->cascadeOnDelete();
            $t->string('key', 20);
            $t->text('text')->nullable();
            $t->timestamps();
            $t->unique(['workspace_id', 'course_id', 'key']);
        });
    }

    public function down(): void
    {
        foreach (['curriculum_clauses', 'curriculum_texts', 'curriculum_assessment_outcomes', 'curriculum_assessments', 'curriculum_week_outcomes',
            'curriculum_week_items', 'curriculum_weeks', 'curriculum_outcomes', 'curriculum_subject_requisites', 'curriculum_subject_objectives',
            'curriculum_structure_rows', 'curriculum_subjects', 'curriculum_objectives', 'curriculum_course_versions', 'curriculum_courses'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
