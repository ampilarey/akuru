<?php

namespace App\Domains\Curriculum\Actions\Workspace;

use App\Domains\Curriculum\DTOs\AssistantRequest;
use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Models\CurriculumAssistantRun;
use App\Domains\Curriculum\Models\CurriculumCourse;
use App\Domains\Curriculum\Models\CurriculumImport;
use App\Domains\Curriculum\Support\ImportSchema;
use App\Domains\Curriculum\Support\OutlineText;
use App\Domains\Curriculum\Support\SubjectDomains;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Old outlines read into the form (CURRICULUM_BUILD_SPEC §12 S8). A Word
 * file or a PDF is uploaded — one subject each, many at once for a whole
 * course — after the person confirms it is their institution's own. The
 * assistant proposes the outline's values, each with the passage it came
 * from. Nothing is saved until a person accepts or corrects each value;
 * then a subject is made from what they accepted, and only that.
 */
class ImportAction
{
    public const DISK = 'local';

    /** @param list<UploadedFile> $files */
    public function upload(CurriculumScope $scope, int $courseId, array $files, bool $confirmedOwn): array
    {
        $this->mayEdit($scope);
        $this->course($scope, $courseId);
        if (! $confirmedOwn) {
            throw ValidationException::withMessages(['confirmed_own' => __('curriculum.import_confirm_needed')]);
        }
        if (! in_array('import', app(AssistantAction::class)->offered($scope), true)) {
            throw ValidationException::withMessages(['files' => __('curriculum.assistant_off')]);
        }
        $ids = [];
        foreach ($files as $file) {
            $mime = $file->getClientOriginalExtension() === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
            $path = $file->storeAs('curriculum/'.$scope->workspaceId.'/imports', Str::uuid().'.'.($mime === 'application/pdf' ? 'pdf' : 'docx'), self::DISK);
            $import = CurriculumImport::query()->create([
                'workspace_id' => $scope->workspaceId, 'course_id' => $courseId, 'path' => $path,
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 200), 'mime' => $mime,
                'status' => 'queued', 'confirmed_own' => true, 'created_by' => $scope->userId,
            ]);
            $this->read($scope, $import);
            $ids[] = (int) $import->id;
        }

