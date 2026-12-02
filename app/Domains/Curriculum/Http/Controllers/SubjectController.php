<?php

namespace App\Domains\Curriculum\Http\Controllers;

use App\Domains\Curriculum\Actions\Workspace\AssistantAction;
use App\Domains\Curriculum\Actions\Workspace\BillingAction;
use App\Domains\Curriculum\Actions\Workspace\DocumentsAction;
use App\Domains\Curriculum\Actions\Workspace\RunChecksAction;
use App\Domains\Curriculum\Actions\Workspace\SubjectRecordsAction;
use App\Domains\Curriculum\Enums\Aided;
use App\Domains\Curriculum\Enums\DeliveryMode;
use App\Domains\Curriculum\Enums\StructureKind;
use App\Domains\Curriculum\Enums\TextKind;
use App\Support\Inertia\Phrases;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Akuru Curriculum S2: one subject's record — details, outcomes, weeks, assessments, texts (spec §5). */
class SubjectController extends CurriculumController
{
    public function show(Request $request, int $subject): Response
    {
        $scope = $this->authorizeCurriculum($request);

        return Inertia::render('Curriculum/Subject', app(SubjectRecordsAction::class)->present($scope, $subject) + [
            'checks' => app(RunChecksAction::class)->subject($scope, $subject),
            'documents' => app(DocumentsAction::class)->forSubject($scope, $subject),
            // S7: the assistant's features this person may use here; none without a key and the switches.
            'assistant' => app(AssistantAction::class)->offered($scope),
            // S10: whether this course's documents come out final, or as marked previews.
            'billing' => ['final' => app(BillingAction::class)->mayFinalise($scope, (int) app(SubjectRecordsAction::class)->present($scope, $subject)['course']['id'])],
            'options' => [
                'delivery_modes' => array_column(DeliveryMode::cases(), 'value'),
                'aided' => array_column(Aided::cases(), 'value'),
                'domains' => SubjectRecordsAction::DOMAINS,
                'text_kinds' => array_column(TextKind::cases(), 'value'),
                'mqa_fields' => SubjectRecordsAction::MQA_FIELDS,
            ],
            't' => Phrases::once('curriculum'),
        ]);
    }

    public function update(Request $request, int $subject): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        app(SubjectRecordsAction::class)->update($scope, $subject, $request->validate([
            'code' => ['nullable', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:200'],
            'name_alt' => ['nullable', 'string', 'max:200'],
            'synopsis' => ['nullable', 'string', 'max:5000'],
            'credits' => ['required', 'integer', 'min:1', 'max:120'],
            'learning_hours' => ['required', 'integer', 'min:1', 'max:1200'],
            'contact_hours' => ['nullable', 'integer', 'min:0', 'max:1200'],
            'delivery_modes' => ['nullable', 'array', 'max:4'],
            'delivery_modes.*' => [Rule::enum(DeliveryMode::class)],
            'lecturer_requirement' => ['nullable', 'string', 'max:2000'],
            'requisites_note' => ['nullable', 'string', 'max:200'],
            'year' => ['nullable', 'integer', 'min:1', 'max:8'],
            'updated_on' => ['nullable', 'date'],
            'semester' => ['nullable', 'integer', 'min:1', 'max:12'],
            'kind' => ['required', Rule::enum(StructureKind::class)],
            'elective_group' => ['nullable', 'string', 'max:60'],
            'prerequisites' => ['nullable', 'array'],
            'prerequisites.*' => ['integer'],
            'corequisites' => ['nullable', 'array'],
            'corequisites.*' => ['integer'],
            'objective_ids' => ['nullable', 'array'],
            'objective_ids.*' => ['integer'],
            'vetters' => ['nullable', 'array', 'max:2'],
            'vetters.*.name' => ['nullable', 'string', 'max:160'],
            'vetters.*.title' => ['nullable', 'string', 'max:160'],
            'mqa' => ['nullable', 'array'],
            'mqa.*' => ['nullable', 'string', 'max:3000'],
        ]));

        return back()->with('success', __('curriculum.saved'));
    }

    public function outcomes(Request $request, int $subject): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $data = $request->validate([
            'items' => ['present', 'array', 'max:20'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.text' => ['required', 'string', 'max:1000'],
            'items.*.domains' => ['nullable', 'array'],
            'items.*.domains.*' => [Rule::in(SubjectRecordsAction::DOMAINS)],
        ]);
        app(SubjectRecordsAction::class)->saveOutcomes($scope, $subject, $data['items']);

        return back()->with('success', __('curriculum.saved'));
    }

    public function week(Request $request, int $subject, int $number): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $hours = ['nullable', 'numeric', 'min:0', 'max:999'];
        $data = $request->validate([
            'topic' => ['nullable', 'string', 'max:2000'], 'pedagogy' => ['nullable', 'string', 'max:200'],
            'credits' => $hours, 'learning_hours' => $hours, 'contact_hours' => $hours, 'f2f_hours' => $hours,
            'block_label' => ['nullable', 'string', 'max:120'], 'block_hours' => $hours, 'sync_hours' => $hours, 'async_hours' => $hours,
            'is_review' => ['boolean'],
            'subtopics' => ['nullable', 'array', 'max:40'], 'subtopics.*' => ['nullable', 'string', 'max:500'],
            'objectives' => ['nullable', 'array', 'max:40'], 'objectives.*' => ['nullable', 'string', 'max:500'],
            'readings' => ['nullable', 'array', 'max:20'], 'readings.*.text' => ['nullable', 'string', 'max:500'], 'readings.*.pages' => ['nullable', 'string', 'max:40'],
            'outcome_ids' => ['nullable', 'array'], 'outcome_ids.*' => ['integer'],
        ]);
        app(SubjectRecordsAction::class)->saveWeek($scope, $subject, $number, $data);

        return back()->with('success', __('curriculum.week_saved', ['number' => $number]));
    }

    public function assessments(Request $request, int $subject): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $data = $request->validate([
            'items' => ['present', 'array', 'max:20'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.task' => ['required', 'string', 'max:200'],
            'items.*.type' => ['nullable', 'string', 'max:40'],
            'items.*.length' => ['nullable', 'string', 'max:80'],
            'items.*.weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.due' => ['nullable', 'string', 'max:80'],
            'items.*.aided' => ['nullable', Rule::enum(Aided::class)],
            'items.*.details' => ['nullable', 'string', 'max:5000'],
            'items.*.outcome_ids' => ['nullable', 'array'],
            'items.*.outcome_ids.*' => ['integer'],
        ]);
        app(SubjectRecordsAction::class)->saveAssessments($scope, $subject, $data['items']);

        return back()->with('success', __('curriculum.saved'));
    }

    public function texts(Request $request, int $subject): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $data = $request->validate([
            'items' => ['present', 'array', 'max:30'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.kind' => ['required', Rule::enum(TextKind::class)],
            'items.*.author' => ['nullable', 'string', 'max:200'],
            'items.*.title' => ['required', 'string', 'max:300'],
            'items.*.year' => ['nullable', 'integer', 'min:1000', 'max:2100'],
            'items.*.publisher' => ['nullable', 'string', 'max:200'],
            'items.*.edition_note' => ['nullable', 'string', 'max:120'],
        ]);
        app(SubjectRecordsAction::class)->saveTexts($scope, $subject, $data['items']);

        return back()->with('success', __('curriculum.saved'));
    }

    public function destroy(Request $request, int $subject): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $course = app(SubjectRecordsAction::class)->delete($scope, $subject);

        return redirect()->route('curriculum.courses.show', $course)->with('success', __('curriculum.subject_deleted'));
    }
}
