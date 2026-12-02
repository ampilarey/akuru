<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Akuru Curriculum S11 (CURRICULUM_BUILD_SPEC §12, CURRICULUM_PLAN §3a):
 * MQA's two-part Programme Accreditation document. Part A, the institution,
 * is typed once per workspace; Part B's fields that the course record does
 * not already hold sit in the course's `mqa` column. Additive only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curriculum_institution_sections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->unique()->constrained('curriculum_workspaces')->cascadeOnDelete();
            $t->json('sections');
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::table('curriculum_courses', function (Blueprint $t) {
            $t->json('mqa')->nullable()->after('summary_answers');
        });
    }

    public function down(): void
    {
        Schema::table('curriculum_courses', fn (Blueprint $t) => $t->dropColumn('mqa'));
        Schema::dropIfExists('curriculum_institution_sections');
    }
};
