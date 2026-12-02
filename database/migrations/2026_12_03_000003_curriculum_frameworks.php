<?php

use App\Domains\Curriculum\Support\FrameworkDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Akuru Curriculum S3: the reference data the checks read (MNQF levels,
 * qualification minimums, the five domains), versioned by the office. Not
 * a workspace's record, so it carries no workspace_id. Version 1 is written
 * here: it is reference data every deployment needs, not demo content.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curriculum_frameworks', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('version')->unique();
            $t->json('data');
            $t->boolean('is_current')->default(false);
            $t->string('note', 200)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        DB::table('curriculum_frameworks')->insert([
            'version' => 1,
            'data' => json_encode(FrameworkDefaults::data(), JSON_UNESCAPED_UNICODE),
            'is_current' => true,
            'note' => 'MNQF V2.2',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('curriculum_frameworks');
    }
};
