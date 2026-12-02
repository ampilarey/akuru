<?php

namespace App\Domains\Curriculum\Http\Controllers;

use App\Domains\Curriculum\Actions\Workspace\AssistAction;
use App\Domains\Curriculum\Actions\Workspace\AssistantAction;
use App\Domains\Curriculum\Actions\Workspace\DocumentsAction;
use App\Domains\Curriculum\Support\AssistPrompts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The writing help: ask, wait on the run, accept (S9). Asking and waiting answer in JSON for the page's panel. */
class AssistController extends CurriculumController
{
    public function askSubject(Request $request, int $subject): JsonResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $data = $request->validate(['feature' => ['required', Rule::in(['draft', 'improve', 'check', 'translate'])], 'field' => ['nullable', Rule::in(array_keys(AssistPrompts::FIELDS))]]);

        return response()->json(['run_id' => app(AssistAction::class)->askSubject($scope, $subject, $data['feature'], $data['field'] ?? null)]);
    }

    public function askCourse(Request $request, int $course): JsonResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');

        return response()->json(['run_id' => app(AssistAction::class)->askCourse($scope, $course)]);
    }

    public function run(Request $request, int $run): JsonResponse
    {
        $scope = $this->authorizeCurriculum($request);

        return response()->json(app(AssistantAction::class)->run($scope, $run));
    }

    public function accept(Request $request, int $run): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $data = $request->validate(['text' => ['nullable', 'string', 'max:5000'], 'items' => ['nullable', 'array', 'max:20'], 'items.*' => ['string', 'max:1000']]);
        app(AssistAction::class)->accept($scope, $run, $data['items'] ?? ($data['text'] ?? ''));

        return back()->with('success', __('curriculum.assist_accepted'));
    }

    public function readingCopy(Request $request, int $subject): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $data = $request->validate([
            'format' => ['required', 'in:docx,pdf'],
            'sections' => ['required', 'array', 'min:1', 'max:40'],
            'sections.*.heading' => ['required', 'string', 'max:300'],
            'sections.*.translation' => ['required', 'string', 'max:10000'],
        ]);
        app(DocumentsAction::class)->makeReadingCopy($scope, $subject, $data['sections'], $data['format']);

        return back()->with('success', __('curriculum.document_made'));
    }
}
