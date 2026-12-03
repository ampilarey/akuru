<?php

namespace App\Domains\Curriculum\Http\Controllers;

use App\Domains\Curriculum\Actions\Workspace\AssistantAction;
use App\Domains\Curriculum\Actions\Workspace\BillingAction;
use App\Domains\Curriculum\Actions\Workspace\CourseRecordsAction;
use App\Domains\Curriculum\Actions\Workspace\DocumentsAction;
use App\Domains\Curriculum\Actions\Workspace\ImportAction;
use App\Domains\Curriculum\Actions\Workspace\ListMembersAction;
use App\Domains\Curriculum\Actions\Workspace\MqaAction;
use App\Domains\Curriculum\Actions\Workspace\ReviewsAction;
use App\Domains\Curriculum\Actions\Workspace\RoundsAction;
use App\Domains\Curriculum\Actions\Workspace\RunChecksAction;
use App\Domains\Curriculum\Actions\Workspace\SubjectRecordsAction;
use App\Domains\Curriculum\Actions\Workspace\VersionsAction;
use App\Domains\Curriculum\Enums\CourseStage;
use App\Domains\Curriculum\Enums\DeliveryMode;
use App\Domains\Curriculum\Enums\ReviewBody;
use App\Domains\Curriculum\Enums\StructureKind;
use App\Domains\Curriculum\Enums\StudyMode;
use App\Domains\Curriculum\Support\CourseDocumentFields;
use App\Domains\Curriculum\Support\MqaFields;
use App\Domains\Curriculum\Support\Qualifications;
use App\Support\Inertia\Phrases;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Akuru Curriculum S2: a workspace's courses, one course's record, its objectives and clauses, and its subjects. */
class CourseController extends CurriculumController
{
    public function index(Request $request): Response
    {
        $scope = $this->authorizeCurriculum($request);

        return Inertia::render('Curriculum/Courses', [
            'courses' => app(CourseRecordsAction::class)->list($scope),
            'can_edit' => $scope->canEdit(),
            'options' => $this->options(),
            't' => Phrases::once('curriculum'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $scope = $this->authorizeCurriculum($request);

        return $this->csv('curriculum-courses.csv', ['title', 'short_name', 'mnqf_level', 'qualification_type', 'stage', 'subjects', 'updated_at'], app(CourseRecordsAction::class)->list($scope));
    }

    public function store(Request $request): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $course = app(CourseRecordsAction::class)->create($scope, $request->validate($this->rules()));

        return redirect()->route('curriculum.courses.show', $course->id)->with('success', __('curriculum.course_created'));
    }

    public function show(Request $request, int $course): Response
    {
        $scope = $this->authorizeCurriculum($request);

        return Inertia::render('Curriculum/Course', app(CourseRecordsAction::class)->present($scope, $course) + [
            'checks' => app(RunChecksAction::class)->course($scope, $course),
            'documents' => app(DocumentsAction::class)->forCourse($scope, $course),
            // S7: the assistant's features this person may use here; none without a key and the switches.
            'assistant' => app(AssistantAction::class)->offered($scope),
            // S10: whether this course's documents come out final, or as marked previews.
            'billing' => ['final' => app(BillingAction::class)->mayFinalise($scope, $course)],
            'mqa' => app(MqaAction::class)->on($scope) ? ['fields' => app(MqaAction::class)->programme($scope, $course), 'numbers' => array_map(fn ($item) => $item[0], MqaFields::PROGRAMME), 'missing' => app(MqaAction::class)->missing($scope)] : null,
            // S8: old outlines being read into this course.
            'imports' => app(ImportAction::class)->list($scope, $course),
            'work' => [
                'versions' => app(VersionsAction::class)->present($scope, $course),
                'reviews' => app(ReviewsAction::class)->list($scope, $course),
                'rounds' => app(RoundsAction::class)->list($scope, $course),
                'members' => array_map(fn ($m) => ['user_id' => $m['user_id'], 'name' => $m['name']], app(ListMembersAction::class)->execute($scope)),
                'stages' => array_column(CourseStage::cases(), 'value'),
                'bodies' => array_column(ReviewBody::cases(), 'value'),
            ],
            'options' => $this->options(),
            't' => Phrases::once('curriculum'),
        ]);
    }

    public function documentFields(Request $request, int $course): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        app(CourseRecordsAction::class)->saveDocumentFields($scope, $course, $request->validate(CourseDocumentFields::rules()));

        return back()->with('success', __('curriculum.saved'));
    }

    public function update(Request $request, int $course): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        app(CourseRecordsAction::class)->update($scope, $course, $request->validate($this->rules()));

        return back()->with('success', __('curriculum.saved'));
    }