        return $ids;
    }

    /** @return list<array<string, mixed>> a course's imports, newest first, each brought up to date with its call */
    public function list(CurriculumScope $scope, int $courseId): array
    {
        $this->course($scope, $courseId);

        return CurriculumImport::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)->latest('id')->limit(50)->get()
            ->map(fn (CurriculumImport $i) => $this->summary($this->refresh($scope, $i)))->values()->all();
    }

    /** @return array<string, mixed> one import with its proposal, for the review screen */
    public function present(CurriculumScope $scope, int $importId): array
    {
        $import = $this->refresh($scope, $this->import($scope, $importId));

        return $this->summary($import) + ['proposal' => $import->proposal, 'course_id' => (int) $import->course_id];
    }

    /**
     * Make the subject from what the person accepted — only that.
     *
     * @param  array{subject?: array<string, ?string>, outcomes?: list<array>, weeks?: list<array>, assessments?: list<array>, texts?: list<array>, semester?: ?int}  $accepted
     */
    public function accept(CurriculumScope $scope, int $importId, array $accepted): int
    {
        $this->mayEdit($scope);
        $import = $this->import($scope, $importId);
        if ($import->status !== 'proposed') {
            throw ValidationException::withMessages(['import' => __('curriculum.import_not_ready')]);
        }
        $fields = array_intersect_key(array_map(fn ($v) => $v === null ? null : trim((string) $v), (array) ($accepted['subject'] ?? [])), array_flip(ImportSchema::SUBJECT_FIELDS));
        if (blank($fields['name'] ?? null)) {
            throw ValidationException::withMessages(['subject.name' => __('curriculum.import_name_needed')]);
        }
        $credits = $this->number($fields['credits'] ?? null) ?? 15;
        $records = app(SubjectRecordsAction::class);

        $subjectId = DB::transaction(function () use ($scope, $import, $accepted, $fields, $credits, $records): int {
            $subject = $records->create($scope, (int) $import->course_id, [
                'name' => $fields['name'], 'code' => $fields['code'] ?? null, 'credits' => (int) $credits,
                'semester' => $this->number($fields['semester'] ?? null) ?? ($accepted['semester'] ?? null), 'kind' => 'core',
            ]);
            $details = array_filter([
                'name_alt' => $fields['name_alt'] ?? null, 'synopsis' => $fields['synopsis'] ?? null,
                'lecturer_requirement' => $fields['lecturer_requirement'] ?? null,
                'learning_hours' => $this->number($fields['learning_hours'] ?? null),
                'contact_hours' => $this->number($fields['contact_hours'] ?? null),
                'year' => $this->number($fields['year'] ?? null),
            ], fn ($v) => $v !== null && $v !== '');
            if ($details !== []) {
                $records->update($scope, (int) $subject->id, $details);
            }
            $outcomes = array_values(array_filter(array_map(fn ($o) => [
                'text' => trim((string) ($o['text'] ?? '')),
                'domains' => array_values(array_intersect((array) ($o['domains'] ?? []), SubjectDomains::ALL)),
            ], (array) ($accepted['outcomes'] ?? [])), fn ($o) => $o['text'] !== ''));
            if ($outcomes !== []) {
                $records->saveOutcomes($scope, (int) $subject->id, $outcomes);
            }
            foreach ((array) ($accepted['weeks'] ?? []) as $w) {
                $number = (int) ($w['number'] ?? 0);
                if ($number < 1) {
                    continue;
                }
                $records->saveWeek($scope, (int) $subject->id, $number, [
                    'topic' => $w['topic'] ?? null, 'pedagogy' => $w['pedagogy'] ?? null,
                    'credits' => $this->number($w['credits'] ?? null), 'learning_hours' => $this->number($w['learning_hours'] ?? null), 'contact_hours' => $this->number($w['contact_hours'] ?? null),
                    'subtopics' => array_values(array_filter(array_map('trim', (array) ($w['subtopics'] ?? [])))),
                    'objectives' => array_values(array_filter(array_map('trim', (array) ($w['objectives'] ?? [])))),
                    'readings' => array_values(array_filter(array_map(fn ($r) => ['text' => trim((string) ($r['text'] ?? '')), 'pages' => trim((string) ($r['pages'] ?? ''))], (array) ($w['readings'] ?? [])), fn ($r) => $r['text'] !== '')),
                    'outcome_ids' => [],
                ]);
            }
            $tasks = array_values(array_filter(array_map(fn ($a) => [
                'task' => trim((string) ($a['task'] ?? '')), 'type' => $a['type'] ?? null, 'length' => $a['length'] ?? null,
                'weight' => $this->number($a['weight'] ?? null), 'due' => $a['due'] ?? null,
                'aided' => in_array($a['aided'] ?? null, ['aided', 'unaided', 'either'], true) ? $a['aided'] : null,
                'details' => $a['details'] ?? null, 'outcome_ids' => [],
            ], (array) ($accepted['assessments'] ?? [])), fn ($a) => $a['task'] !== ''));
            if ($tasks !== []) {
                $records->saveAssessments($scope, (int) $subject->id, $tasks);
            }
            $texts = array_values(array_filter(array_map(fn ($t) => [
                'kind' => ($t['kind'] ?? 'core') === 'supplementary' ? 'supplementary' : 'core',
                'author' => $t['author'] ?? null, 'title' => trim((string) ($t['title'] ?? '')),
                'year' => $this->number($t['year'] ?? null), 'publisher' => $t['publisher'] ?? null,
            ], (array) ($accepted['texts'] ?? [])), fn ($t) => $t['title'] !== ''));
            if ($texts !== []) {
                $records->saveTexts($scope, (int) $subject->id, $texts);
            }

            return (int) $subject->id;
        });
        $import->update(['status' => 'saved', 'subject_id' => $subjectId, 'accepted' => $accepted]);

        return $subjectId;
    }

    public function discard(CurriculumScope $scope, int $importId): int
    {
        $this->mayEdit($scope);
        $import = $this->import($scope, $importId);
        Storage::disk(self::DISK)->delete($import->path);
        $import->delete();

        return (int) $import->course_id;
    }

    /** Hand the file to the assistant. A Word file goes as its text; a PDF goes whole. */
    private function read(CurriculumScope $scope, CurriculumImport $import): void
    {
        $path = Storage::disk(self::DISK)->path($import->path);
        if ($import->mime === 'application/pdf') {
            $input = 'Read the attached subject outline.';
            $file = $path;
        } else {
            $text = OutlineText::fromDocx($path);
            if ($text === null || $text === '') {
                $import->update(['status' => 'failed', 'error' => (string) __('curriculum.import_unreadable')]);

                return;
            }
            if (mb_strlen($text) > OutlineText::LIMIT) {
                $import->update(['status' => 'failed', 'error' => (string) __('curriculum.import_too_long')]);

                return;
            }
            $input = "The subject outline follows.\n\n".$text;
            $file = null;
        }
        $runId = app(AssistantAction::class)->ask($scope, new AssistantRequest('import', ImportSchema::INSTRUCTIONS, $input, ImportSchema::schema(), $file, $file ? 'application/pdf' : null), ['import_id' => (int) $import->id]);
        $import->update(['run_id' => $runId, 'status' => 'reading']);
        $this->refresh($scope, $import);
    }

    /** Copy a finished call's answer into the import. */
    private function refresh(CurriculumScope $scope, CurriculumImport $import): CurriculumImport
    {
        if ($import->status !== 'reading' || $import->run_id === null) {
            return $import;
        }
        $run = CurriculumAssistantRun::query()->where('workspace_id', $scope->workspaceId)->find($import->run_id);
        if ($run?->status === 'done') {
            $import->update(['status' => 'proposed', 'proposal' => $run->result]);
        } elseif ($run?->status === 'failed' || $run === null) {
            $import->update(['status' => 'failed', 'error' => $run?->error ?? (string) __('curriculum.assistant_error_service')]);
        }

        return $import->fresh();
    }

    /** @return array{id: int, name: string, mime: string, status: string, error: ?string, subject_id: ?int, created_at: string} */
    private function summary(CurriculumImport $i): array
    {
        return ['id' => (int) $i->id, 'name' => (string) $i->original_name, 'mime' => (string) $i->mime, 'status' => (string) $i->status, 'error' => $i->error, 'subject_id' => $i->subject_id, 'created_at' => $i->created_at?->format('Y-m-d H:i') ?? ''];
    }

    private function number(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            return (float) $value;
        }

        return preg_match('/\d+(?:\.\d+)?/', (string) $value, $m) ? (float) $m[0] : null;
    }

    private function import(CurriculumScope $scope, int $importId): CurriculumImport
    {
        return CurriculumImport::query()->where('workspace_id', $scope->workspaceId)->findOrFail($importId);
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
