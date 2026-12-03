<?php

namespace App\Domains\Curriculum\Actions\Workspace;

use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Enums\RequisiteKind;
use App\Domains\Curriculum\Enums\StructureKind;
use App\Domains\Curriculum\Enums\WeekItemKind;
use App\Domains\Curriculum\Models\CurriculumAssessment;
use App\Domains\Curriculum\Models\CurriculumCourse;
use App\Domains\Curriculum\Models\CurriculumObjective;
use App\Domains\Curriculum\Models\CurriculumOutcome;
use App\Domains\Curriculum\Models\CurriculumStructureRow;
use App\Domains\Curriculum\Models\CurriculumSubject;
use App\Domains\Curriculum\Models\CurriculumText;
use App\Domains\Curriculum\Models\CurriculumWeek;
use App\Domains\Curriculum\Models\CurriculumWeekItem;
use App\Domains\Curriculum\Models\CurriculumWorkspace;
use App\Domains\Curriculum\Support\WorkspaceLimits;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * A subject's record (CURRICULUM_BUILD_SPEC §5, §10, S2): its details, its
 * outcomes, its weeks, its assessments and its texts.
 *
 * Outcomes are rows, and a week or an assessment covers them by id, so a
 * week can never cite an outcome that does not exist — the committee's
 * "weeks map to an LO9 that does not exist" cannot be typed. Every id handed
 * in is checked against this subject in this workspace.
 */
class SubjectRecordsAction
{
    /** The five MNQF level-descriptor domains, in the course document's order (spec §7). */
    public const DOMAINS = ['knowledge', 'practice', 'cognitive', 'communication', 'autonomy'];

    /** The fields of the MQA-layout outline that the CoC outline lacks (spec §8). */
    public const MQA_FIELDS = ['delivery_rationale', 'delivery_sites', 'teaching_rationale', 'practical_component', 'assessment_rationale'];

    /** @param array{code?: ?string, name: string, credits?: int, semester?: ?int, kind?: string, elective_group?: ?string} $data */
    public function create(CurriculumScope $scope, int $courseId, array $data): CurriculumSubject
    {
        $this->mayEdit($scope);
        $course = CurriculumCourse::query()->where('workspace_id', $scope->workspaceId)->findOrFail($courseId);
        $version = app(CourseRecordsAction::class)->currentVersion($scope, $courseId);
        $weeks = (int) WorkspaceLimits::from($this->settings($scope))['weeks'] ?: 15;

        return DB::transaction(function () use ($scope, $course, $version, $data, $weeks) {
            $credits = (int) ($data['credits'] ?? 15);
            $subject = CurriculumSubject::query()->create([
                'workspace_id' => $scope->workspaceId,
                'course_id' => $course->id,
                'code' => $this->code($data['code'] ?? null),
                'name' => trim($data['name']),
                'credits' => $credits,
                'learning_hours' => $credits * 10,
                'delivery_modes' => $course->delivery_modes ?? [],
                'created_by' => $scope->userId,
            ]);
            for ($n = 1; $n <= $weeks; $n++) {
                CurriculumWeek::query()->create(['workspace_id' => $scope->workspaceId, 'subject_id' => $subject->id, 'number' => $n]);
            }
            CurriculumStructureRow::query()->create([
                'workspace_id' => $scope->workspaceId,
                'version_id' => $version->id,
                'subject_id' => $subject->id,
                'semester' => $data['semester'] ?? null,
                'kind' => $data['kind'] ?? StructureKind::Core->value,
                'elective_group' => ($data['kind'] ?? null) === StructureKind::Elective->value ? ($data['elective_group'] ?? null) : null,
            ]);

            return $subject;
        });
    }

