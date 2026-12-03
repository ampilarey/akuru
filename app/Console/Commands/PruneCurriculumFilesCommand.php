<?php

namespace App\Console\Commands;

use App\Domains\Curriculum\Actions\Office\PruneCurriculumFilesAction;
use Illuminate\Console\Command;

/** Akuru Curriculum: remove old uploaded outlines and, where a workspace asks, old made documents (NEXT_WORK_PLAN C5). */
class PruneCurriculumFilesCommand extends Command
{
    protected $signature = 'curriculum:prune {--dry-run : Say what would be removed, and remove nothing}';

    protected $description = 'Remove old curriculum import files, and documents older than a workspace keeps them';

    public function handle(PruneCurriculumFilesAction $action): int
    {
        $dry = (bool) $this->option('dry-run');
        $done = $action->execute($dry);
        $this->info(($dry ? 'Would remove ' : 'Removed ')."{$done['imports']} import files and {$done['documents']} documents.");

        return self::SUCCESS;
    }
}
