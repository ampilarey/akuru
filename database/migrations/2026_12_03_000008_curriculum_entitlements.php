<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Akuru Curriculum S10 (CURRICULUM_BUILD_SPEC §12): what a paying workspace
 * has bought — a course for a year (to download its final documents, with
 * an assistant allowance) or a top-up of the allowance. A card purchase is
 * paid only when the bank's webhook confirms it (rule 12); a refund locks
 * it again. Money moves through Finance and Commerce, never here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curriculum_entitlements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained('curriculum_workspaces')->cascadeOnDelete();
            $t->foreignId('course_id')->nullable()->constrained('curriculum_courses')->nullOnDelete();
            $t->string('kind', 12);
            $t->string('status', 10)->default('pending');
            $t->decimal('amount', 10, 2);
            $t->string('currency', 3)->default('MVR');
            $t->string('method', 10);
            $t->unsignedBigInteger('payment_id')->nullable()->index();
            $t->unsignedInteger('tokens')->default(0);
            $t->date('starts_on')->nullable();
            $t->date('ends_on')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('refunded_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['workspace_id', 'course_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curriculum_entitlements');
    }
};
