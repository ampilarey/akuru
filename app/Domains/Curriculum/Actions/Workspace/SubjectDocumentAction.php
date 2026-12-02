<?php

namespace App\Domains\Curriculum\Actions\Workspace;

use App\Domains\Curriculum\Contracts\WordWriter;
use App\Domains\Curriculum\Documents\HtmlWriter;
use App\Domains\Curriculum\Documents\SubjectOutline;
use App\Domains\Curriculum\Documents\Tree;
use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Enums\DocumentType;
use App\Domains\Curriculum\Models\CurriculumCourse;
use App\Domains\Curriculum\Models\CurriculumDocument;
use App\Support\Contracts\PdfConverterInterface;
use App\Support\Services\PrintFontFaces;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * A subject's documents (CURRICULUM_BUILD_SPEC §4, §5): D1 made from the
 * record as Word or PDF, kept on the private disk with the checks as they
 * stood, and read back only through the workspace's scope. A subject whose
 * checks show an error cannot be made into a document (§9).
 */
class SubjectDocumentAction
{
    public const DISK = 'local';

    /** @return list<array{id: int, type: string, format: string, size: int, created_at: string, by: ?int}> */
    public function list(CurriculumScope $scope, int $subjectId): array
    {
        return CurriculumDocument::query()->where('workspace_id', $scope->workspaceId)->where('subject_id', $subjectId)->latest('id')->limit(30)->get()
            ->map(fn (CurriculumDocument $d) => ['id' => (int) $d->id, 'type' => (string) $d->type, 'format' => (string) $d->format, 'size' => (int) $d->size, 'created_at' => $d->created_at?->format('Y-m-d H:i') ?? '', 'by' => $d->generated_by])
            ->values()->all();
    }

    /** Make D1 as `docx` or `pdf`; returns the new document's id. */
    public function make(CurriculumScope $scope, int $subjectId, string $format): int
    {
        if (! $scope->canEdit()) {
            throw new \Illuminate\Auth\Access\AuthorizationException(__('curriculum.error_read_only'));
        }
        $checks = app(RunChecksAction::class)->subject($scope, $subjectId);
        if ($checks['counts']['error'] > 0) {
            throw ValidationException::withMessages(['document' => __('curriculum.document_blocked', ['count' => $checks['counts']['error']])]);
        }
        $tree = $this->tree($scope, $subjectId);
        $bytes = $format === 'pdf' ? $this->pdf($tree) : app(WordWriter::class)->write($tree);
        $record = app(SubjectRecordsAction::class)->present($scope, $subjectId);
        $path = 'curriculum/'.$scope->workspaceId.'/'.$record['course']['id'].'/'.Str::uuid().'.'.$format;
        Storage::disk(self::DISK)->put($path, $bytes);

        return (int) CurriculumDocument::query()->create([
            'workspace_id' => $scope->workspaceId,
            'course_id' => $record['course']['id'],
            'subject_id' => $subjectId,
            'type' => DocumentType::SubjectOutline->value,
            'format' => $format,
            'path' => $path,
            'size' => strlen($bytes),
            'checks_snapshot' => $checks['counts'] + ['ids' => array_values(array_unique(array_column($checks['findings'], 'id')))],
            'generated_by' => $scope->userId,
        ])->id;
    }

    /**
     * The tree D1 is written from — the same for Word and PDF.
     */
    public function tree(CurriculumScope $scope, int $subjectId): Tree
    {
        $record = app(SubjectRecordsAction::class)->present($scope, $subjectId);
        $course = CurriculumCourse::query()->where('workspace_id', $scope->workspaceId)->findOrFail($record['course']['id']);
        $clauses = DB::table('curriculum_clauses')->where('workspace_id', $scope->workspaceId)->where('course_id', $course->id)->pluck('text', 'key')->all();
        $updated = $record['subject']['updated_on'] ? \Carbon\Carbon::parse($record['subject']['updated_on']) : now();

        return SubjectOutline::build($record, ['title' => (string) $course->title, 'short_name' => $course->short_name, 'faculty' => $course->faculty], $clauses, $updated->format('j-n-Y'));
    }

    /**
     * A stored document, found by its id inside this workspace only.
     *
     * @return array{path: string, name: string, mime: string}
     */
    public function file(CurriculumScope $scope, int $documentId): array
    {
        $document = CurriculumDocument::query()->where('workspace_id', $scope->workspaceId)->findOrFail($documentId);
        abort_unless(Storage::disk(self::DISK)->exists($document->path), 404);
        $code = DB::table('curriculum_subjects')->where('workspace_id', $scope->workspaceId)->where('id', $document->subject_id)->value('code') ?: 'subject-'.$document->subject_id;

        return [
            'path' => Storage::disk(self::DISK)->path($document->path),
            'name' => Str::slug($code).'-'.strtolower($document->type).'-subject-outline.'.$document->format,
            'mime' => $document->format === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];
    }

    private function pdf(Tree $tree): string
    {
        $converter = app(PdfConverterInterface::class);
        if (! $converter->enabled()) {
            throw ValidationException::withMessages(['document' => __('curriculum.document_no_pdf')]);
        }

        return $converter->fromHtml((new HtmlWriter)->write($tree, PrintFontFaces::forFile()));
    }
}
