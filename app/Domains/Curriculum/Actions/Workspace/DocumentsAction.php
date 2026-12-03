<?php

namespace App\Domains\Curriculum\Actions\Workspace;

use App\Domains\Curriculum\Actions\ReadFrameworkAction;
use App\Domains\Curriculum\Contracts\WordWriter;
use App\Domains\Curriculum\Documents\ApprovalForm;
use App\Domains\Curriculum\Documents\CourseDocument;
use App\Domains\Curriculum\Documents\HtmlWriter;
use App\Domains\Curriculum\Documents\MqaOutline;
use App\Domains\Curriculum\Documents\MqaProgramme;
use App\Domains\Curriculum\Documents\Preview;
use App\Domains\Curriculum\Documents\SubjectOutline;
use App\Domains\Curriculum\Documents\Tree;
use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Enums\DocumentType;
use App\Domains\Curriculum\Models\CurriculumCourse;
use App\Domains\Curriculum\Models\CurriculumDocument;
use App\Domains\Curriculum\Models\CurriculumWorkspace;
use App\Domains\Curriculum\Support\WorkspaceLimits;
use App\Support\Contracts\PdfConverterInterface;
use App\Support\Services\PrintFontFaces;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use ZipArchive;

/**
 * The curriculum's documents (CURRICULUM_BUILD_SPEC §4–§7): D1 and D2 for a
 * subject, D3 for a course, and a zip of a whole course. Each is made from
 * the record only while its checks show no error (ADR-051), kept on the
 * private disk with the checks as they stood, and read back only through
 * the workspace's scope. Word and PDF come from one tree.
 */
class DocumentsAction
{
    public const DISK = 'local';

    private const NAMES = ['D1' => 'subject-outline', 'D2' => 'approval-form', 'D3' => 'course-document', 'D4' => 'module-outline', 'D5' => 'reading-copy', 'D6' => 'mqa-programme', 'ZIP' => 'course-documents'];

    /** @return list<array{id: int, type: string, format: string, size: int, created_at: string}> a subject's documents */
    public function forSubject(CurriculumScope $scope, int $subjectId): array
    {
        return $this->rows(CurriculumDocument::query()->where('workspace_id', $scope->workspaceId)->where('subject_id', $subjectId));
    }

