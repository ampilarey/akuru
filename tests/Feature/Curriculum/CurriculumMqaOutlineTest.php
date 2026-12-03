<?php

use App\Domains\Curriculum\Documents\MqaOutline;
use App\Domains\Curriculum\Models\CurriculumDocument;
use App\Domains\Curriculum\Models\CurriculumSubject;
use App\Domains\Curriculum\Models\CurriculumWorkspace;
use App\Support\Contracts\PdfConverterInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Akuru Curriculum D4: a module outline in MQA's layout, built from the
 * published guideline (Guideline No. 2022/G-39, chapter 2, 11.1–11.11) at
 * the owner's word, 2026-12-03. Structure test: the guideline's eleven
 * headings in order, its example table's columns, and each section filled
 * from the record.
 */
uses(RefreshDatabase::class);

function d4On(CurriculumWorkspace $workspace): void
{
    $workspace->update(['settings' => array_replace_recursive((array) $workspace->settings, ['layouts' => ['mqa' => true]])]);
}

/** The document's text in reading order, one paragraph per line. */
function d4Text(CurriculumDocument $document): string
{
    $path = tempnam(sys_get_temp_dir(), 'd4');
    file_put_contents($path, Storage::disk('local')->get($document->path));
    $zip = new ZipArchive;
    $zip->open($path);
    $xml = (string) $zip->getFromName('word/document.xml');
    $zip->close();
    preg_match_all('/<w:p[ >].*?<\/w:p>/s', $xml, $paragraphs);

    return implode("\n", array_map(fn ($p) => html_entity_decode(implode('', (preg_match_all('/<w:t[^>]*>([^<]*)<\/w:t>/', $p, $m) ? $m[1] : []))), $paragraphs[0]));
}

it('offers D4 only while the workspace has the MQA layout on', function () {
    [$workspace, $owner] = curWorkspace();
    $subject = curCleanSubject($owner, curCourse($owner));

    curWeb()->actingAs($owner)->get("/curriculum/subjects/{$subject->id}")->assertInertia(fn (Assert $p) => $p->where('show_mqa', false));
    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/documents", ['type' => 'D4', 'format' => 'docx'])->assertSessionHasErrors(['document' => __('curriculum.mqa_off')]);
    expect(CurriculumDocument::query()->count())->toBe(0);

    d4On($workspace);
    curWeb()->actingAs($owner)->get("/curriculum/subjects/{$subject->id}")->assertInertia(fn (Assert $p) => $p->where('show_mqa', true));
});

it('writes D4 against the guideline: its eleven headings in order, its table\'s columns, each section from the record', function () {
    Storage::fake('local');
    [$workspace, $owner] = curWorkspace();
    d4On($workspace);
    $course = curCourse($owner);
    $subject = curCleanSubject($owner, $course);
    CurriculumSubject::query()->whereKey($subject->id)->update(['mqa' => json_encode([
        'delivery_rationale' => 'Seminars let students question method.', 'delivery_sites' => 'Synthetic campus, Malé.',
        'teaching_rationale' => 'ދަރިވަރުން ބައިވެރިވާ ގޮތަށް ކިޔަވައިދިނުން.', 'practical_component' => 'A small field study.', 'assessment_rationale' => 'Each task tests an outcome directly.',
    ])]);

    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/documents", ['type' => 'D4', 'format' => 'docx'])->assertSessionHasNoErrors();
    $document = CurriculumDocument::query()->sole();
    expect($document->type)->toBe('D4')->and((int) $document->subject_id)->toBe($subject->id);
    $text = d4Text($document);

    $sequence = ['Module Outline', ...array_slice(MqaOutline::HEADINGS, 0, 9),
        '#', 'Week', 'Topics', 'Pedagogy', 'Credits', 'Learning Hours', 'Contact Hours', 'Total',
        'Practical or work-based involvement', MqaOutline::HEADINGS[9], 'Grading criteria', MqaOutline::HEADINGS[10]];
    $at = -1;
    foreach ($sequence as $label) {
        $found = mb_strpos($text, $label, $at + 1);
        expect($found)->not->toBeFalse("missing or out of order: {$label}");
        $at = $found;
    }
    expect(MqaOutline::HEADINGS)->toHaveCount(11)
        ->and($text)->toContain('SYN701')->toContain('A synthetic subject about method.')
        ->toContain('one credit equals 10 learning hours')->toContain('40% of learning hours are contact hours')->toContain('one third (33%)')
        ->toContain('Seminars let students question method.')->toContain('Synthetic campus, Malé.')
        ->toContain('ދަރިވަރުން ބައިވެރިވާ ގޮތަށް ކިޔަވައިދިނުން.')->toContain('A small field study.')->toContain('Each task tests an outcome directly.')
        ->toContain("Total\n15\n150\n60")->toContain("Total\n100%")
        ->and($text)->not->toMatch('/\bsubject outline\b/i');     // the guideline's word is module

    // The PDF comes from the same tree; the file name says what it is.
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
    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/documents", ['type' => 'D4', 'format' => 'pdf'])->assertSessionHasNoErrors();
    expect($printed[0])->toContain('11.9 Curricula content')->toContain('11.11 List of reference materials');
    curWeb()->actingAs($owner)->get("/curriculum/documents/{$document->id}")->assertOk()->assertHeader('Content-Disposition', 'attachment; filename=syn701-d4-module-outline.docx');
});

it('stops D4 like D1 while the subject shows an error, and speaks three languages', function () {
    [$workspace, $owner] = curWorkspace();
    d4On($workspace);
    $subject = curCleanSubject($owner, curCourse($owner));
    CurriculumSubject::query()->whereKey($subject->id)->update(['learning_hours' => 149]);

    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/documents", ['type' => 'D4', 'format' => 'docx'])->assertSessionHasErrors('document');
    expect(CurriculumDocument::query()->count())->toBe(0);
    foreach (['en', 'dv', 'ar'] as $locale) {
        foreach (['document_d4', 'document_d4_about'] as $key) {
            expect(trans("curriculum.{$key}", [], $locale))->not->toBe("curriculum.{$key}");
        }
    }
});
