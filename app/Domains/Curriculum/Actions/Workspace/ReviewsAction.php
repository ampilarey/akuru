<?php

namespace App\Domains\Curriculum\Actions\Workspace;

use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Enums\ReviewBody;
use App\Domains\Curriculum\Enums\ReviewStatus;
use App\Domains\Curriculum\Models\CurriculumCourse;
use App\Domains\Curriculum\Models\CurriculumReview;
use App\Domains\Curriculum\Models\CurriculumSubject;
use App\Domains\Identity\Actions\SummariseAccountsAction;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Review comments on a course and its subjects (CURRICULUM_BUILD_SPEC §10,
 * S6): what the faculty, the committee on courses or the MQA said, the
 * reply, and whether it is open, answered or closed. Any member records a
 * comment — a reviewer's work is exactly this; the owner and editors reply
 * and close.
 */
class ReviewsAction
{
    /** @return list<array<string, mixed>> open first, then answered, then closed; newest first within each */
    public function list(CurriculumScope $scope, int $courseId): array
    {
        $this->course($scope, $courseId);
        $reviews = CurriculumReview::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)->latest('id')->get();
        $subjects = CurriculumSubject::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)->get(['id', 'code', 'name'])->keyBy('id');
        $people = app(SummariseAccountsAction::class)->execute($reviews->pluck('created_by')->merge($reviews->pluck('replied_by'))->filter()->unique()->values()->all());
        $order = ['open' => 0, 'answered' => 1, 'closed' => 2];

        return $reviews->map(fn (CurriculumReview $r) => [
            'id' => (int) $r->id,
            'body' => $r->body->value,
            'subject_id' => $r->subject_id,
            'subject' => $r->subject_id && $subjects->has($r->subject_id) ? trim(($subjects[$r->subject_id]->code ? $subjects[$r->subject_id]->code.' ' : '').$subjects[$r->subject_id]->name) : null,
            'comment' => (string) $r->comment,
            'status' => $r->status->value,
            'reply' => $r->reply,
            'by' => $people[$r->created_by]['name'] ?? '—',
            'replied_by' => $r->replied_by ? ($people[$r->replied_by]['name'] ?? '—') : null,
            'created_at' => $r->created_at?->format('Y-m-d') ?? '',
            'mine' => (int) $r->created_by === $scope->userId,
        ])->sortBy(fn ($r) => [$order[$r['status']], -$r['id']])->values()->all();
    }

    public function add(CurriculumScope $scope, int $courseId, ReviewBody $body, string $comment, ?int $subjectId): int
    {
        $this->course($scope, $courseId);
        if ($subjectId !== null) {
            CurriculumSubject::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)->findOrFail($subjectId);
        }

        return (int) CurriculumReview::query()->create([
            'workspace_id' => $scope->workspaceId, 'course_id' => $courseId, 'subject_id' => $subjectId,
            'body' => $body, 'comment' => trim($comment), 'status' => ReviewStatus::Open, 'created_by' => $scope->userId,
        ])->id;
    }

    public function reply(CurriculumScope $scope, int $reviewId, string $reply): int
    {
        $this->mayEdit($scope);
        $review = $this->review($scope, $reviewId);
        $review->update(['reply' => trim($reply), 'status' => ReviewStatus::Answered, 'replied_by' => $scope->userId, 'replied_at' => now()]);

        return (int) $review->course_id;
    }

    /** Close a comment, or open it again. */
    public function setStatus(CurriculumScope $scope, int $reviewId, bool $closed): int
    {
        $this->mayEdit($scope);
        $review = $this->review($scope, $reviewId);
        $review->update($closed
            ? ['status' => ReviewStatus::Closed, 'closed_at' => now()]
            : ['status' => $review->reply ? ReviewStatus::Answered : ReviewStatus::Open, 'closed_at' => null]);

        return (int) $review->course_id;
    }

    private function review(CurriculumScope $scope, int $reviewId): CurriculumReview
    {
        return CurriculumReview::query()->where('workspace_id', $scope->workspaceId)->findOrFail($reviewId);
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
