<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Akuru Curriculum S1 (CURRICULUM_BUILD_SPEC §10): a workspace is one
 * institution's own place for its courses, and its members are the people
 * who work in it. Every later curriculum table carries `workspace_id` and is
 * reached only through `CurriculumScope` (ADR-049). Additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curriculum_workspaces', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('slug', 120)->unique();
            $table->foreignId('owner_user_id')->constrained('users')->restrictOnDelete();
            // The workspace's own limits and switches (spec §9 ⚙, §8), read with defaults.
            $table->json('settings')->nullable();
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('curriculum_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('curriculum_workspaces')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 20);
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['workspace_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curriculum_members');
        Schema::dropIfExists('curriculum_workspaces');
    }
};