    public function objectives(Request $request, int $course): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $data = $request->validate(['items' => ['present', 'array', 'max:30'], 'items.*.id' => ['nullable', 'integer'], 'items.*.text' => ['required', 'string', 'max:1000']]);
        app(CourseRecordsAction::class)->saveObjectives($scope, $course, $data['items']);

        return back()->with('success', __('curriculum.saved'));
    }

    public function clauses(Request $request, int $course): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $data = $request->validate(['late' => ['nullable', 'string', 'max:3000'], 'honesty' => ['nullable', 'string', 'max:3000'], 'pass_rule' => ['nullable', 'string', 'max:3000']]);
        app(CourseRecordsAction::class)->saveClauses($scope, $course, $data);

        return back()->with('success', __('curriculum.saved'));
    }

    public function storeSubject(Request $request, int $course): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:200'],
            'credits' => ['required', 'integer', 'min:1', 'max:120'],
            'semester' => ['nullable', 'integer', 'min:1', 'max:12'],
            'kind' => ['required', Rule::enum(StructureKind::class)],
            'elective_group' => ['nullable', 'string', 'max:60'],
        ]);
        $subject = app(SubjectRecordsAction::class)->create($scope, $course, $data);

        return redirect()->route('curriculum.subjects.show', $subject->id)->with('success', __('curriculum.subject_created'));
    }

    public function exportSubjects(Request $request, int $course): StreamedResponse
    {
        $scope = $this->authorizeCurriculum($request);

        return $this->csv('curriculum-subjects.csv', ['course', 'code', 'name', 'credits', 'semester', 'kind', 'elective_group'], app(CourseRecordsAction::class)->subjectRows($scope, $course));
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'short_name' => ['nullable', 'string', 'max:40'],
            'faculty' => ['nullable', 'string', 'max:160'],
            'department' => ['nullable', 'string', 'max:160'],
            'mnqf_level' => ['nullable', 'integer', 'min:1', 'max:10'],
            'qualification_type' => ['nullable', Rule::in(array_keys(Qualifications::TYPES))],
            'study_modes' => ['nullable', 'array', 'max:4'],
            'study_modes.*' => [Rule::enum(StudyMode::class)],
            'delivery_modes' => ['nullable', 'array', 'max:4'],
            'delivery_modes.*' => [Rule::enum(DeliveryMode::class)],
            'duration' => ['nullable', 'array'],
            'duration.*' => ['nullable', 'numeric', 'min:0', 'max:20'],
            'start_term' => ['nullable', 'string', 'max:60'],
            'leader' => ['nullable', 'array'],
            'leader.*' => ['nullable', 'string', 'max:190'],
            'entry_general' => ['nullable', 'string', 'max:5000'],
            'entry_alternative' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<string, list<string>> */
    private function options(): array
    {
        return [
            'qualification_types' => array_keys(Qualifications::TYPES),
            'study_modes' => array_column(StudyMode::cases(), 'value'),
            'delivery_modes' => array_column(DeliveryMode::cases(), 'value'),
            'document_parts' => CourseDocumentFields::PARTS,
        ];
    }
}
