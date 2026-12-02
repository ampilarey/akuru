<?php

use App\Domains\Curriculum\Models\CurriculumDocument;
use App\Domains\Curriculum\Models\CurriculumMember;
use App\Domains\Curriculum\Models\CurriculumWorkspace;
use App\Domains\Curriculum\Support\MqaFields;
use App\Domains\Identity\Models\User;
use App\Support\Contracts\PdfConverterInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Akuru Curriculum S11 (CURRICULUM_BUILD_SPEC §12, CURRICULUM_PLAN §3a):
 * MQA's two-part Programme Accreditation document. Part A, the institution,
 * typed once per workspace; Part B, the programme; in the published
 * sequence. D4, the module outlines in MQA's layout, waits for the owner's
 * sample, so B7 lists the modules only.
 */
uses(RefreshDatabase::class);

function s11On(CurriculumWorkspace $workspace): void
{
    $workspace->update(['settings' => array_replace_recursive((array) $workspace->settings, ['layouts' => ['mqa' => true]])]);
}

function s11Institution(): array
{
    $sections = [];
    foreach (MqaFields::institutionKeys() as $i => $key) {
        $sections[$key] = $i === 0 ? "ތަޢުލީމީ މުއައްސަސާއެއް.\nA synthetic institution founded for testing." : "Synthetic policy for {$key}.";
    }

    return $sections;
}

/** The document's text in reading order: its paragraphs, one per line. */
function s11Text(CurriculumDocument $document): string
{
    $path = tempnam(sys_get_temp_dir(), 's11');
    file_put_contents($path, Storage::disk('local')->get($document->path));
    $zip = new ZipArchive;
    $zip->open($path);
    $xml = (string) $zip->getFromName('word/document.xml');
    $zip->close();
    preg_match_all('/<w:p[ >].*?<\/w:p>/s', $xml, $paragraphs);

    return implode("\n", array_map(fn ($p) => html_entity_decode(implode('', (preg_match_all('/<w:t[^>]*>([^<]*)<\/w:t>/', $p, $m) ? $m[1] : []))), $paragraphs[0]));
}

it('stays out of sight until the MQA layout is on', function () {
    [$workspace, $owner] = curWorkspace();
    $course = curCleanCourse($owner);

    curWeb()->actingAs($owner)->get("/curriculum/courses/{$course->id}")->assertInertia(fn (Assert $p) => $p->where('mqa', null));
    curWeb()->actingAs($owner)->get('/curriculum/institution')->assertNotFound();
    curWeb()->actingAs($owner)->post('/curriculum/institution', ['sections' => s11Institution()])->assertNotFound();
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/documents", ['type' => 'D6', 'format' => 'docx'])->assertSessionHasErrors(['document' => __('curriculum.mqa_off')]);
    expect(CurriculumDocument::query()->count())->toBe(0);
});

it('keeps Part A once per workspace, shared by every programme, and Part B per course', function () {
    [$workspace, $owner] = curWorkspace();
    s11On($workspace);
    $course = curCleanCourse($owner);

    curWeb()->actingAs($owner)->get('/curriculum/institution')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Curriculum/Institution')
        ->has('groups', 4)->has('sections', 18)->where('sections.introduction', ''));
    curWeb()->actingAs($owner)->get("/curriculum/courses/{$course->id}")->assertInertia(fn (Assert $p) => $p->has('mqa.missing', 18)->where('mqa.fields.medium', ''));

    curWeb()->actingAs($owner)->post('/curriculum/institution', ['sections' => ['introduction' => '  Synthetic.  ', 'refund' => 'Fees are refunded pro rata.', 'unknown' => 'x']])->assertSessionHasNoErrors();
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/mqa", ['fields' => ['medium' => 'Dhivehi and Arabic', 'outcomes' => "Apply method.\nEvaluate evidence."]])->assertSessionHasNoErrors();
    $other = curCourse($owner);
    curWeb()->actingAs($owner)->get("/curriculum/courses/{$other->id}")->assertInertia(fn (Assert $p) => $p->has('mqa.missing', 16)->where('mqa.fields.medium', ''));
    curWeb()->actingAs($owner)->get("/curriculum/courses/{$course->id}")->assertInertia(fn (Assert $p) => $p->where('mqa.fields.medium', 'Dhivehi and Arabic'));
    curWeb()->actingAs($owner)->get('/curriculum/institution')->assertInertia(fn (Assert $p) => $p->where('sections.introduction', 'Synthetic.')->missing('sections.unknown'));

    // A reviewer reads but cannot write; another workspace cannot reach the course.
    $reviewer = User::factory()->create();
    CurriculumMember::query()->create(['workspace_id' => $workspace->id, 'user_id' => $reviewer->id, 'role' => 'reviewer']);
    curWeb()->actingAs($reviewer)->get('/curriculum/institution')->assertOk()->assertInertia(fn (Assert $p) => $p->where('can_edit', false));
    curWeb()->actingAs($reviewer)->post('/curriculum/institution', ['sections' => ['introduction' => 'x']])->assertForbidden();
    [$elsewhere, $stranger] = curWorkspace();
    s11On($elsewhere);
    curWeb()->actingAs($stranger)->post("/curriculum/courses/{$course->id}/mqa", ['fields' => ['medium' => 'x']])->assertNotFound();
    curWeb()->actingAs($stranger)->get('/curriculum/institution')->assertInertia(fn (Assert $p) => $p->where('sections.introduction', ''));
});

