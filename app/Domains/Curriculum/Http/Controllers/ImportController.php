<?php

namespace App\Domains\Curriculum\Http\Controllers;

use App\Domains\Curriculum\Actions\Workspace\ImportAction;
use App\Support\Inertia\Phrases;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Old outlines read into the form, each value accepted by a person before a subject is saved (S8). */
class ImportController extends CurriculumController
{
    public function store(Request $request, int $course): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $data = $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:20'],
            'files.*' => ['file', 'max:10240', 'mimes:docx,pdf'],
            'confirmed_own' => ['accepted'],
        ]);
        $ids = app(ImportAction::class)->upload($scope, $course, $data['files'], true);

        return back()->with('success', trans_choice('curriculum.import_started', count($ids), ['count' => count($ids)]));
    }

    public function show(Request $request, int $import): Response
    {
        $scope = $this->authorizeCurriculum($request);

        return Inertia::render('Curriculum/Import', app(ImportAction::class)->present($scope, $import) + [
            'can_edit' => $scope->canEdit(),
            't' => Phrases::once('curriculum'),
        ]);
    }

    public function accept(Request $request, int $import): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $data = $request->validate([
            'subject' => ['nullable', 'array'], 'subject.*' => ['nullable', 'string', 'max:5000'],
            'outcomes' => ['nullable', 'array', 'max:20'], 'weeks' => ['nullable', 'array', 'max:30'],
            'assessments' => ['nullable', 'array', 'max:20'], 'texts' => ['nullable', 'array', 'max:20'],
            'semester' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);
        $subject = app(ImportAction::class)->accept($scope, $import, $data);

        return redirect('/curriculum/subjects/'.$subject)->with('success', __('curriculum.import_saved'));
    }

    public function discard(Request $request, int $import): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $course = app(ImportAction::class)->discard($scope, $import);

        return redirect('/curriculum/courses/'.$course.'?tab=import')->with('success', __('curriculum.import_discarded'));
    }
}
