<?php

namespace App\Domains\Curriculum\Actions\Office;

use App\Domains\Curriculum\Models\CurriculumDocument;
use App\Domains\Curriculum\Models\CurriculumImport;
use App\Domains\Curriculum\Models\CurriculumWorkspace;
use App\Domains\Curriculum\Support\WorkspaceLimits;
use Illuminate\Support\Facades\Storage;

/**
 * Old curriculum files, removed (NEXT_WORK_PLAN C5):
 * - an uploaded outline, once its import was saved or failed more than
 *   IMPORT_DAYS ago — the subject it became, or the failure, stays on record;
 * - a made document older than its workspace's `keep_documents_days` (0, the
 *   default, keeps every one), except the newest of each kind and format for
 *   each subject and course, so a record never loses its last copy.
 *
 * @return array{imports: int, documents: int} what was (or, dry, would be) removed
 */
class PruneCurriculumFilesAction
{
    public const IMPORT_DAYS = 30;

    public function execute(bool $dry = false): array
    {
        $imports = CurriculumImport::query()->whereIn('status', ['saved', 'failed'])->where('path', '!=', '')
            ->where('updated_at', '<', now()->subDays(self::IMPORT_DAYS))->get();
        if (! $dry) {
            foreach ($imports as $import) {
                Storage::disk('local')->delete($import->path);
                $import->update(['path' => '']);
            }
        }

        $documents = 0;
        foreach (CurriculumWorkspace::query()->get(['id', 'settings']) as $workspace) {
            $days = WorkspaceLimits::from((array) ($workspace->settings ?? []))['keep_documents_days'];
            if ($days <= 0) {
                continue;
            }
            $newest = CurriculumDocument::query()->where('workspace_id', $workspace->id)
                ->selectRaw('max(id) as id')->groupBy('course_id', 'subject_id', 'type', 'format')->pluck('id')->all();
            $old = CurriculumDocument::query()->where('workspace_id', $workspace->id)->where('created_at', '<', now()->subDays($days))->whereNotIn('id', $newest)->get();
            $documents += $old->count();
            if (! $dry) {
                Storage::disk('local')->delete($old->pluck('path')->all());
                CurriculumDocument::query()->whereIn('id', $old->pluck('id'))->delete();
            }
        }

        return ['imports' => $imports->count(), 'documents' => $documents];
    }
}