it('writes D6 in MQA\'s published sequence: Part A, then Part B from admission to the module list', function () {
    Storage::fake('local');
    [$workspace, $owner] = curWorkspace();
    s11On($workspace);
    $course = curCleanCourse($owner);
    curWeb()->actingAs($owner)->post('/curriculum/institution', ['sections' => s11Institution()])->assertSessionHasNoErrors();
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/mqa", ['fields' => ['entry_language' => 'A pass in Dhivehi.', 'outcomes' => "Apply method.\nEvaluate evidence.", 'development' => 'A synthetic panel.', 'medium' => 'Dhivehi and Arabic', 'elearning' => '']])->assertSessionHasNoErrors();

    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/documents", ['type' => 'D6', 'format' => 'docx'])->assertSessionHasNoErrors();
    $document = CurriculumDocument::query()->sole();
    expect($document->type)->toBe('D6')->and($document->subject_id)->toBeNull();
    $text = s11Text($document);

    $sequence = ['Programme Accreditation Document', 'Part A — The Institution',
        'A1. Capacity and management of the institution', 'Introduction to the institution', 'Internal quality assurance',
        'A2. Programme coordinator and teaching staff', 'Minimum number of teaching staff', 'Student evaluation of teaching',
        'A3. General assessment policies', 'Proctoring of examinations', 'Academic misconduct',
        'A4. Student withdrawal and refund policies', 'Refund of fees',
        'Part B — The Programme', 'B1. Admission', 'Language requirements', 'B2. Advanced Standing', 'B3. Programme Description',
        'Programme goals', 'Programme learning outcomes', 'How the programme was developed', 'Mode of study', 'Delivery modality', 'Medium of instruction',
        'B4. E-learning Readiness', 'B5. Mapping of Module Learning Outcomes to the MNQF Level Descriptors', 'B6. Programme Summary', 'B7. Module Outlines'];
    $at = -1;
    foreach ($sequence as $label) {
        $found = mb_strpos($text, $label, $at + 1);
        expect($found)->not->toBeFalse("missing or out of order: {$label}");
        $at = $found;
    }
    expect($text)->toContain('ތަޢުލީމީ މުއައްސަސާއެއް.')->toContain('A pass in Dhivehi.')->toContain('Dhivehi and Arabic')->toContain('Not applicable')
        ->toContain('SYN701 Synthetic subject 1')->toContain('SYN704 Synthetic subject 4')->toContain('attached separately');

    // The grid ticks each outcome's domains; the summary totals the four subjects (15 credits each).
    $path = tempnam(sys_get_temp_dir(), 's11x');
    file_put_contents($path, Storage::disk('local')->get($document->path));
    $zip = new ZipArchive;
    $zip->open($path);
    $xml = (string) $zip->getFromName('word/document.xml');
    $zip->close();
    $ticks = substr_count($xml, '✓');
    $expected = App\Domains\Curriculum\Models\CurriculumOutcome::query()->whereIn('subject_id', $course->subjects()->pluck('id'))->get()->sum(fn ($o) => count((array) $o->domains));
    expect($ticks)->toBe($expected)->toBeGreaterThan(0)
        ->and(mb_substr($text, mb_strpos($text, 'B6. Programme Summary')))->toContain("Total\n60\n600")
        ->and($xml)->toContain('w:orient="landscape"');

    // PDF too (from the same tree, through the HTML writer), and the file name says what it is.
    $printed = new ArrayObject;
    app()->instance(PdfConverterInterface::class, new class($printed) implements PdfConverterInterface
    {
        public function __construct(private ArrayObject $printed) {}

        public function enabled(): bool
        {
            return true;
        }

        public function fromHtml(string $html): string
        {
            $this->printed[] = $html;

            return '%PDF-1.4 synthetic';
        }
    });
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/documents", ['type' => 'D6', 'format' => 'pdf'])->assertSessionHasNoErrors();
    curWeb()->actingAs($owner)->get("/curriculum/documents/{$document->id}")->assertOk()->assertHeader('Content-Disposition', 'attachment; filename='.Illuminate\Support\Str::limit(Illuminate\Support\Str::slug($course->title), 40, '').'-d6-mqa-programme.docx');
    expect($printed[0])->toContain('B7. Module Outlines')->toContain('Part A — The Institution');
});

it('stops D6 like D3 while the course shows an error', function () {
    [$workspace, $owner] = curWorkspace();
    s11On($workspace);
    $course = curCourse($owner);
    curCleanSubject($owner, $course);

    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/documents", ['type' => 'D6', 'format' => 'docx'])->assertSessionHasErrors('document');
    expect(CurriculumDocument::query()->count())->toBe(0);
});

it('speaks three languages about the MQA document', function () {
    foreach (['en', 'dv', 'ar'] as $locale) {
        foreach (['tab_mqa', 'document_d6', 'mqa_intro', 'mqa_institution_title', 'mqa_a_group_4', 'mqa_a_refund', 'mqa_b_elearning_hint', 'mqa_off'] as $key) {
            expect(trans("curriculum.{$key}", [], $locale))->not->toBe("curriculum.{$key}");
        }
        foreach (MqaFields::institutionKeys() as $key) {
            expect(trans("curriculum.mqa_a_{$key}", [], $locale))->not->toBe("curriculum.mqa_a_{$key}");
        }
    }
});
