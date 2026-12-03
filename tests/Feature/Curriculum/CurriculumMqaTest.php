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
 * sequence and numbering (Guideline No. 2022/G-39); section 11 carries each
 * module's outline (D4).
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
        ->has('groups', 4)->where('groups.0.0', ['key' => 'introduction', 'number' => '1.1'])->has('sections', 20)->where('sections.introduction', ''));
    curWeb()->actingAs($owner)->get("/curriculum/courses/{$course->id}")->assertInertia(fn (Assert $p) => $p->has('mqa.missing', 20)->where('mqa.numbers.medium', '7.6')->where('mqa.fields.medium', ''));

    curWeb()->actingAs($owner)->post('/curriculum/institution', ['sections' => ['introduction' => '  Synthetic.  ', 'withdrawal' => 'Fees are refunded pro rata.', 'unknown' => 'x']])->assertSessionHasNoErrors();
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/mqa", ['fields' => ['medium' => 'Dhivehi and Arabic', 'outcomes' => "Apply method.\nEvaluate evidence."]])->assertSessionHasNoErrors();
    $other = curCourse($owner);
    curWeb()->actingAs($owner)->get("/curriculum/courses/{$other->id}")->assertInertia(fn (Assert $p) => $p->has('mqa.missing', 18)->where('mqa.fields.medium', ''));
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
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/mqa", ['fields' => ['entry_language' => 'A pass in Dhivehi.', 'outcomes' => "Apply method.\nEvaluate evidence.", 'development' => 'A synthetic panel.', 'medium' => 'Dhivehi and Arabic', 'elearning' => '', 'standing_max_credits' => 'Max 60 credits.']])->assertSessionHasNoErrors();

    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/documents", ['type' => 'D6', 'format' => 'docx'])->assertSessionHasNoErrors();
    $document = CurriculumDocument::query()->sole();
    expect($document->type)->toBe('D6')->and($document->subject_id)->toBeNull();
    $text = s11Text($document);

    // The guideline's own numbers and titles (2022/G-39, chapter 2), in its sequence.
    $sequence = ['Programme Accreditation Document', 'PART A',
        '1. Institutional Capacity and Management', '1.1 Introduction of the HEI', '1.2 Organization', '1.3 Relevant facilities and resources', '1.4 Brief explanation of the internal quality assurance mechanism',
        '2. Instruction and Academic Staffing', '2.1.1 Minimum academic qualifications and teaching experience of the Programme Co-ordinator', '2.1.2 Responsibilities of the Programme Co-ordinator',
        '2.2.1 Minimum number of teaching staff required for this Programme', '2.2.2 Minimum academic qualifications and teaching experience of the teaching staff', '2.2.3 Responsibilities of the teaching staff',
        '2.3.1 Performance criteria and process to be utilized for staff appraisal', '2.3.2 Arrangements in place for students’ evaluation of the Programme',
        '3. General Student Assessment Policies and Procedures', '3.1 Assessment and evaluation processes', '3.2 Proctoring mechanism', '3.3 Procedure on reporting students’ academic progress', '3.4 Graduation requirements', '3.5 Policy on academic misconduct',
        '4. Student Withdrawal', '4.1 Policy on the dismissal of a student and tuition fee reimbursement', '4.2 Policy on voluntary withdrawal and tuition fee reimbursement', '4.3 Policy on compensation for students and alternative arrangements',
        'PART B', '5. Admission Requirements', '5.1 General Entry Criteria', '5.2 Alternative Entry Criteria', '5.3 Language requirement',
        '6. Advanced Standing', '6.1 Policy on providing advanced standing', '6.2 Methods of verifying the validity of prior learning to grant advanced standing', '6.3 Maximum credits to be granted as advanced standing',
        '7. Programme Description', '7.1 Goals of the Programme', '7.2 Outcomes of the programme', '7.3 Method/ process utilized in programme development', '7.4 Mode of Study', '7.5 Delivery modality', '7.6 Medium of instruction',
        '8. E-learning readiness', '9. Learning outcomes and level descriptors',
        '10. Programme Summary', 'Module Code (if applicable)', 'Module Title', 'Credits', 'Total Learning Hours', 'Contact Hours', 'Semester 1', 'Semester 2', 'Total',
        '11. Module outlines', 'Module 1: SYN701 Synthetic subject 1', '11.1 Module/ unit name', '11.9 Curricula content', '11.11 List of reference materials',
        'Module 4: SYN704 Synthetic subject 4', '11.1 Module/ unit name', '11.11 List of reference materials'];
    $text = str_replace(["'", '&apos;'], '’', $text);
    $at = -1;
    foreach ($sequence as $label) {
        $found = mb_strpos($text, $label, $at + 1);
        expect($found)->not->toBeFalse("missing or out of order: {$label}");
        $at = $found;
    }
    expect($text)->toContain('ތަޢުލީމީ މުއައްސަސާއެއް.')->toContain('A pass in Dhivehi.')->toContain('Dhivehi and Arabic')->toContain('Not applicable')
        ->toContain('Max 60 credits.')->toContain('Semester duration')->toContain('15 weeks')->not->toContain('attached separately');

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
        ->and(mb_substr($text, mb_strpos($text, '10. Programme Summary'), 2000))->toContain("Total\n60\n600")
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
    expect($printed[0])->toContain('11. Module outlines')->toContain('PART A');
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
        foreach (['tab_mqa', 'document_d6', 'mqa_intro', 'mqa_institution_title', 'mqa_a_group_4', 'mqa_a_compensation', 'mqa_b_outcomes_overlap_hint', 'mqa_b_elearning_hint', 'mqa_off'] as $key) {
            expect(trans("curriculum.{$key}", [], $locale))->not->toBe("curriculum.{$key}");
        }
        foreach (MqaFields::institutionKeys() as $key) {
            expect(trans("curriculum.mqa_a_{$key}", [], $locale))->not->toBe("curriculum.mqa_a_{$key}");
        }
    }
});
