<?php

namespace App\Domains\Curriculum\Actions\Workspace;

use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Enums\CourseStage;
use App\Domains\Curriculum\Enums\StructureKind;
use App\Domains\Curriculum\Models\CurriculumClause;
use App\Domains\Curriculum\Models\CurriculumCourse;
use App\Domains\Curriculum\Models\CurriculumCourseVersion;
use App\Domains\Curriculum\Models\CurriculumObjective;
use App\Domains\Curriculum\Models\CurriculumStructureRow;
use App\Domains\Curriculum\Models\CurriculumSubject;
use App\Domains\Curriculum\Support\CourseDocumentFields;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * A workspace's courses (CURRICULUM_BUILD_SPEC §10, S2): the list, one
 * course's record, its objectives, its standard clauses. A course is made
 * with version 1 of its structure, which every subject is placed in, and
 * with the pass rule every subject prints (spec §5, section 5).
 */
class CourseRecordsAction
{
    /** The pass rule's three lines, as every outline prints them (spec §5). */
    public const PASS_RULE = "Complete all assessment components\nObtain a minimum of 50% in all unaided assessments\nObtain at least 50% from the overall aggregate marks of the subject.";

    public const CLAUSES = ['late', 'honesty', 'pass_rule'];

    /**
     * @return list<array{id: int, title: string, short_name: ?string, mnqf_level: ?int, qualification_type: ?string, stage: string, subjects: int, updated_at: string}>
     */
    public function list(CurriculumScope $scope): array
    {
        return CurriculumCourse::query()
            ->where('workspace_id', $scope->workspaceId)
            ->withCount('subjects')
            ->orderByDesc('updated_at')->orderByDesc('id')
            ->get()
            ->map(fn (CurriculumCourse $c) => [
                'id' => (int) $c->id,
                'title' => (string) $c->title,
                'short_name' => $c->short_name,
                'mnqf_level' => $c->mnqf_level,
                'qualification_type' => $c->qualification_type,
                'stage' => $c->stage->value,
                'subjects' => (int) $c->subjects_count,
                'updated_at' => $c->updated_at?->format('Y-m-d') ?? '',
            ])->values()->all();
    }

    /** @param array<string, mixed> $data */
    public function create(CurriculumScope $scope, array $data): CurriculumCourse
    {
        $this->mayEdit($scope);

        return DB::transaction(function () use ($scope, $data) {
            $course = CurriculumCourse::query()->create(['workspace_id' => $scope->workspaceId, 'stage' => CourseStage::Drafting->value, 'created_by' => $scope->userId] + $this->details($data));
            CurriculumCourseVersion::query()->create(['workspace_id' => $scope->workspaceId, 'course_id' => $course->id, 'number' => 1, 'is_current' => true, 'created_by' => $scope->userId]);
            foreach (self::CLAUSES as $key) {
                CurriculumClause::query()->create(['workspace_id' => $scope->workspaceId, 'course_id' => $course->id, 'key' => $key, 'text' => $key === 'pass_rule' ? self::PASS_RULE : null]);
            }

            return $course;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(CurriculumScope $scope, int $courseId, array $data): void
    {
        $this->mayEdit($scope);
        $this->course($scope, $courseId)->update($this->details($data));
    }

    /**
     * @return array<string, mixed>
     */
    public function present(CurriculumScope $scope, int $courseId): array
    {
        $course = $this->course($scope, $courseId);
        $version = $this->currentVersion($scope, $courseId);
        $rows = CurriculumStructureRow::query()->where('workspace_id', $scope->workspaceId)->where('version_id', $version->id)->get()->keyBy('subject_id');
        $subjects = CurriculumSubject::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)->orderBy('code')->orderBy('id')->get();

        return [
            'course' => [
                'id' => (int) $course->id,
                'title' => (string) $course->title,
                'short_name' => $course->short_name,
                'faculty' => $course->faculty,
                'department' => $course->department,
                'mnqf_level' => $course->mnqf_level,
                'qualification_type' => $course->qualification_type,
                'study_modes' => $course->study_modes ?? [],
                'delivery_modes' => $course->delivery_modes ?? [],
                'duration' => $course->duration ?? [],
                'start_term' => $course->start_term,
                'leader' => $course->leader ?? [],
                'entry_general' => $course->entry_general,
                'entry_alternative' => $course->entry_alternative,
                'stage' => $course->stage->value,
            ],
            'document_fields' => CourseDocumentFields::values($course->only(array_unique(array_map(fn ($k) => explode('.', $k)[0], array_keys(CourseDocumentFields::all()))))),
            'objectives' => CurriculumObjective::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)->orderBy('position')->orderBy('id')
                ->get()->map(fn (CurriculumObjective $o) => ['id' => (int) $o->id, 'text' => (string) $o->text])->values()->all(),
            'subjects' => $subjects->map(function (CurriculumSubject $s) use ($rows) {
                $row = $rows->get($s->id);

                return [
                    'id' => (int) $s->id,
                    'code' => $s->code,
                    'name' => (string) $s->name,
                    'credits' => (int) $s->credits,
                    'semester' => $row?->semester,
                    'kind' => $row?->kind->value ?? StructureKind::Core->value,
                    'elective_group' => $row?->elective_group,
                ];
            })->sortBy(fn (array $s) => [$s['semester'] ?? 99, $s['kind'] === 'elective' ? 1 : 0, (string) $s['elective_group'], (string) $s['code'], $s['id']])->values()->all(),
            'clauses' => CurriculumClause::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)->pluck('text', 'key')->all() + array_fill_keys(self::CLAUSES, null),
            'can_edit' => $scope->canEdit(),
        ];
    }

