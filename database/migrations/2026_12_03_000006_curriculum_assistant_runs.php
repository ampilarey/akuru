<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Akuru Curriculum S7: every call to the writing assistant — who asked, in
 * which workspace, for which feature, on which provider, what it cost in
 * tokens, and how it went. A call runs on the queue; its row is also where
 * the screen reads the answer back. No key and no file content is stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curriculum_assistant_runs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained('curriculum_workspaces')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('feature', 20);
            $t->string('provider', 10);
            $t->string('status', 10)->default('queued');
            $t->unsignedInteger('input_tokens')->default(0);
            $t->unsignedInteger('output_tokens')->default(0);
            $t->boolean('ok')->default(false);
            $t->string('error', 300)->nullable();
            $t->json('result')->nullable();
            $t->json('context')->nullable();
            $t->timestamps();
            $t->index(['workspace_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curriculum_assistant_runs');
    }
};
