<?php

use App\Domains\Curriculum\Contracts\WritingAssistant;
use App\Domains\Curriculum\DTOs\AssistantAnswer;
use App\Domains\Curriculum\DTOs\AssistantRequest;
use App\Domains\Curriculum\Models\CurriculumDocument;
use App\Domains\Curriculum\Models\CurriculumMember;
use App\Domains\Curriculum\Models\CurriculumOutcome;
use App\Domains\Curriculum\Models\CurriculumSubject;
use App\Domains\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Akuru Curriculum S9 (CURRICULUM_BUILD_SPEC §12): draft a field, improve
 * wording, check outcomes and objectives, translate for the reading copy,
 * consistency across a course. Each returns a suggestion a person must
 * accept; none writes to the record itself. A stand-in plays the assistant.
 */
uses(RefreshDatabase::class);

function s9StandIn(): object
{
    $standIn = new class implements WritingAssistant
    {
        /** @var list<AssistantRequest> */
        public array $asked = [];

        public function available(): bool
        {
            return true;
        }

        public function ask(AssistantRequest $request): AssistantAnswer
        {
            $this->asked[] = $request;
            $props = array_keys($request->schema['properties'] ?? []);
            $data = match (true) {
                in_array('items', $props, true) => ['items' => ['ތަޙުޤީޤުގެ ބާވަތްތައް ވަކިވަކިން ބަޔާންކުރުން.', 'Evaluate evidence for a claim.', 'Design a small study.', 'Present findings to peers.']],
                in_array('text', $props, true) => ['text' => 'ތަޙުޤީޤުގެ އުސޫލުތައް ދަސްކޮށްދޭ މާއްދާއެކެވެ.'],
                in_array('sections', $props, true) => ['sections' => [['heading' => 'Expected Learning Outcomes', 'original' => 'ތަޙުޤީޤުގެ ބާވަތްތައް', 'translation' => '1. Describe the kinds of research.']]],
                default => ['findings' => [['where' => 'Week 3', 'problem' => '"Understand" is not measurable.', 'suggestion' => 'Explain …', 'subjects' => 'SYN701, SYN702']]],
            };

            return new AssistantAnswer(true, $data, null, 'stand-in', 400, 120);
        }
    };
    app()->instance(WritingAssistant::class, $standIn);
    config(['curriculum.assistant.enabled' => true]);
    foreach (['draft', 'improve', 'check', 'translate', 'consistency'] as $f) {
        config(["curriculum.assistant.features.{$f}" => true]);
    }

    return $standIn;
}

