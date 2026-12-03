<?php

namespace App\Domains\Curriculum\Http\Controllers;

use App\Domains\Curriculum\Actions\Workspace\DocumentsAction;
use App\Domains\Curriculum\Enums\DocumentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** The curriculum's documents, made from the record and read back through the workspace's scope (S4, S5). */
class DocumentController extends CurriculumController
{
    public function storeSubject(Request $request, int $subject): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $data = $request->validate(['type' => ['nullable', 'in:D1,D2,D4'], 'format' => ['required', 'in:docx,pdf']]);
        app(DocumentsAction::class)->makeSubject($scope, $subject, DocumentType::from($data['type'] ?? 'D1'), $data['format']);

        return back()->with('success', __('curriculum.document_made'));
    }

    public function storeCourse(Request $request, int $course): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        $data = $request->validate(['format' => ['required', 'in:docx,pdf,zip'], 'type' => ['nullable', 'in:D3,D6,ZIP']]);
        match (true) {
            $data['format'] === 'zip' => app(DocumentsAction::class)->makePack($scope, $course),
            ($data['type'] ?? null) === 'D6' => app(DocumentsAction::class)->makeMqa($scope, $course, $data['format']),
            default => app(DocumentsAction::class)->makeCourse($scope, $course, $data['format']),
        };

        return back()->with('success', __('curriculum.document_made'));
    }

    public function download(Request $request, int $document): BinaryFileResponse
    {
        $scope = $this->authorizeCurriculum($request);
        $file = app(DocumentsAction::class)->file($scope, $document);

        return response()->download($file['path'], $file['name'], ['Content-Type' => $file['mime']]);
    }
}
