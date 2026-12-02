<?php

use App\Domains\Curriculum\Actions\Workspace\DocumentsAction;
use App\Domains\Curriculum\Contracts\WordWriter;
use App\Domains\Curriculum\Contracts\WritingAssistant;
use App\Domains\Curriculum\DTOs\AssistantAnswer;
use App\Domains\Curriculum\DTOs\AssistantRequest;
use App\Domains\Curriculum\Enums\DocumentType;
use App\Domains\Curriculum\Models\CurriculumImport;
use App\Domains\Curriculum\Models\CurriculumMember;
use App\Domains\Curriculum\Models\CurriculumSubject;
use App\Domains\Curriculum\Models\CurriculumWeek;
use App\Domains\Curriculum\Support\OutlineText;
use App\Domains\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Akuru Curriculum S8 (CURRICULUM_BUILD_SPEC §12): an old outline lands in
 * the form with every value reviewable, and nothing is saved without
 * acceptance. The outline is one the tool itself writes from a synthetic
 * subject (never the owner's), and a stand-in plays the assistant.
 */
uses(RefreshDatabase::class);

/** A proposal in the import schema's shape, as the assistant would give it. */
function s8Proposal(): array
{
    $f = fn (?string $v, ?string $s = null) => ['value' => $v, 'source' => $s ?? $v];

    return [
        'subject' => [
            'code' => $f('OLD701', 'SUBJECT CODE | OLD701'), 'name' => $f('ތަޙުޤީޤުގެ އުސޫލު'), 'name_alt' => $f('أصول البحث'),
            'synopsis' => $f('A synthetic subject about method.'), 'credits' => $f('15 credits', 'CREDITS | 15'), 'learning_hours' => $f('150'),
            'contact_hours' => $f('60 Hours'), 'lecturer_requirement' => $f('Master\'s degree'), 'year' => $f('1'), 'semester' => $f('2'),
        ],
        'outcomes' => [
            ['text' => 'ތަޙުޤީޤުގެ ބާވަތްތައް ބަޔާންކުރުން.', 'domains' => ['knowledge'], 'source' => '1. ތަޙުޤީޤުގެ ބާވަތްތައް'],
            ['text' => 'أن يحلل الطالب الأدلة.', 'domains' => ['cognitive'], 'source' => '2. أن يحلل'],
        ],
        'weeks' => [
            ['number' => 1, 'topic' => 'Topic 1', 'pedagogy' => 'Lecture', 'credits' => '1', 'learning_hours' => '10', 'contact_hours' => '4', 'subtopics' => ['Part 1'], 'objectives' => ['Explain part 1.'], 'readings' => [['text' => 'Sample, A. Methods Today.', 'pages' => '1']], 'source' => 'Week 1'],
            ['number' => 2, 'topic' => 'Topic 2', 'pedagogy' => 'Lecture', 'credits' => '1', 'learning_hours' => '10', 'contact_hours' => '4', 'subtopics' => [], 'objectives' => [], 'readings' => [], 'source' => 'Week 2'],
        ],
        'assessments' => [['task' => 'Proposal', 'type' => 'Written', 'length' => '2000 words', 'weight' => '40%', 'due' => 'Week 7', 'aided' => 'aided', 'details' => 'A proposal.', 'source' => '1 | Proposal']],
        'texts' => [['kind' => 'core', 'author' => 'Sample, A.', 'title' => 'Methods Today', 'year' => '2025', 'publisher' => 'Sample Press', 'source' => 'Sample, A. (2025)']],
    ];
}

function s8StandIn(?AssistantAnswer $answer = null): object
{
    $standIn = new class($answer) implements WritingAssistant
    {
        /** @var list<AssistantRequest> */
        public array $asked = [];

        public function __construct(private ?AssistantAnswer $answer) {}

        public function available(): bool
        {
            return true;
        }

        public function ask(AssistantRequest $request): AssistantAnswer
        {
            $this->asked[] = $request;

            return $this->answer ?? new AssistantAnswer(true, s8Proposal(), null, 'stand-in', 900, 700);
        }
    };
    app()->instance(WritingAssistant::class, $standIn);
    config(['curriculum.assistant.enabled' => true, 'curriculum.assistant.features.import' => true]);

    return $standIn;
}

/** A Word outline the tool writes itself, from a clean synthetic subject. */
function s8Outline($workspace, User $owner, $course): UploadedFile
{
    $subject = curCleanSubject($owner, $course, ['code' => 'SRC701']);
    $bytes = app(WordWriter::class)->write(app(DocumentsAction::class)->subjectTree(curScope($workspace, $owner), $subject->id, DocumentType::SubjectOutline));
    $path = tempnam(sys_get_temp_dir(), 's8').'.docx';
    file_put_contents($path, $bytes);

    return new UploadedFile($path, 'old-outline.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);
}

it('reads a Word outline as text, paragraphs and table rows in document order', function () {
    [$workspace, $owner] = curWorkspace();
    $file = s8Outline($workspace, $owner, curCourse($owner));
    $text = OutlineText::fromDocx($file->getRealPath());
    expect($text)->toStartWith('Subject Outline')->toContain('SUBJECT CODE | SRC701')->toContain('ތަޙުޤީޤުގެ ބާވަތްތައް')->toContain('أن يحلل الطالب الأدلة.')
        ->and(strpos($text, '2. Synopsis'))->toBeLessThan(strpos($text, '8.1 Core Texts'));
});

it('shows no import until the office switches it on, and refuses an upload while it is off', function () {
    Storage::fake('local');
    [$workspace, $owner] = curWorkspace();
    $course = curCourse($owner);
    $file = s8Outline($workspace, $owner, $course);

    curWeb()->actingAs($owner)->get("/curriculum/courses/{$course->id}")->assertInertia(fn (Assert $page) => $page->where('assistant', [])->where('imports', []));
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/imports", ['files' => [$file], 'confirmed_own' => '1'])->assertSessionHasErrors('files');
    expect(CurriculumImport::query()->count())->toBe(0);
});

it('lands an outline in the form with every value reviewable, and saves nothing without acceptance', function () {
    Storage::fake('local');
    [$workspace, $owner] = curWorkspace();
    $course = curCourse($owner);
    $standIn = s8StandIn();
    $file = s8Outline($workspace, $owner, $course);
    $before = CurriculumSubject::query()->count();

    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/imports", ['files' => [$file]])->assertSessionHasErrors('confirmed_own');
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/imports", ['files' => [$file], 'confirmed_own' => '1'])->assertSessionHasNoErrors();

    $import = CurriculumImport::query()->sole();
    expect($import->status)->toBe('proposed')->and($import->confirmed_own)->toBeTrue()
        ->and(CurriculumSubject::query()->count())->toBe($before)
        ->and($standIn->asked[0]->feature)->toBe('import')
        ->and($standIn->asked[0]->input)->toContain('SUBJECT CODE | SRC701')
        ->and($standIn->asked[0]->instructions)->toContain('never translate')
        ->and($standIn->asked[0]->schema['properties'])->toHaveKeys(['subject', 'outcomes', 'weeks', 'assessments', 'texts']);
    Storage::disk('local')->assertExists($import->path);

    curWeb()->actingAs($owner)->get("/curriculum/imports/{$import->id}")->assertInertia(fn (Assert $page) => $page
        ->component('Curriculum/Import')->where('status', 'proposed')
        ->where('proposal.subject.code.source', 'SUBJECT CODE | OLD701')->has('proposal.weeks', 2));
    curWeb()->actingAs($owner)->get("/curriculum/courses/{$course->id}")->assertInertia(fn (Assert $page) => $page->where('assistant', ['import'])->where('imports.0.status', 'proposed'));
});

it('makes the subject from the accepted values only, corrected where the person corrected them', function () {
    Storage::fake('local');
    [$workspace, $owner] = curWorkspace();
    $course = curCourse($owner);
    s8StandIn();
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/imports", ['files' => [s8Outline($workspace, $owner, $course)], 'confirmed_own' => '1']);
    $import = CurriculumImport::query()->sole();
    $proposal = s8Proposal();

    curWeb()->actingAs($owner)->post("/curriculum/imports/{$import->id}/accept", ['subject' => ['code' => 'OLD701']])->assertSessionHasErrors('subject.name');
    $response = curWeb()->actingAs($owner)->post("/curriculum/imports/{$import->id}/accept", [
        'subject' => ['name' => 'ތަޙުޤީޤުގެ އުސޫލު (corrected)', 'code' => 'OLD701', 'credits' => '15 credits', 'semester' => '2'],
        'outcomes' => [$proposal['outcomes'][0]],
        'weeks' => [$proposal['weeks'][0]],
        'texts' => $proposal['texts'],
    ]);
    $subject = CurriculumSubject::query()->where('code', 'OLD701')->sole();
    $response->assertRedirect("/curriculum/subjects/{$subject->id}");

    expect($subject->name)->toBe('ތަޙުޤީޤުގެ އުސޫލު (corrected)')->and($subject->credits)->toBe(15)
        ->and($subject->synopsis)->toBeNull()                                           // proposed, not accepted
        ->and($subject->outcomes()->count())->toBe(1)
        ->and(CurriculumWeek::query()->where('subject_id', $subject->id)->where('number', 1)->value('topic'))->toBe('Topic 1')
        ->and(CurriculumWeek::query()->where('subject_id', $subject->id)->where('number', 2)->value('topic'))->toBeNull()
        ->and($import->fresh()->status)->toBe('saved')->and($import->fresh()->subject_id)->toBe($subject->id);
    curWeb()->actingAs($owner)->post("/curriculum/imports/{$import->id}/accept", ['subject' => ['name' => 'Again']])->assertSessionHasErrors('import');
});

it('hands a PDF to the assistant whole, and records a failed reading as one sentence', function () {
    Storage::fake('local');
    [, $owner] = curWorkspace();
    $course = curCourse($owner);
    $standIn = s8StandIn(AssistantAnswer::failed('stand-in', 'The assistant is busy. Try again in a minute.'));
    $pdf = UploadedFile::fake()->createWithContent('outline.pdf', "%PDF-1.4\nsynthetic\n%%EOF");

    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/imports", ['files' => [$pdf], 'confirmed_own' => '1'])->assertSessionHasNoErrors();
    $import = CurriculumImport::query()->sole();
    expect($standIn->asked[0]->fileMime)->toBe('application/pdf')->and($standIn->asked[0]->filePath)->toEndWith('.pdf')
        ->and($import->status)->toBe('failed')->and($import->error)->toBe('The assistant is busy. Try again in a minute.');

    $broken = UploadedFile::fake()->createWithContent('broken.docx', 'not a zip');
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/imports", ['files' => [$broken], 'confirmed_own' => '1']);
    expect(CurriculumImport::query()->latest('id')->first()->error)->toBe(__('curriculum.import_unreadable'));
});

it('keeps a reviewer to reading, another workspace out, and discards an import with its file', function () {
    Storage::fake('local');
    [$workspace, $owner] = curWorkspace();
    $reviewer = User::factory()->create();
    CurriculumMember::query()->create(['workspace_id' => $workspace->id, 'user_id' => $reviewer->id, 'role' => 'reviewer']);
    $course = curCourse($owner);
    s8StandIn();
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/imports", ['files' => [s8Outline($workspace, $owner, $course)], 'confirmed_own' => '1']);
    $import = CurriculumImport::query()->sole();

    curWeb()->actingAs($reviewer)->get("/curriculum/imports/{$import->id}")->assertOk();
    curWeb()->actingAs($reviewer)->post("/curriculum/imports/{$import->id}/accept", ['subject' => ['name' => 'x']])->assertForbidden();
    curWeb()->actingAs($reviewer)->post("/curriculum/courses/{$course->id}/imports", ['files' => [UploadedFile::fake()->create('a.docx', 10)], 'confirmed_own' => '1'])->assertForbidden();
    [, $stranger] = curWorkspace();
    curWeb()->actingAs($stranger)->get("/curriculum/imports/{$import->id}")->assertNotFound();

    curWeb()->actingAs($owner)->post("/curriculum/imports/{$import->id}/discard")->assertRedirect("/curriculum/courses/{$course->id}?tab=import");
    expect(CurriculumImport::query()->count())->toBe(0);
    Storage::disk('local')->assertMissing($import->path);
});

it('speaks three languages on the import screens', function () {
    foreach (['en', 'dv', 'ar'] as $locale) {
        foreach (['tab_import', 'import_intro', 'import_confirm', 'import_save', 'import_name_needed', 'import_status_proposed', 'import_field_lecturer_requirement'] as $key) {
            expect(trans("curriculum.{$key}", [], $locale))->not->toBe("curriculum.{$key}");
        }
    }
});