    /** @return list<array{id: int, type: string, format: string, size: int, created_at: string}> a course's own documents (D3, the zip) */
    public function forCourse(CurriculumScope $scope, int $courseId): array
    {
        return $this->rows(CurriculumDocument::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)->whereNull('subject_id'));
    }

    /** Make D1 or D2 for a subject, as `docx` or `pdf`. */
    public function makeSubject(CurriculumScope $scope, int $subjectId, DocumentType $type, string $format): int
    {
        $this->mayMake($scope);
        if ($type === DocumentType::MqaOutline && ! app(MqaAction::class)->on($scope)) {
            throw ValidationException::withMessages(['document' => __('curriculum.mqa_off')]);
        }
        $checks = app(RunChecksAction::class)->subject($scope, $subjectId);
        $this->refuseErrors($checks['counts']['error']);
        $tree = $this->subjectTree($scope, $subjectId, $type);
        $courseId = (int) DB::table('curriculum_subjects')->where('workspace_id', $scope->workspaceId)->where('id', $subjectId)->value('course_id');
        [$tree, $preview] = $this->finalOrPreview($scope, $courseId, $tree, $format);

        return $this->keep($scope, $courseId, $subjectId, $type->value, $format, $this->bytes($tree, $format), $checks['counts'] + ['preview' => $preview]);
    }

    /**
     * Make D5, the English reading copy, from the translation a person
     * accepted (S9). Not gated by the checks: it is a reading aid, not one
     * of the documents submitted for approval.
     *
     * @param  list<array{heading: string, translation: string}>  $sections
     */
    public function makeReadingCopy(CurriculumScope $scope, int $subjectId, array $sections, string $format): int
    {
        $this->mayMake($scope);
        $record = app(SubjectRecordsAction::class)->present($scope, $subjectId);
        $tree = \App\Domains\Curriculum\Documents\ReadingCopy::build($record, (string) $record['course']['title'], $sections);
        [$tree, $preview] = $this->finalOrPreview($scope, (int) $record['course']['id'], $tree, $format);

        return $this->keep($scope, (int) $record['course']['id'], $subjectId, DocumentType::ReadingCopy->value, $format, $this->bytes($tree, $format), ['error' => 0, 'warning' => 0, 'note' => 0, 'preview' => $preview]);
    }

    /** Make D3 for a course, as `docx` or `pdf`. */
    public function makeCourse(CurriculumScope $scope, int $courseId, string $format): int
    {
        $this->mayMake($scope);
        $counts = $this->courseErrors($scope, $courseId);
        [$tree, $preview] = $this->finalOrPreview($scope, $courseId, $this->courseTree($scope, $courseId), $format);

        return $this->keep($scope, $courseId, null, DocumentType::CourseDocument->value, $format, $this->bytes($tree, $format), $counts + ['preview' => $preview]);
    }

    /**
     * Make D6, MQA's programme document (S11), as `docx` or `pdf`: only
     * while the workspace has the MQA layout on, and gated by the course's
     * checks like D3. Part A sections still empty print blank; the MQA tab
     * lists them.
     */
    public function makeMqa(CurriculumScope $scope, int $courseId, string $format): int
    {
        $this->mayMake($scope);
        if (! app(MqaAction::class)->on($scope)) {
            throw ValidationException::withMessages(['document' => __('curriculum.mqa_off')]);
        }
        $counts = $this->courseErrors($scope, $courseId);
        [$tree, $preview] = $this->finalOrPreview($scope, $courseId, $this->mqaTree($scope, $courseId), $format);

        return $this->keep($scope, $courseId, null, DocumentType::MqaProgramme->value, $format, $this->bytes($tree, $format), $counts + ['preview' => $preview]);
    }

    /** The tree D6 is written from. */
    public function mqaTree(CurriculumScope $scope, int $courseId): Tree
    {
        $presented = app(CourseRecordsAction::class)->present($scope, $courseId);
        $course = CurriculumCourse::query()->where('workspace_id', $scope->workspaceId)->findOrFail($courseId);
        $subjects = [];
        foreach ($presented['subjects'] as $s) {
            $subjects[] = ['record' => app(SubjectRecordsAction::class)->present($scope, $s['id']), 'semester' => $s['semester'], 'kind' => $s['kind']];
        }
        $type = $course->qualification_type;
        $mqa = app(MqaAction::class);

        return MqaProgramme::build($scope->workspaceName, $mqa->institution($scope), $course->attributesToArray(), $type ? (string) __('curriculum.qtype_'.$type, [], 'en') : '', $mqa->programme($scope, $courseId), $presented['objectives'], $subjects,
            DB::table('curriculum_clauses')->where('workspace_id', $scope->workspaceId)->where('course_id', $course->id)->pluck('text', 'key')->all(), $this->level($course));
    }

    /**
     * A zip of the whole course as Word files: D3, and each subject's D1
     * and D2, in a folder per subject; with the MQA layout on, also D6 and
     * each subject's D4. Word only, so a large course does
     * not wait on a PDF per document; each PDF is made from its own tab.
     */
    public function makePack(CurriculumScope $scope, int $courseId): int
    {
        $this->mayMake($scope);
        if (! app(BillingAction::class)->mayFinalise($scope, $courseId)) {
            throw ValidationException::withMessages(['document' => __('curriculum.billing_pay_for_zip')]);
        }
        $counts = $this->courseErrors($scope, $courseId);
        $writer = app(WordWriter::class);
        $path = tempnam(sys_get_temp_dir(), 'curzip');
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not open a zip.');
        }
        // With the MQA layout on, the workspace's MQA documents go in too (D6 at the root, each D4 beside its D1).
        $mqa = app(MqaAction::class)->on($scope);
        $zip->addFromString('D3-course-document.docx', $writer->write($this->courseTree($scope, $courseId)));
        $subjects = DB::table('curriculum_subjects')->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)->orderBy('code')->orderBy('id')->get(['id', 'code', 'name']);
        foreach ($subjects as $s) {
            $folder = Str::slug($s->code ?: 'subject-'.$s->id).'/';
            $zip->addFromString($folder.'D1-subject-outline.docx', $writer->write($this->subjectTree($scope, (int) $s->id, DocumentType::SubjectOutline)));
            $zip->addFromString($folder.'D2-approval-form.docx', $writer->write($this->subjectTree($scope, (int) $s->id, DocumentType::ApprovalForm)));
            if ($mqa) {
                $zip->addFromString($folder.'D4-module-outline.docx', $writer->write($this->subjectTree($scope, (int) $s->id, DocumentType::MqaOutline)));
            }
        }
        if ($mqa) {
            $zip->addFromString('D6-programme-accreditation.docx', $writer->write($this->mqaTree($scope, $courseId)));
        }
        $zip->close();
        $bytes = (string) file_get_contents($path);
        @unlink($path);

        return $this->keep($scope, $courseId, null, 'ZIP', 'zip', $bytes, $counts);
    }

    /** The tree a subject's document is written from — the same for Word and PDF. */
    public function subjectTree(CurriculumScope $scope, int $subjectId, DocumentType $type): Tree
    {
        $record = app(SubjectRecordsAction::class)->present($scope, $subjectId);
        $course = CurriculumCourse::query()->where('workspace_id', $scope->workspaceId)->findOrFail($record['course']['id']);
        $clauses = DB::table('curriculum_clauses')->where('workspace_id', $scope->workspaceId)->where('course_id', $course->id)->pluck('text', 'key')->all();
        $summary = ['title' => (string) $course->title, 'short_name' => $course->short_name, 'faculty' => $course->faculty, 'department' => $course->department];

        if ($type === DocumentType::ApprovalForm) {
            return ApprovalForm::build($record, $summary, $clauses, $this->limits($scope));
        }
        if ($type === DocumentType::MqaOutline) {
            return MqaOutline::build($record, (string) $course->title, $clauses, $this->level($course));
        }
        $updated = $record['subject']['updated_on'] ? \Carbon\Carbon::parse($record['subject']['updated_on']) : now();

        return SubjectOutline::build($record, $summary, $clauses, $updated->format('j-n-Y'));
    }

    /** The tree D3 is written from. */
    public function courseTree(CurriculumScope $scope, int $courseId): Tree
    {
        $presented = app(CourseRecordsAction::class)->present($scope, $courseId);
        $course = CurriculumCourse::query()->where('workspace_id', $scope->workspaceId)->findOrFail($courseId);
        $subjects = [];
        $ids = ['course' => [], 'subjects' => []];
        foreach ($presented['subjects'] as $s) {
            $subjects[] = ['record' => app(SubjectRecordsAction::class)->present($scope, $s['id']), 'semester' => $s['semester'], 'kind' => $s['kind'], 'group' => $s['elective_group']];
            $ids['subjects'][$s['id']] = array_values(array_unique(array_column(app(RunChecksAction::class)->subject($scope, $s['id'])['findings'], 'id')));
        }
        $ids['course'] = array_values(array_unique(array_column(app(RunChecksAction::class)->course($scope, $courseId)['findings'], 'id')));
        $type = $course->qualification_type;
        $qualification = $type ? (string) __('curriculum.qtype_'.$type, [], 'en') : '';
        $columns = $course->attributesToArray();
        unset($columns['stage']);

        return CourseDocument::build($columns + ['stage' => $course->stage->value], $qualification, $presented['objectives'], $subjects, $ids, app(VersionsAction::class)->annex($scope, $courseId));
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
        $stem = $document->subject_id
            ? (DB::table('curriculum_subjects')->where('workspace_id', $scope->workspaceId)->where('id', $document->subject_id)->value('code') ?: 'subject-'.$document->subject_id)
            : $this->courseStem($scope, (int) $document->course_id);
        $mime = match ($document->format) {
            'pdf' => 'application/pdf',
            'zip' => 'application/zip',
            default => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        };

        return [
            'path' => Storage::disk(self::DISK)->path($document->path),
            'name' => Str::slug($stem).'-'.strtolower($document->type).'-'.(self::NAMES[$document->type] ?? 'document').'.'.$document->format,
            'mime' => $mime,
        ];
    }

    /** A course's file name: its short name, else its title, shortened. */
    private function courseStem(CurriculumScope $scope, int $courseId): string
    {
        $course = DB::table('curriculum_courses')->where('workspace_id', $scope->workspaceId)->where('id', $courseId)->first(['short_name', 'title']);

        return (string) ($course?->short_name ?: Str::limit(Str::slug((string) $course?->title), 40, '') ?: 'course-'.$courseId);
    }

    /**
     * S10: a course not yet paid for by a paying workspace gets a marked
     * preview; everyone else, the final document. A preview is a PDF only:
     * in a Word file the mark is a line anyone can delete (the owner,
     * 2026-12-03).
     *
     * @return array{0: Tree, 1: bool}
     */
    private function finalOrPreview(CurriculumScope $scope, int $courseId, Tree $tree, string $format): array
    {
        if (app(BillingAction::class)->mayFinalise($scope, $courseId)) {
            return [$tree, false];
        }
        if ($format !== 'pdf') {
            throw ValidationException::withMessages(['document' => __('curriculum.billing_preview_pdf_only')]);
        }

        return [Preview::stamp($tree), true];
    }

    /** The course's MNQF level: its own, or its qualification type's in the framework data. */
    private function level(CurriculumCourse $course): ?int
    {
        if ($course->mnqf_level !== null) {
            return (int) $course->mnqf_level;
        }
        $q = app(ReadFrameworkAction::class)->current()['data']['qualifications'][$course->qualification_type ?? ''] ?? null;

        return $q === null ? null : (int) $q['level'];
    }

    private function mayMake(CurriculumScope $scope): void
    {
        if (! $scope->canEdit()) {
            throw new AuthorizationException(__('curriculum.error_read_only'));
        }
    }

    private function refuseErrors(int $errors): void
    {
        if ($errors > 0) {
            throw ValidationException::withMessages(['document' => __('curriculum.document_blocked', ['count' => $errors])]);
        }
    }

    /** @return array{error: int, warning: int, note: int} the course's and every subject's errors, all of which stop D3 */
    private function courseErrors(CurriculumScope $scope, int $courseId): array
    {
        $result = app(RunChecksAction::class)->course($scope, $courseId);
        $counts = $result['counts'];
        foreach ($result['subjects'] as $s) {
            foreach (['error', 'warning', 'note'] as $k) {
                $counts[$k] += $s['counts'][$k];
            }
        }
        $this->refuseErrors($counts['error']);

        return $counts;
    }

    private function bytes(Tree $tree, string $format): string
    {
        if ($format !== 'pdf') {
            return app(WordWriter::class)->write($tree);
        }
        $converter = app(PdfConverterInterface::class);
        if (! $converter->enabled()) {
            throw ValidationException::withMessages(['document' => __('curriculum.document_no_pdf')]);
        }

        return $converter->fromHtml((new HtmlWriter)->write($tree, PrintFontFaces::forFile()));
    }

    /** @param array{error: int, warning: int, note: int} $counts */
    private function keep(CurriculumScope $scope, int $courseId, ?int $subjectId, string $type, string $format, string $bytes, array $counts): int
    {
        $path = 'curriculum/'.$scope->workspaceId.'/'.$courseId.'/'.Str::uuid().'.'.$format;
        Storage::disk(self::DISK)->put($path, $bytes);

        return (int) CurriculumDocument::query()->create([
            'workspace_id' => $scope->workspaceId,
            'course_id' => $courseId,
            'subject_id' => $subjectId,
            'type' => $type,
            'format' => $format,
            'path' => $path,
            'size' => strlen($bytes),
            'checks_snapshot' => $counts,
            'generated_by' => $scope->userId,
        ])->id;
    }

    /** @return list<array{id: int, type: string, format: string, size: int, created_at: string}> */
    private function rows($query): array
    {
        return $query->latest('id')->limit(30)->get()
            ->map(fn (CurriculumDocument $d) => ['id' => (int) $d->id, 'type' => (string) $d->type, 'format' => (string) $d->format, 'size' => (int) $d->size, 'preview' => (bool) data_get($d->checks_snapshot, 'preview', false), 'created_at' => $d->created_at?->format('Y-m-d H:i') ?? ''])
            ->values()->all();
    }

    /** @return array<string, int|bool> */
    private function limits(CurriculumScope $scope): array
    {
        return WorkspaceLimits::from((array) (CurriculumWorkspace::query()->whereKey($scope->workspaceId)->first()?->settings ?? []));
    }
}
