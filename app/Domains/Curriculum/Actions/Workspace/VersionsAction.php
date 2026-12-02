<?php

namespace App\Domains\Curriculum\Actions\Workspace;

use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Enums\CourseStage;
use App\Domains\Curriculum\Models\CurriculumCourse;
use App\Domains\Curriculum\Models\CurriculumCourseVersion;
use App\Domains\Curriculum\Models\CurriculumStructureRow;
use App\Domains\Curriculum\Models\CurriculumSubject;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * A course's versions and its stage (CURRICULUM_BUILD_SPEC §10, S6).
 *
 * Starting a revision freezes the current structure: each row keeps a
 * snapshot of its subject as it stood (code, name, credits, pre-requisites),
 * then the rows are copied into a new current version that reads its
 * subjects live. Annex 1 sets the newest frozen version beside the current
 * one, semester by semester, then each elective group.
 */
class VersionsAction
{
    /**
     * @return array{versions: list<array{id: int, number: int, label: ?string, note: ?string, is_current: bool, created_at: string}>, rows: list<array{id: int, subject: string, change_note: ?string}>, stage: string, accredited_on: ?string, accreditation_ends_on: ?string}
     */
    public function present(CurriculumScope $scope, int $courseId): array
    {
        $course = $this->course($scope, $courseId);
        $versions = CurriculumCourseVersion::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)->orderByDesc('number')->get();
        $current = $versions->firstWhere('is_current', true);
        $subjects = CurriculumSubject::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)->get(['id', 'code', 'name'])->keyBy('id');
        $rows = $current === null ? collect() : CurriculumStructureRow::query()->where('workspace_id', $scope->workspaceId)->where('version_id', $current->id)->orderBy('semester')->orderBy('position')->get();

        return [
            'versions' => $versions->map(fn (CurriculumCourseVersion $v) => ['id' => (int) $v->id, 'number' => (int) $v->number, 'label' => $v->label, 'note' => $v->note, 'is_current' => (bool) $v->is_current, 'created_at' => $v->created_at?->format('Y-m-d') ?? ''])->values()->all(),
            'rows' => $rows->filter(fn ($r) => $subjects->has($r->subject_id))->map(fn (CurriculumStructureRow $r) => [
                'id' => (int) $r->id,
                'subject' => trim(($subjects[$r->subject_id]->code ? $subjects[$r->subject_id]->code.' ' : '').$subjects[$r->subject_id]->name),
                'change_note' => $r->change_note,
            ])->values()->all(),
            'stage' => $course->stage->value,
            'accredited_on' => $course->accredited_on?->format('Y-m-d'),
            'accreditation_ends_on' => $course->accreditation_ends_on?->format('Y-m-d'),
        ];
    }

    /** Freeze the current structure and start a new version from it; returns its number. */
    public function start(CurriculumScope $scope, int $courseId, ?string $label, ?string $note): int
    {
        $this->mayEdit($scope);
        $this->course($scope, $courseId);

        return DB::transaction(function () use ($scope, $courseId, $label, $note): int {
            $current = CurriculumCourseVersion::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)->where('is_current', true)->lockForUpdate()->firstOrFail();
            $rows = CurriculumStructureRow::query()->where('workspace_id', $scope->workspaceId)->where('version_id', $current->id)->get();
            $live = $this->live($scope, $courseId);
            foreach ($rows as $row) {
                if ($row->subject_id !== null && isset($live[$row->subject_id])) {
                    $row->update(['snapshot' => $live[$row->subject_id] + ['semester' => $row->semester, 'kind' => $row->kind->value, 'group' => $row->elective_group]]);
                }
            }
            $number = (int) CurriculumCourseVersion::query()->where('course_id', $courseId)->max('number') + 1;
            $current->update(['is_current' => false]);
            $next = CurriculumCourseVersion::query()->create([
                'workspace_id' => $scope->workspaceId, 'course_id' => $courseId, 'number' => $number,
                'label' => $label, 'note' => $note, 'is_current' => true, 'created_by' => $scope->userId,
            ]);
            foreach ($rows as $row) {
                if ($row->subject_id === null) {
                    continue;
                }
                CurriculumStructureRow::query()->create([
                    'workspace_id' => $scope->workspaceId, 'version_id' => $next->id, 'subject_id' => $row->subject_id,
                    'semester' => $row->semester, 'kind' => $row->kind, 'elective_group' => $row->elective_group, 'position' => $row->position,
                ]);
            }

            return $number;
        });
    }

    /**
     * The rationale for each change, one per row of the current version.
     *
     * @param  array<int|string, ?string>  $notes  row id => rationale
     */
    public function saveNotes(CurriculumScope $scope, int $courseId, array $notes): void
    {
        $this->mayEdit($scope);
        $current = app(CourseRecordsAction::class)->currentVersion($scope, $courseId);
        foreach ($notes as $rowId => $text) {
            CurriculumStructureRow::query()->where('workspace_id', $scope->workspaceId)->where('version_id', $current->id)->whereKey((int) $rowId)
                ->update(['change_note' => filled($text) ? trim((string) $text) : null]);
        }
    }

    public function setStage(CurriculumScope $scope, int $courseId, CourseStage $stage, ?string $accreditedOn, ?string $endsOn): void
    {
        $this->mayEdit($scope);
        $this->course($scope, $courseId)->update(['stage' => $stage, 'accredited_on' => $accreditedOn, 'accreditation_ends_on' => $endsOn]);
    }

    /**
     * Annex 1: the newest frozen version beside the current one, or null
     * for a course with one version (a new course has no annex).
     *
     * @return null|array{old: int, new: int, sections: list<array{title: string, rows: list<array{old: ?array, new: ?array, changes: string, note: ?string}>}>}
     */
    public function annex(CurriculumScope $scope, int $courseId): ?array
    {
        $versions = CurriculumCourseVersion::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)->orderByDesc('number')->get();
        $current = $versions->firstWhere('is_current', true);
        $previous = $versions->first(fn ($v) => ! $v->is_current);
        if ($current === null || $previous === null) {
            return null;
        }
        $live = $this->live($scope, $courseId);
        $old = CurriculumStructureRow::query()->where('workspace_id', $scope->workspaceId)->where('version_id', $previous->id)->orderBy('position')->get();
        $new = CurriculumStructureRow::query()->where('workspace_id', $scope->workspaceId)->where('version_id', $current->id)->orderBy('position')->get();

        $pairs = [];
        foreach ($new as $row) {
            if (! isset($live[$row->subject_id])) {
                continue;
            }
            $pairs[] = ['new' => $live[$row->subject_id] + ['semester' => $row->semester, 'kind' => $row->kind->value, 'group' => $row->elective_group], 'old' => null, 'subject_id' => $row->subject_id, 'note' => $row->change_note];
        }
        foreach ($old as $row) {
            $snapshot = (array) ($row->snapshot ?? []);
            if ($snapshot === []) {
                continue;
            }
            $index = collect($pairs)->search(fn ($p) => $row->subject_id !== null && $p['subject_id'] === $row->subject_id);
            if ($index !== false) {
                $pairs[$index]['old'] = $snapshot;
            } else {
                $pairs[] = ['new' => null, 'old' => $snapshot, 'subject_id' => null, 'note' => null];
            }
        }

        $sections = [];
        foreach ($pairs as $p) {
            $where = $p['new'] ?? $p['old'];
            $title = ($where['kind'] ?? 'core') === 'elective' ? 'Electives: '.($where['group'] ?: 'Electives') : 'Semester '.($where['semester'] ?? '—');
            $sections[$title][] = ['old' => $p['old'], 'new' => $p['new'], 'changes' => $this->changes($p['old'], $p['new']), 'note' => $p['note']];
        }
        uksort($sections, fn ($a, $b) => [str_starts_with($a, 'Electives') ? 1 : 0, $a] <=> [str_starts_with($b, 'Electives') ? 1 : 0, $b]);

        return [
            'old' => (int) $previous->number,
            'new' => (int) $current->number,
            'sections' => array_map(fn ($title, $rows) => ['title' => $title, 'rows' => $rows], array_keys($sections), array_values($sections)),
        ];
    }

    /** "New", "Removed", "No", or the parts that changed. */
    private function changes(?array $old, ?array $new): string
    {
        if ($old === null) {
            return 'New';
        }
        if ($new === null) {
            return 'Removed';
        }
        $parts = [];
        foreach (['code' => 'code', 'name' => 'name', 'credits' => 'credit points', 'prerequisites' => 'pre-requisite', 'semester' => 'semester'] as $key => $word) {
            if (($old[$key] ?? null) != ($new[$key] ?? null)) {
                $parts[] = $word;
            }
        }

        return $parts === [] ? 'No' : 'Yes: '.implode(', ', $parts);
    }

    /** @return array<int, array{code: ?string, name: string, credits: int, prerequisites: list<string>}> each subject as it stands now */
    private function live(CurriculumScope $scope, int $courseId): array
    {
        $subjects = CurriculumSubject::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)->get(['id', 'code', 'name', 'credits'])->keyBy('id');
        $pre = DB::table('curriculum_subject_requisites')->where('workspace_id', $scope->workspaceId)->whereIn('subject_id', $subjects->keys())->where('kind', 'pre')->get()->groupBy('subject_id');
        $out = [];
        foreach ($subjects as $id => $s) {
            $codes = ($pre->get($id) ?? collect())->map(fn ($r) => $subjects[$r->required_subject_id]->code ?? $subjects[$r->required_subject_id]->name ?? null)->filter()->sort()->values()->all();
            $out[$id] = ['code' => $s->code, 'name' => (string) $s->name, 'credits' => (int) $s->credits, 'prerequisites' => $codes];
        }

        return $out;
    }

    private function course(CurriculumScope $scope, int $courseId): CurriculumCourse
    {
        return CurriculumCourse::query()->where('workspace_id', $scope->workspaceId)->findOrFail($courseId);
    }

    private function mayEdit(CurriculumScope $scope): void
    {
        if (! $scope->canEdit()) {
            throw new AuthorizationException(__('curriculum.error_read_only'));
        }
    }
}
