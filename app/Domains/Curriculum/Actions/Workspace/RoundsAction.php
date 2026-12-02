<?php

namespace App\Domains\Curriculum\Actions\Workspace;

use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Models\CurriculumCourse;
use App\Domains\Curriculum\Models\CurriculumMember;
use App\Domains\Curriculum\Models\CurriculumRound;
use App\Domains\Curriculum\Models\CurriculumRoundSubject;
use App\Domains\Curriculum\Models\CurriculumSubject;
use App\Domains\Identity\Actions\SummariseAccountsAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Revision rounds (CURRICULUM_BUILD_SPEC §10, S6): after a review, the
 * course's subjects are handed to members with a due date, each marked
 * done when its changes are in. What is still outstanding — and overdue —
 * is listed on the course and on each assignee's home.
 */
class RoundsAction
{
    /** @return list<array{id: int, title: string, due_on: ?string, overdue: bool, items: list<array{id: int, subject_id: int, subject: string, assignee_id: ?int, assignee: ?string, done_at: ?string, mine: bool}>}> */
    public function list(CurriculumScope $scope, int $courseId): array
    {
        $this->course($scope, $courseId);
        $rounds = CurriculumRound::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)->latest('id')->get();
        $items = CurriculumRoundSubject::query()->where('workspace_id', $scope->workspaceId)->whereIn('round_id', $rounds->pluck('id'))->get()->groupBy('round_id');
        $subjects = CurriculumSubject::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)->get(['id', 'code', 'name'])->keyBy('id');
        $people = app(SummariseAccountsAction::class)->execute(CurriculumRoundSubject::query()->where('workspace_id', $scope->workspaceId)->whereIn('round_id', $rounds->pluck('id'))->pluck('assignee_user_id')->filter()->unique()->values()->all());

        return $rounds->map(fn (CurriculumRound $r) => [
            'id' => (int) $r->id,
            'title' => (string) $r->title,
            'due_on' => $r->due_on?->format('Y-m-d'),
            'overdue' => $r->due_on !== null && $r->due_on->isPast() && ! $r->due_on->isToday(),
            'items' => ($items->get($r->id) ?? collect())->map(fn (CurriculumRoundSubject $i) => [
                'id' => (int) $i->id,
                'subject_id' => (int) $i->subject_id,
                'subject' => $subjects->has($i->subject_id) ? trim(($subjects[$i->subject_id]->code ? $subjects[$i->subject_id]->code.' ' : '').$subjects[$i->subject_id]->name) : '—',
                'assignee_id' => $i->assignee_user_id,
                'assignee' => $i->assignee_user_id ? ($people[$i->assignee_user_id]['name'] ?? '—') : null,
                'done_at' => $i->done_at?->format('Y-m-d'),
                'mine' => (int) $i->assignee_user_id === $scope->userId,
            ])->values()->all(),
        ])->values()->all();
    }

    /**
     * @param  array<int|string, ?int>  $assignees  subject id => member's user id (or null for nobody)
     */
    public function create(CurriculumScope $scope, int $courseId, string $title, ?string $dueOn, array $assignees): int
    {
        $this->mayEdit($scope);
        $this->course($scope, $courseId);
        $subjects = CurriculumSubject::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $members = CurriculumMember::query()->where('workspace_id', $scope->workspaceId)->pluck('user_id')->map(fn ($id) => (int) $id)->all();
        $rows = [];
        foreach ($assignees as $subjectId => $userId) {
            if (! in_array((int) $subjectId, $subjects, true)) {
                throw ValidationException::withMessages(['assignees' => __('curriculum.error_not_this_subject')]);
            }
            if ($userId !== null && ! in_array((int) $userId, $members, true)) {
                throw ValidationException::withMessages(['assignees' => __('curriculum.round_not_member')]);
            }
            $rows[(int) $subjectId] = $userId === null ? null : (int) $userId;
        }
        if ($rows === []) {
            throw ValidationException::withMessages(['assignees' => __('curriculum.round_needs_subject')]);
        }

        return DB::transaction(function () use ($scope, $courseId, $title, $dueOn, $rows): int {
            $round = CurriculumRound::query()->create(['workspace_id' => $scope->workspaceId, 'course_id' => $courseId, 'title' => trim($title), 'due_on' => $dueOn, 'created_by' => $scope->userId]);
            foreach ($rows as $subjectId => $userId) {
                CurriculumRoundSubject::query()->create(['workspace_id' => $scope->workspaceId, 'round_id' => $round->id, 'subject_id' => $subjectId, 'assignee_user_id' => $userId]);
            }

            return (int) $round->id;
        });
    }

    /** Mark a subject in a round done, or not done. Its assignee may, and so may the owner and editors. */
    public function setDone(CurriculumScope $scope, int $itemId, bool $done): int
    {
        $item = CurriculumRoundSubject::query()->where('workspace_id', $scope->workspaceId)->findOrFail($itemId);
        if (! $scope->canEdit() && (int) $item->assignee_user_id !== $scope->userId) {
            throw new AuthorizationException(__('curriculum.error_read_only'));
        }
        $item->update($done ? ['done_at' => now(), 'done_by' => $scope->userId] : ['done_at' => null, 'done_by' => null]);

        return (int) CurriculumRound::query()->where('workspace_id', $scope->workspaceId)->whereKey($item->round_id)->value('course_id');
    }

    /** @return list<array{course_id: int, course: string, subject_id: int, subject: string, round: string, due_on: ?string, overdue: bool}> what this person still has to do, soonest first */
    public function outstanding(CurriculumScope $scope): array
    {
        return DB::table('curriculum_round_subjects as i')
            ->join('curriculum_rounds as r', 'r.id', '=', 'i.round_id')
            ->join('curriculum_subjects as s', 's.id', '=', 'i.subject_id')
            ->join('curriculum_courses as c', 'c.id', '=', 'r.course_id')
            ->where('i.workspace_id', $scope->workspaceId)->where('i.assignee_user_id', $scope->userId)->whereNull('i.done_at')
            ->orderByRaw('r.due_on is null')->orderBy('r.due_on')
            ->get(['c.id as course_id', 'c.title as course', 's.id as subject_id', 's.code', 's.name', 'r.title as round', 'r.due_on'])
            ->map(fn ($row) => [
                'course_id' => (int) $row->course_id, 'course' => (string) $row->course, 'subject_id' => (int) $row->subject_id,
                'subject' => trim(($row->code ? $row->code.' ' : '').$row->name), 'round' => (string) $row->round, 'due_on' => $row->due_on,
                'overdue' => $row->due_on !== null && $row->due_on < now()->toDateString(),
            ])->values()->all();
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
