<?php

namespace App\Domains\Curriculum\Http\Controllers;

use App\Domains\Curriculum\Actions\Workspace\CourseRecordsAction;
use App\Domains\Curriculum\Actions\Workspace\ReviewsAction;
use App\Domains\Curriculum\Actions\Workspace\RoundsAction;
use App\Domains\Curriculum\Actions\Workspace\VersionsAction;
use App\Domains\Curriculum\Enums\CourseStage;
use App\Domains\Curriculum\Enums\ReviewBody;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A course's versions, stage, review comments and revision rounds (S6). */
class CourseWorkController extends CurriculumController
{
    public function startVersion(Request $request, int $course): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $data = $request->validate(['label' => ['nullable', 'string', 'max:80'], 'note' => ['nullable', 'string', 'max:2000']]);
        $number = app(VersionsAction::class)->start($scope, $course, $data['label'] ?? null, $data['note'] ?? null);

        return back()->with('success', __('curriculum.version_started', ['number' => $number]));
    }

    public function notes(Request $request, int $course): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $data = $request->validate(['notes' => ['present', 'array'], 'notes.*' => ['nullable', 'string', 'max:2000']]);
        app(VersionsAction::class)->saveNotes($scope, $course, $data['notes']);

        return back()->with('success', __('curriculum.saved'));
    }

    public function stage(Request $request, int $course): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $data = $request->validate([
            'stage' => ['required', Rule::enum(CourseStage::class)],
            'accredited_on' => ['nullable', 'date'],
            'accreditation_ends_on' => ['nullable', 'date', 'after_or_equal:accredited_on'],
        ]);
        app(VersionsAction::class)->setStage($scope, $course, CourseStage::from($data['stage']), $data['accredited_on'] ?? null, $data['accreditation_ends_on'] ?? null);

        return back()->with('success', __('curriculum.saved'));
    }

    public function addReview(Request $request, int $course): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request);
        $data = $request->validate(['body' => ['required', Rule::enum(ReviewBody::class)], 'comment' => ['required', 'string', 'max:5000'], 'subject_id' => ['nullable', 'integer']]);
        app(ReviewsAction::class)->add($scope, $course, ReviewBody::from($data['body']), $data['comment'], isset($data['subject_id']) ? (int) $data['subject_id'] : null);

        return back()->with('success', __('curriculum.review_added'));
    }

    public function reply(Request $request, int $review): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $data = $request->validate(['reply' => ['required', 'string', 'max:5000']]);
        app(ReviewsAction::class)->reply($scope, $review, $data['reply']);

        return back()->with('success', __('curriculum.review_answered'));
    }

    public function reviewStatus(Request $request, int $review): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $data = $request->validate(['closed' => ['required', 'boolean']]);
        app(ReviewsAction::class)->setStatus($scope, $review, (bool) $data['closed']);

        return back()->with('success', __('curriculum.saved'));
    }

    public function createRound(Request $request, int $course): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'due_on' => ['nullable', 'date'],
            'assignees' => ['required', 'array', 'max:80'],
            'assignees.*' => ['nullable', 'integer'],
        ]);
        app(RoundsAction::class)->create($scope, $course, $data['title'], $data['due_on'] ?? null, $data['assignees']);

        return back()->with('success', __('curriculum.round_created'));
    }

    public function roundDone(Request $request, int $item): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request);
        $data = $request->validate(['done' => ['required', 'boolean']]);
        app(RoundsAction::class)->setDone($scope, $item, (bool) $data['done']);

        return back()->with('success', __('curriculum.saved'));
    }

    public function exportReviews(Request $request, int $course): StreamedResponse
    {
        $scope = $this->authorizeCurriculum($request);
        app(CourseRecordsAction::class)->present($scope, $course);

        return $this->csv('curriculum-reviews.csv', ['id', 'body', 'subject', 'comment', 'status', 'reply', 'by', 'replied_by', 'created_at'], app(ReviewsAction::class)->list($scope, $course));
    }
}