    /**
     * The course document's own fields (D3 Parts B–E).
     *
     * @param  array<string, mixed>  $data
     */
    public function saveDocumentFields(CurriculumScope $scope, int $courseId, array $data): void
    {
        $this->mayEdit($scope);
        $course = $this->course($scope, $courseId);
        $course->update(CourseDocumentFields::columns($data, $course->only(['demand', 'advanced_standing', 'monitoring', 'external', 'consultation', 'confirmations'])));
    }

    /** @param list<array{id?: int|null, text: string}> $items */
    public function saveObjectives(CurriculumScope $scope, int $courseId, array $items): void
    {
        $this->mayEdit($scope);
        $this->course($scope, $courseId);
        // Validated lists can come back out of order (an item with an id is set before one without): order by key.
        ksort($items);
        DB::transaction(function () use ($scope, $courseId, $items) {
            $keep = [];
            foreach (array_values($items) as $i => $item) {
                $values = ['position' => $i + 1, 'text' => trim((string) $item['text'])];
                $existing = isset($item['id']) ? CurriculumObjective::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)->find($item['id']) : null;
                $row = $existing ? tap($existing)->update($values) : CurriculumObjective::query()->create($values + ['workspace_id' => $scope->workspaceId, 'course_id' => $courseId]);
                $keep[] = $row->id;
            }
            CurriculumObjective::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)->whereNotIn('id', $keep)->delete();
        });
    }

    /** @param array<string, ?string> $clauses */
    public function saveClauses(CurriculumScope $scope, int $courseId, array $clauses): void
    {
        $this->mayEdit($scope);
        $this->course($scope, $courseId);
        foreach (self::CLAUSES as $key) {
            if (array_key_exists($key, $clauses)) {
                CurriculumClause::query()->updateOrCreate(
                    ['workspace_id' => $scope->workspaceId, 'course_id' => $courseId, 'key' => $key],
                    ['text' => trim((string) $clauses[$key]) ?: null],
                );
            }
        }
    }

    /**
     * The course's subjects for its CSV.
     *
     * @return list<array<string, mixed>>
     */
    public function subjectRows(CurriculumScope $scope, int $courseId): array
    {
        $title = (string) $this->course($scope, $courseId)->title;

        return array_map(fn (array $s) => $s + ['course' => $title], $this->present($scope, $courseId)['subjects']);
    }

    public function currentVersion(CurriculumScope $scope, int $courseId): CurriculumCourseVersion
    {
        return CurriculumCourseVersion::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)->where('is_current', true)->firstOrFail();
    }

    private function course(CurriculumScope $scope, int $courseId): CurriculumCourse
    {
        return CurriculumCourse::query()->where('workspace_id', $scope->workspaceId)->findOrFail($courseId);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function details(array $data): array
    {
        $fields = ['title', 'short_name', 'faculty', 'department', 'mnqf_level', 'qualification_type', 'study_modes', 'delivery_modes', 'duration', 'start_term', 'leader', 'entry_general', 'entry_alternative'];

        return array_intersect_key($data, array_flip($fields));
    }

    private function mayEdit(CurriculumScope $scope): void
    {
        if (! $scope->canEdit()) {
            throw new AuthorizationException(__('curriculum.error_read_only'));
        }
    }
}