it('drafts and improves a field as a suggestion, and writes only what the person accepts, as corrected', function () {
    [$workspace, $owner] = curWorkspace();
    $course = curCourse($owner);
    $subject = curCleanSubject($owner, $course);
    $standIn = s9StandIn();
    $synopsis = $subject->synopsis;

    $runId = curWeb()->actingAs($owner)->postJson("/curriculum/subjects/{$subject->id}/assist", ['feature' => 'improve', 'field' => 'synopsis'])->assertOk()->json('run_id');
    curWeb()->actingAs($owner)->getJson("/curriculum/assist/runs/{$runId}")->assertOk()->assertJson(['status' => 'done', 'result' => ['text' => 'ތަޙުޤީޤުގެ އުސޫލުތައް ދަސްކޮށްދޭ މާއްދާއެކެވެ.']]);
    expect($standIn->asked[0]->instructions)->toContain('Improve the wording')->and($standIn->asked[0]->input)->toContain('MNQF level: 9')->toContain('Synopsis: A synthetic subject about method.')
        ->and(CurriculumSubject::query()->find($subject->id)->synopsis)->toBe($synopsis); // asking wrote nothing

    curWeb()->actingAs($owner)->post("/curriculum/assist/runs/{$runId}/accept", ['text' => 'ތަޙުޤީޤުގެ އުސޫލު (corrected).'])->assertSessionHasNoErrors();
    expect(CurriculumSubject::query()->find($subject->id)->synopsis)->toBe('ތަޙުޤީޤުގެ އުސޫލު (corrected).');

    // Improving outcomes keeps each outcome's id and domains, so the weeks and tasks that cover it survive.
    $before = CurriculumOutcome::query()->where('subject_id', $subject->id)->orderBy('position')->get(['id', 'domains']);
    $runId = curWeb()->actingAs($owner)->postJson("/curriculum/subjects/{$subject->id}/assist", ['feature' => 'improve', 'field' => 'outcomes'])->json('run_id');
    $items = curWeb()->actingAs($owner)->getJson("/curriculum/assist/runs/{$runId}")->json('result.items');
    curWeb()->actingAs($owner)->post("/curriculum/assist/runs/{$runId}/accept", ['items' => $items])->assertSessionHasNoErrors();
    $after = CurriculumOutcome::query()->where('subject_id', $subject->id)->orderBy('position')->get(['id', 'domains', 'text']);
    expect($after->pluck('id')->all())->toBe($before->pluck('id')->all())->and($after->pluck('domains')->all())->toBe($before->pluck('domains')->all())
        ->and($after[1]->text)->toBe('Evaluate evidence for a claim.')
        ->and(DB::table('curriculum_week_outcomes')->whereIn('outcome_id', $before->pluck('id'))->count())->toBe(15);

    // Drafting outcomes is only for a subject without any.
    curWeb()->actingAs($owner)->postJson("/curriculum/subjects/{$subject->id}/assist", ['feature' => 'draft', 'field' => 'outcomes'])->assertStatus(422)->assertJsonValidationErrors('field');
    // A check, or anything already accepted, has nothing to accept.
    $check = curWeb()->actingAs($owner)->postJson("/curriculum/subjects/{$subject->id}/assist", ['feature' => 'check'])->json('run_id');
    curWeb()->actingAs($owner)->post("/curriculum/assist/runs/{$check}/accept", ['text' => 'x'])->assertSessionHasErrors('run');
});

it('checks outcomes and objectives, and checks a course for consistency, as advice only', function () {
    [, $owner] = curWorkspace();
    $course = curCourse($owner);
    $subject = curCleanSubject($owner, $course, ['code' => 'SYN701']);
    curCleanSubject($owner, $course, ['code' => 'SYN702']);
    $standIn = s9StandIn();

    $run = curWeb()->actingAs($owner)->postJson("/curriculum/subjects/{$subject->id}/assist", ['feature' => 'check'])->json('run_id');
    curWeb()->actingAs($owner)->getJson("/curriculum/assist/runs/{$run}")->assertJsonPath('result.findings.0.where', 'Week 3');
    expect($standIn->asked[0]->instructions)->toContain("Bloom's verb suited to MNQF level 9")->and($standIn->asked[0]->input)->toContain('lesson objective: Explain part 1.');

    $run = curWeb()->actingAs($owner)->postJson("/curriculum/courses/{$course->id}/assist")->assertOk()->json('run_id');
    curWeb()->actingAs($owner)->getJson("/curriculum/assist/runs/{$run}")->assertJsonPath('result.findings.0.subjects', 'SYN701, SYN702');
    expect($standIn->asked[1]->feature)->toBe('consistency')->and($standIn->asked[1]->input)->toContain('== SYN701')->toContain('== SYN702');
});

