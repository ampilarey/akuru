<?php

namespace App\Domains\Curriculum\Providers;

use App\Domains\Curriculum\Contracts\WordWriter;
use App\Domains\Curriculum\Documents\DocxWriter;
use Illuminate\Support\ServiceProvider;

/**
 * Akuru Curriculum (CURRICULUM_BUILD_SPEC): the Word writer behind its
 * contract (S4, ADR-048). The writing assistant's contract arrives in S7.
 */
class CurriculumServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(WordWriter::class, DocxWriter::class);
    }

    public function boot(): void {}
}