    /**
     * Everything the subject's screen shows.
     *
     * @return array<string, mixed>
     */
    public function present(CurriculumScope $scope, int $subjectId): array
    {
        $subject = $this->subject($scope, $subjectId);
        $course = CurriculumCourse::query()->where('workspace_id', $scope->workspaceId)->findOrFail($subject->course_id);
        $row = $this->placement($scope, $subject);
        $requisites = DB::table('curriculum_subject_requisites')->where('workspace_id', $scope->workspaceId)->where('subject_id', $subject->id)->get();
        $outcomes = CurriculumOutcome::query()->where('workspace_id', $scope->workspaceId)->where('subject_id', $subject->id)->orderBy('position')->orderBy('id')->get();
        $weeks = CurriculumWeek::query()->where('workspace_id', $scope->workspaceId)->where('subject_id', $subject->id)->with('items')->orderBy('number')->get();
        $weekOutcomes = DB::table('curriculum_week_outcomes')->where('workspace_id', $scope->workspaceId)->whereIn('week_id', $weeks->pluck('id'))->get()->groupBy('week_id');
        $assessments = CurriculumAssessment::query()->where('workspace_id', $scope->workspaceId)->where('subject_id', $subject->id)->orderBy('position')->orderBy('id')->get();
        $assessmentOutcomes = DB::table('curriculum_assessment_outcomes')->where('workspace_id', $scope->workspaceId)->whereIn('assessment_id', $assessments->pluck('id'))->get()->groupBy('assessment_id');
        $settings = $this->settings($scope);
        $items = fn (CurriculumWeek $w, WeekItemKind $kind) => $w->items->where('kind', $kind)->sortBy('position')->values();

        return [
            'subject' => [
                'id' => (int) $subject->id,
                'code' => $subject->code,
                'name' => (string) $subject->name,
                'name_alt' => $subject->name_alt,
                'synopsis' => $subject->synopsis,
                'credits' => (int) $subject->credits,
                'learning_hours' => (int) $subject->learning_hours,
                'contact_hours' => $subject->contact_hours,
                'delivery_modes' => $subject->delivery_modes ?? [],
                'lecturer_requirement' => $subject->lecturer_requirement,
                'requisites_note' => $subject->requisites_note,
                'year' => $subject->year,
                'updated_on' => $subject->updated_on?->format('Y-m-d'),
                'vetters' => array_values(array_pad((array) ($subject->vetters ?? []), 2, ['name' => '', 'title' => ''])),
                'mqa' => array_merge(array_fill_keys(self::MQA_FIELDS, ''), (array) ($subject->mqa ?? [])),
                'semester' => $row?->semester,
                'kind' => $row?->kind->value ?? StructureKind::Core->value,
                'elective_group' => $row?->elective_group,
                'prerequisites' => $requisites->where('kind', RequisiteKind::Pre->value)->pluck('required_subject_id')->map(fn ($id) => (int) $id)->values()->all(),
                'corequisites' => $requisites->where('kind', RequisiteKind::Co->value)->pluck('required_subject_id')->map(fn ($id) => (int) $id)->values()->all(),
                'objective_ids' => DB::table('curriculum_subject_objectives')->where('workspace_id', $scope->workspaceId)->where('subject_id', $subject->id)->pluck('objective_id')->map(fn ($id) => (int) $id)->values()->all(),
            ],
            'course' => ['id' => (int) $course->id, 'title' => (string) $course->title, 'short_name' => $course->short_name, 'faculty' => $course->faculty],
            'objectives' => CurriculumObjective::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $course->id)->orderBy('position')->orderBy('id')
                ->get()->map(fn (CurriculumObjective $o) => ['id' => (int) $o->id, 'text' => (string) $o->text])->values()->all(),
            'siblings' => CurriculumSubject::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $course->id)->whereKeyNot($subject->id)->orderBy('code')->orderBy('name')
                ->get(['id', 'code', 'name'])->map(fn (CurriculumSubject $s) => ['id' => (int) $s->id, 'code' => $s->code, 'name' => (string) $s->name])->values()->all(),
            'outcomes' => $outcomes->map(fn (CurriculumOutcome $o, int $i) => ['id' => (int) $o->id, 'number' => $i + 1, 'text' => (string) $o->text, 'domains' => array_values((array) ($o->domains ?? []))])->values()->all(),
            'weeks' => $weeks->map(fn (CurriculumWeek $w) => [
                'number' => (int) $w->number,
                'topic' => $w->topic,
                'pedagogy' => $w->pedagogy,
                'credits' => $w->credits,
                'learning_hours' => $w->learning_hours,
                'contact_hours' => $w->contact_hours,
                'f2f_hours' => $w->f2f_hours,
                'block_label' => $w->block_label,
                'block_hours' => $w->block_hours,
                'sync_hours' => $w->sync_hours,
                'async_hours' => $w->async_hours,
                'is_review' => (bool) $w->is_review,
                'subtopics' => $items($w, WeekItemKind::Subtopic)->pluck('text')->all(),
                'objectives' => $items($w, WeekItemKind::Objective)->pluck('text')->all(),
                'readings' => $items($w, WeekItemKind::Reading)->map(fn (CurriculumWeekItem $i) => ['text' => (string) $i->text, 'pages' => (string) ($i->pages ?? '')])->all(),
                'outcome_ids' => ($weekOutcomes->get($w->id) ?? collect())->pluck('outcome_id')->map(fn ($id) => (int) $id)->values()->all(),
            ])->values()->all(),
            'assessments' => $assessments->map(fn (CurriculumAssessment $a) => [
                'id' => (int) $a->id,
                'task' => (string) $a->task,
                'type' => $a->type,
                'length' => $a->length,
                'weight' => $a->weight,
                'due' => $a->due,
                'aided' => $a->aided?->value,
                'details' => $a->details,
                'outcome_ids' => ($assessmentOutcomes->get($a->id) ?? collect())->pluck('outcome_id')->map(fn ($id) => (int) $id)->values()->all(),
            ])->values()->all(),
            'texts' => CurriculumText::query()->where('workspace_id', $scope->workspaceId)->where('subject_id', $subject->id)->orderBy('kind')->orderBy('position')->orderBy('id')
                ->get()->map(fn (CurriculumText $t) => ['id' => (int) $t->id, 'kind' => $t->kind->value, 'author' => $t->author, 'title' => (string) $t->title, 'year' => $t->year, 'publisher' => $t->publisher, 'edition_note' => $t->edition_note])->values()->all(),
            'totals' => [
                'credits' => round((float) $weeks->sum('credits'), 1),
                'learning_hours' => round((float) $weeks->sum('learning_hours'), 1),
                'contact_hours' => round((float) $weeks->sum('contact_hours'), 1),
            ],
            'can_edit' => $scope->canEdit(),
            'show_mqa' => (bool) data_get($settings, 'layouts.mqa', false),
        ];
    }

    /** @param array<string, mixed> $data */
    public function update(CurriculumScope $scope, int $subjectId, array $data): void
    {
        $this->mayEdit($scope);
        $subject = $this->subject($scope, $subjectId);
        DB::transaction(function () use ($scope, $subject, $data) {
            $fields = array_intersect_key($data, array_flip(['name', 'name_alt', 'synopsis', 'credits', 'learning_hours', 'contact_hours', 'delivery_modes', 'lecturer_requirement', 'requisites_note', 'year', 'updated_on']));
            if (array_key_exists('code', $data)) {
                $fields['code'] = $this->code($data['code']);
            }
            if (array_key_exists('vetters', $data)) {
                $fields['vetters'] = array_values(array_map(fn ($v) => ['name' => trim((string) ($v['name'] ?? '')), 'title' => trim((string) ($v['title'] ?? ''))], array_slice(self::ordered((array) $data['vetters']), 0, 2)));
            }
            if (array_key_exists('mqa', $data)) {
                $fields['mqa'] = array_intersect_key(array_map(fn ($v) => trim((string) $v), (array) $data['mqa']), array_flip(self::MQA_FIELDS));
            }
            $subject->update($fields);

            if (array_key_exists('semester', $data) || array_key_exists('kind', $data)) {
                $kind = $data['kind'] ?? StructureKind::Core->value;
                $row = $this->placement($scope, $subject) ?? new CurriculumStructureRow([
                    'workspace_id' => $scope->workspaceId,
                    'version_id' => app(CourseRecordsAction::class)->currentVersion($scope, (int) $subject->course_id)->id,
                    'subject_id' => $subject->id,
                ]);
                $row->fill(['semester' => $data['semester'] ?? null, 'kind' => $kind, 'elective_group' => $kind === StructureKind::Elective->value ? ($data['elective_group'] ?? null) : null])->save();
            }
            foreach ([RequisiteKind::Pre->value => 'prerequisites', RequisiteKind::Co->value => 'corequisites'] as $kind => $key) {
                if (array_key_exists($key, $data)) {
                    $this->syncRequisites($scope, $subject, $kind, (array) $data[$key]);
                }
            }
            if (array_key_exists('objective_ids', $data)) {
                $ids = $this->ownedIds(CurriculumObjective::class, 'course_id', (int) $subject->course_id, $scope, (array) $data['objective_ids'], 'objective_ids');
                DB::table('curriculum_subject_objectives')->where('workspace_id', $scope->workspaceId)->where('subject_id', $subject->id)->delete();
                DB::table('curriculum_subject_objectives')->insert(array_map(fn ($id) => ['workspace_id' => $scope->workspaceId, 'subject_id' => $subject->id, 'objective_id' => $id], $ids));
            }
        });
    }

    /** @param list<array{id?: int|null, text: string, domains?: list<string>}> $items */
    public function saveOutcomes(CurriculumScope $scope, int $subjectId, array $items): void
    {
        $this->mayEdit($scope);
        $subject = $this->subject($scope, $subjectId);
        DB::transaction(fn () => $this->syncOrdered($scope, CurriculumOutcome::class, 'subject_id', (int) $subject->id, $items, fn (array $item) => [
            'text' => trim((string) $item['text']),
            'domains' => array_values(array_intersect(self::DOMAINS, (array) ($item['domains'] ?? []))),
        ]));
    }

    /** @param array<string, mixed> $data */
    public function saveWeek(CurriculumScope $scope, int $subjectId, int $number, array $data): void
    {
        $this->mayEdit($scope);
        $subject = $this->subject($scope, $subjectId);
        $week = CurriculumWeek::query()->where('workspace_id', $scope->workspaceId)->where('subject_id', $subject->id)->where('number', $number)->firstOrFail();
        $outcomeIds = $this->ownedIds(CurriculumOutcome::class, 'subject_id', (int) $subject->id, $scope, (array) ($data['outcome_ids'] ?? []), 'outcome_ids');

        DB::transaction(function () use ($scope, $week, $data, $outcomeIds) {
            $week->update(array_intersect_key($data, array_flip(['topic', 'pedagogy', 'credits', 'learning_hours', 'contact_hours', 'f2f_hours', 'block_label', 'block_hours', 'sync_hours', 'async_hours', 'is_review'])));
            CurriculumWeekItem::query()->where('workspace_id', $scope->workspaceId)->where('week_id', $week->id)->delete();
            $lines = [
                WeekItemKind::Subtopic->value => array_map(fn ($t) => ['text' => $t], self::ordered((array) ($data['subtopics'] ?? []))),
                WeekItemKind::Objective->value => array_map(fn ($t) => ['text' => $t], self::ordered((array) ($data['objectives'] ?? []))),
                WeekItemKind::Reading->value => self::ordered((array) ($data['readings'] ?? [])),
            ];
            foreach ($lines as $kind => $rows) {
                $position = 0;
                foreach ($rows as $row) {
                    $text = trim((string) ($row['text'] ?? ''));
                    if ($text === '') {
                        continue;
                    }
                    CurriculumWeekItem::query()->create(['workspace_id' => $scope->workspaceId, 'week_id' => $week->id, 'kind' => $kind, 'position' => ++$position, 'text' => $text, 'pages' => trim((string) ($row['pages'] ?? '')) ?: null]);
                }
            }
            DB::table('curriculum_week_outcomes')->where('workspace_id', $scope->workspaceId)->where('week_id', $week->id)->delete();
            DB::table('curriculum_week_outcomes')->insert(array_map(fn ($id) => ['workspace_id' => $scope->workspaceId, 'week_id' => $week->id, 'outcome_id' => $id], $outcomeIds));
        });
    }

    /** @param list<array<string, mixed>> $items */
    public function saveAssessments(CurriculumScope $scope, int $subjectId, array $items): void
    {
        $this->mayEdit($scope);
        $subject = $this->subject($scope, $subjectId);
        $items = self::ordered($items);
        $links = [];
        foreach ($items as $i => $item) {
            $links[$i] = $this->ownedIds(CurriculumOutcome::class, 'subject_id', (int) $subject->id, $scope, (array) ($item['outcome_ids'] ?? []), "items.{$i}.outcome_ids");
        }
        DB::transaction(function () use ($scope, $subject, $items, $links) {
            $ids = $this->syncOrdered($scope, CurriculumAssessment::class, 'subject_id', (int) $subject->id, $items, fn (array $item) => [
                'task' => trim((string) $item['task']),
                'type' => $item['type'] ?? null,
                'length' => $item['length'] ?? null,
                'weight' => $item['weight'] ?? null,
                'due' => $item['due'] ?? null,
                'aided' => $item['aided'] ?? null,
                'details' => $item['details'] ?? null,
            ]);
            DB::table('curriculum_assessment_outcomes')->where('workspace_id', $scope->workspaceId)->whereIn('assessment_id', $ids)->delete();
            foreach ($ids as $i => $id) {
                DB::table('curriculum_assessment_outcomes')->insert(array_map(fn ($o) => ['workspace_id' => $scope->workspaceId, 'assessment_id' => $id, 'outcome_id' => $o], $links[$i]));
            }
        });
    }

    /** @param list<array<string, mixed>> $items */
    public function saveTexts(CurriculumScope $scope, int $subjectId, array $items): void
    {
        $this->mayEdit($scope);
        $subject = $this->subject($scope, $subjectId);
        DB::transaction(fn () => $this->syncOrdered($scope, CurriculumText::class, 'subject_id', (int) $subject->id, $items, fn (array $item) => [
            'kind' => $item['kind'],
            'author' => $item['author'] ?? null,
            'title' => trim((string) $item['title']),
            'year' => $item['year'] ?? null,
            'publisher' => $item['publisher'] ?? null,
            'edition_note' => $item['edition_note'] ?? null,
        ]));
    }

    public function delete(CurriculumScope $scope, int $subjectId): int
    {
        $this->mayEdit($scope);
        $subject = $this->subject($scope, $subjectId);
        $courseId = (int) $subject->course_id;
        // Its document rows go with it (the database removes them); so must the files they point to.
        $files = DB::table('curriculum_documents')->where('workspace_id', $scope->workspaceId)->where('subject_id', $subject->id)->pluck('path')->all();
        DB::transaction(function () use ($scope, $subject) {
            $this->placement($scope, $subject)?->delete();
            $subject->delete();
        });
        Storage::disk(DocumentsAction::DISK)->delete($files);

        return $courseId;
    }

    /** @return array<string, mixed> the workspace's own limits and switches */
    private function settings(CurriculumScope $scope): array
    {
        return (array) (CurriculumWorkspace::query()->whereKey($scope->workspaceId)->first()?->settings ?? []);
    }

    private function subject(CurriculumScope $scope, int $subjectId): CurriculumSubject
    {
        return CurriculumSubject::query()->where('workspace_id', $scope->workspaceId)->findOrFail($subjectId);
    }

    private function placement(CurriculumScope $scope, CurriculumSubject $subject): ?CurriculumStructureRow
    {
        $version = app(CourseRecordsAction::class)->currentVersion($scope, (int) $subject->course_id);

        return CurriculumStructureRow::query()->where('workspace_id', $scope->workspaceId)->where('version_id', $version->id)->where('subject_id', $subject->id)->first();
    }

    /** @param list<int|string> $ids */
    private function syncRequisites(CurriculumScope $scope, CurriculumSubject $subject, string $kind, array $ids): void
    {
        $ids = array_values(array_diff($this->ownedIds(CurriculumSubject::class, 'course_id', (int) $subject->course_id, $scope, $ids, $kind === 'pre' ? 'prerequisites' : 'corequisites'), [(int) $subject->id]));
        DB::table('curriculum_subject_requisites')->where('workspace_id', $scope->workspaceId)->where('subject_id', $subject->id)->where('kind', $kind)->delete();
        DB::table('curriculum_subject_requisites')->insert(array_map(fn ($id) => ['workspace_id' => $scope->workspaceId, 'subject_id' => $subject->id, 'required_subject_id' => $id, 'kind' => $kind], $ids));
    }

    /**
     * The ids given, each checked to belong to the parent in this workspace;
     * one that does not is refused, not dropped.
     *
     * @param  class-string<Model>  $model
     * @param  list<int|string>  $ids
     * @return list<int>
     */
    private function ownedIds(string $model, string $parentColumn, int $parentId, CurriculumScope $scope, array $ids, string $field): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($ids === []) {
            return [];
        }
        $found = $model::query()->where('workspace_id', $scope->workspaceId)->where($parentColumn, $parentId)->whereIn('id', $ids)->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (count($found) !== count($ids)) {
            throw ValidationException::withMessages([$field => __('curriculum.error_not_this_subject')]);
        }

        return $ids;
    }

    /**
     * Replace a parent's ordered rows with the list given, keeping each row
     * that carries its id (so what cites it survives) and removing the rest.
     *
     * @param  class-string<Model>  $model
     * @param  list<array<string, mixed>>  $items
     * @param  callable(array<string, mixed>): array<string, mixed>  $values
     * @return list<int> the row ids, in the list's order
     */
    private function syncOrdered(CurriculumScope $scope, string $model, string $parentColumn, int $parentId, array $items, callable $values): array
    {
        $items = self::ordered($items);
        $keep = [];
        foreach (array_values($items) as $i => $item) {
            $attributes = $values($item) + ['position' => $i + 1];
            $existing = isset($item['id']) ? $model::query()->where('workspace_id', $scope->workspaceId)->where($parentColumn, $parentId)->find($item['id']) : null;
            $row = $existing ? tap($existing)->update($attributes) : $model::query()->create($attributes + ['workspace_id' => $scope->workspaceId, $parentColumn => $parentId]);
            $keep[] = (int) $row->id;
        }
        $model::query()->where('workspace_id', $scope->workspaceId)->where($parentColumn, $parentId)->whereNotIn('id', $keep)->delete();

        return $keep;
    }

    /**
     * A list in the order it was sent. Validated lists can come back with
     * their keys out of insertion order (an item carrying an id is set before
     * one without), so a list is always read by its keys.
     *
     * @param  array<int|string, mixed>  $items
     * @return list<mixed>
     */
    private static function ordered(array $items): array
    {
        ksort($items);

        return array_values($items);
    }

    private function code(mixed $code): ?string
    {
        $code = strtoupper(trim((string) $code));

        return $code === '' ? null : $code;
    }

    private function mayEdit(CurriculumScope $scope): void
    {
        if (! $scope->canEdit()) {
            throw new AuthorizationException(__('curriculum.error_read_only'));
        }
    }
}