it('translates for the reading copy, and makes D5 from the translation the person accepted', function () {
    Storage::fake('local');
    [, $owner] = curWorkspace();
    $subject = curCleanSubject($owner, curCourse($owner));
    $standIn = s9StandIn();

    $run = curWeb()->actingAs($owner)->postJson("/curriculum/subjects/{$subject->id}/assist", ['feature' => 'translate'])->json('run_id');
    $sections = curWeb()->actingAs($owner)->getJson("/curriculum/assist/runs/{$run}")->json('result.sections');
    expect($standIn->asked[0]->instructions)->toContain('Translate into English');

    $sections[0]['translation'] = "1. Describe the kinds of research (checked).\n2. Analyse evidence.";
    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/reading-copy", ['format' => 'docx', 'sections' => $sections])->assertSessionHasNoErrors();
    $document = CurriculumDocument::query()->sole();
    expect($document->type)->toBe('D5');
    $zip = new ZipArchive;
    $path = tempnam(sys_get_temp_dir(), 's9');
    file_put_contents($path, Storage::disk('local')->get($document->path));
    $zip->open($path);
    $xml = (string) $zip->getFromName('word/document.xml');
    $zip->close();
    expect($xml)->toContain('English Reading Copy')->toContain('Expected Learning Outcomes')->toContain('Translation')->toContain('Describe the kinds of research (checked).');
    curWeb()->actingAs($owner)->get("/curriculum/documents/{$document->id}")->assertOk()->assertHeader('Content-Disposition', 'attachment; filename=syn701-d5-reading-copy.docx');
});

it('offers nothing with the assistant off, and keeps a reviewer and another workspace out', function () {
    [$workspace, $owner] = curWorkspace();
    $subject = curCleanSubject($owner, curCourse($owner));
    curWeb()->actingAs($owner)->postJson("/curriculum/subjects/{$subject->id}/assist", ['feature' => 'improve', 'field' => 'synopsis'])->assertStatus(422);
    curWeb()->actingAs($owner)->get("/curriculum/subjects/{$subject->id}")->assertInertia(fn (Assert $page) => $page->where('assistant', []));

    s9StandIn();
    curWeb()->actingAs($owner)->get("/curriculum/subjects/{$subject->id}")->assertInertia(fn (Assert $page) => $page->where('assistant', ['draft', 'improve', 'check', 'translate', 'consistency']));
    $reviewer = User::factory()->create();
    CurriculumMember::query()->create(['workspace_id' => $workspace->id, 'user_id' => $reviewer->id, 'role' => 'reviewer']);
    curWeb()->actingAs($reviewer)->postJson("/curriculum/subjects/{$subject->id}/assist", ['feature' => 'check'])->assertForbidden();
    $run = curWeb()->actingAs($owner)->postJson("/curriculum/subjects/{$subject->id}/assist", ['feature' => 'improve', 'field' => 'synopsis'])->json('run_id');
    curWeb()->actingAs($reviewer)->post("/curriculum/assist/runs/{$run}/accept", ['text' => 'x'])->assertForbidden();
    [, $stranger] = curWorkspace();
    curWeb()->actingAs($stranger)->getJson("/curriculum/assist/runs/{$run}")->assertNotFound();
    curWeb()->actingAs($stranger)->postJson("/curriculum/subjects/{$subject->id}/assist", ['feature' => 'check'])->assertNotFound();
});

it('speaks three languages in the writing help', function () {
    foreach (['en', 'dv', 'ar'] as $locale) {
        foreach (['tab_assistant', 'assist_intro', 'assist_accept', 'assist_dismiss', 'assist_consistency', 'assist_draft_outcomes_exist', 'document_d5'] as $key) {
            expect(trans("curriculum.{$key}", [], $locale))->not->toBe("curriculum.{$key}");
        }
    }
});

it('uses the walk stand-in only on a local or testing site, and only with the master switch on', function () {
    config(['curriculum.assistant.stand_in' => true]);
    expect(app(WritingAssistant::class))->toBeInstanceOf(App\Domains\Curriculum\Services\NullAssistant::class);
    config(['curriculum.assistant.enabled' => true]);
    expect(app(WritingAssistant::class))->toBeInstanceOf(App\Domains\Curriculum\Services\StandInAssistant::class);

    $env = app()['env'];
    app()['env'] = 'production';
    try {
        expect(app(WritingAssistant::class))->toBeInstanceOf(App\Domains\Curriculum\Services\NullAssistant::class);
    } finally {
        app()['env'] = $env;
    }
});
