<?php

namespace App\Domains\Curriculum\Http\Controllers;

use App\Domains\Curriculum\Actions\Workspace\SubjectDocumentAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** A subject's documents, made from its record and read back through the workspace's scope (S4). */
class DocumentController extends CurriculumController
{
    public function store(Request $request, int $subject): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $data = $request->validate(['format' => ['required', 'in:docx,pdf']]);
        app(SubjectDocumentAction::class)->make($scope, $subject, $data['format']);

        return back()->with('success', __('curriculum.document_made'));
    }

    public function download(Request $request, int $document): BinaryFileResponse
    {
        $scope = $this->authorizeCurriculum($request);
        $file = app(SubjectDocumentAction::class)->file($scope, $document);

        return response()->download($file['path'], $file['name'], ['Content-Type' => $file['mime']]);
    }
}
