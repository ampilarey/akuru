<?php

use App\Domains\Curriculum\Actions\Workspace\DocumentsAction;
use App\Domains\Curriculum\Documents\HtmlWriter;
use App\Domains\Curriculum\Enums\DocumentType;
use App\Domains\Curriculum\Models\CurriculumDocument;
use App\Domains\Curriculum\Models\CurriculumMember;
use App\Domains\Curriculum\Models\CurriculumSubject;
use App\Domains\Identity\Models\User;
use App\Support\Contracts\PdfConverterInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Akuru Curriculum S4 (CURRICULUM_BUILD_SPEC §5, §11, §12): D1, the subject
 * outline in the CoC layout, written from the record as Word and as PDF
 * from one tree. The structure test: every label of §5 present, in order,
 * with the right spans; Thaana and Arabic read right to left. A subject
 * with an error on its checks is not made into a document. Files are read
 * back only through the workspace's scope.
 */
uses(RefreshDatabase::class);

/** The labels of §5, in the order the outline prints them. */
function d1Labels(): array
{
    return [
        'Subject Outline', 'Course: ', 'Subject: ', '1.   Subject Details', 'FACULTY', 'SUBJECT CODE', 'SUBJECT NAME', 'CREDIT AND LEARNING HOURS', 'CREDITS',
        'TOTAL LEARNING HOURS', 'MODE(S) OF DELIVERY', 'MINIMUM QUALIFICATION AND EXPERIENCE REQUIRED BY INSTRUCTORS/LECTURERS', 'PRE-REQUISITES & CO-REQUISITES',
        'Time Commitment', 'YEAR', 'SEMESTER', '2. Synopsis', '3. Expected Learning Outcomes', 'At the end of this subject, students will be able to:',
        '4. Curricular Content', 'Contact Hour Summary', 'Weeks', 'Face-to-Face [Regular]', 'Face-to-Face [Sessions]', 'Synchronous', 'Asynchronous',
        'Week', 'Topics', 'Pedagogy', 'Credits', 'Total Learning Hours', 'Total Contact Hours', 'Contact Hours (Blended)', 'F2F',
        'Lesson objectives, concepts and readings', 'Week 1', 'Topic: ', 'Subtopics:', 'Lesson Objectives:', 'By the end of this topic students will be able to:',
        'Learning Outcomes Covered: ', 'Readings:', 'Week 15', '5. Assessment of Learning', '#', 'Assessment Task', 'Learning Outcomes', 'Length', 'Weight', 'Due Date',
        'Aided/ Unaided', 'To obtain a pass in this subject, students must:', 'Assessment Details', 'Due Date: ',
        '6. Late Application of Assignment', 'As per Assessment Policy', '7. Academic Honesty and Plagiarism', 'As per Plagiarism Policy',
        '8. Core and Supplementary Texts', '8.1 Core Texts', '8.2 Supplementary Texts', 'Updated: ',
    ];
}

/** Each paragraph's text, in document order. */
function d1Paragraphs(string $documentXml): array
{
    $dom = new DOMDocument;
    expect($dom->loadXML($documentXml))->toBeTrue();
    $xpath = new DOMXPath($dom);
    $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
    $out = [];
    foreach ($xpath->query('//w:p') as $p) {
        $text = '';
        foreach ($xpath->query('.//w:t', $p) as $t) {
            $text .= $t->textContent;
        }
        $out[] = $text;
    }

    return $out;
}

/** Walks the labels through the texts in order; returns the first label not found after the one before. */
function d1MissingInOrder(array $texts): ?string
{
    $at = 0;
    foreach (d1Labels() as $label) {
        $found = false;
        for ($i = $at; $i < count($texts); $i++) {
            if (str_starts_with($texts[$i], $label)) {
                $at = $i + 1;
                $found = true;
                break;
            }
        }
        if (! $found) {
            return $label;
        }
    }

    return null;
}

/** @return array<string, string> the parts of a .docx */
function d1Parts(string $bytes): array
{
    $path = tempnam(sys_get_temp_dir(), 'd1');
    file_put_contents($path, $bytes);
    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue();
    $parts = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $parts[$zip->getNameIndex($i)] = (string) $zip->getFromIndex($i);
    }
    $zip->close();
    @unlink($path);

    return $parts;
}

it('writes D1 as Word: every label of §5 in order, the right spans, Thaana and Arabic right to left', function () {
    Storage::fake('local');
    [$workspace, $owner] = curWorkspace();
    $course = curCourse($owner);
    $subject = curCleanSubject($owner, $course);

    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/documents", ['format' => 'docx'])->assertSessionHasNoErrors();
    $document = CurriculumDocument::query()->sole();
    expect($document->type)->toBe('D1')->and($document->format)->toBe('docx')->and($document->checks_snapshot['error'])->toBe(0);

    $parts = d1Parts(Storage::disk('local')->get($document->path));
    expect(array_keys($parts))->toContain('[Content_Types].xml', 'word/document.xml', 'word/styles.xml', 'word/footer1.xml');
    foreach ($parts as $name => $xml) {
        expect((new DOMDocument)->loadXML($xml))->toBeTrue("{$name} is well-formed");
    }
    $xml = $parts['word/document.xml'];
    $texts = d1Paragraphs($xml);
    expect(d1MissingInOrder($texts))->toBeNull();

    // One task's line names its due date, weighting and type.
    expect(collect($texts)->first(fn ($t) => str_starts_with($t, 'Due Date: ')))->toContain('Weighting: 40%')->toContain('Type: Written');

    // The record's own values.
    expect($texts)->toContain('SYN701', '15', '150', '60 Hours', 'Nil', 'Updated: '.now()->format('j-n-Y'))
        ->and(implode("\n", $texts))->toContain('Master of Synthetic Studies')->toContain('ތަޙުޤީޤުގެ ބާވަތްތައް ބަޔާންކުރުން.')->toContain('أن يحلل الطالب الأدلة.');

    // Spans: the details title across five columns, the merged hours label two across and two down,
    // the blended heading across three; heading rows repeat on every page.
    expect($xml)->toContain('<w:gridSpan w:val="5"/>')
        ->and($xml)->toMatch('#<w:gridSpan w:val="2"/><w:vMerge w:val="restart"/>.{0,400}CREDIT AND LEARNING HOURS#s')
        ->and($xml)->toMatch('#<w:gridSpan w:val="3"/>.{0,400}Contact Hours \(Blended\)#s')
        ->and(substr_count($xml, '<w:tblHeader/>'))->toBeGreaterThanOrEqual(8);

    // Right to left: a Thaana outcome's paragraph carries bidi, its run rtl with Faruma; an Arabic one Traditional Arabic.
    expect($xml)->toMatch('#<w:bidi/>(?:(?!</w:p>).)*w:cs="Faruma"/>(?:(?!</w:p>).)*<w:rtl/><w:lang w:val="en-GB" w:bidi="dv-MV"/></w:rPr><w:t xml:space="preserve">(?:\d+\. )?ތަޙުޤީޤުގެ ބާވަތްތައް#su')
        ->and($xml)->toMatch('#w:cs="Traditional Arabic"/>.{0,200}<w:rtl/><w:lang w:val="en-GB" w:bidi="ar-SA"/></w:rPr><w:t xml:space="preserve">(?:\d+\. )?أن يحلل#su');
});

it('writes the PDF from the same tree: the same labels in the same order, heading rows repeated', function () {
    Storage::fake('local');
    [$workspace, $owner] = curWorkspace();
    $course = curCourse($owner);
    $subject = curCleanSubject($owner, $course);
    $printed = [];
    app()->instance(PdfConverterInterface::class, new class($printed) implements PdfConverterInterface
    {
        public function __construct(public array &$printed) {}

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

    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/documents", ['format' => 'pdf'])->assertSessionHasNoErrors();
    $document = CurriculumDocument::query()->sole();
    expect($document->format)->toBe('pdf')->and(Storage::disk('local')->get($document->path))->toStartWith('%PDF')->and($printed)->toHaveCount(1);

    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8"?>'.$printed[0]);
    $texts = [];
    foreach ((new DOMXPath($dom))->query('//h1|//h2|//h3|//h4|//p') as $node) {
        $texts[] = $node->textContent;
    }
    expect(d1MissingInOrder($texts))->toBeNull()
        ->and($printed[0])->toContain('<thead>')->toContain('dir="rtl"')->toContain('class="dv" lang="dv"')->toContain('class="ar" lang="ar"');

    // The Word file and the PDF are written from one tree: their texts are the same, paragraph for paragraph.
    $tree = app(DocumentsAction::class)->subjectTree(curScope($workspace, $owner), $subject->id, DocumentType::SubjectOutline);
    $word = array_values(array_filter(d1Paragraphs(d1Parts(app(\App\Domains\Curriculum\Contracts\WordWriter::class)->write($tree))['word/document.xml']), fn ($t) => $t !== ''));
    $html = new DOMDocument;
    @$html->loadHTML('<?xml encoding="utf-8"?>'.(new HtmlWriter)->write($tree));
    $page = [];
    foreach ((new DOMXPath($html))->query('//h1|//h2|//h3|//h4|//p') as $node) {
        if (! str_contains((string) $node->getAttribute('class'), 'footer') && $node->textContent !== '') {
            $page[] = $node->textContent;
        }
    }
    expect($page)->toBe($word);
});

it('makes nothing while the checks show an error, and says so', function () {
    Storage::fake('local');
    [, $owner] = curWorkspace();
    $course = curCourse($owner);
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/subjects", ['name' => 'Unfinished', 'credits' => 15, 'semester' => 1, 'kind' => 'core'])->assertSessionHasNoErrors();
    $subject = CurriculumSubject::query()->latest('id')->firstOrFail();

    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/documents", ['format' => 'docx'])->assertSessionHasErrors('document');
    expect(CurriculumDocument::query()->count())->toBe(0);
    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/documents", ['format' => 'odt'])->assertSessionHasErrors('format');
});

it('lets a reviewer download but not make, and keeps every other workspace out', function () {
    Storage::fake('local');
    [$workspace, $owner] = curWorkspace();
    $reviewer = User::factory()->create();
    CurriculumMember::query()->create(['workspace_id' => $workspace->id, 'user_id' => $reviewer->id, 'role' => 'reviewer']);
    $course = curCourse($owner);
    $subject = curCleanSubject($owner, $course);
    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/documents", ['format' => 'docx'])->assertSessionHasNoErrors();
    $document = CurriculumDocument::query()->sole();

    curWeb()->actingAs($reviewer)->post("/curriculum/subjects/{$subject->id}/documents", ['format' => 'docx'])->assertForbidden();
    $response = curWeb()->actingAs($reviewer)->get("/curriculum/documents/{$document->id}")->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('wordprocessingml')
        ->and($response->headers->get('Content-Disposition'))->toContain('syn701-d1-subject-outline.docx');

    [, $stranger] = curWorkspace();
    curWeb()->actingAs($stranger)->get("/curriculum/documents/{$document->id}")->assertNotFound();
    curWeb()->actingAs(User::factory()->create())->get("/curriculum/documents/{$document->id}")->assertForbidden();

    curWeb()->actingAs($owner)->get("/curriculum/subjects/{$subject->id}")->assertInertia(fn (Assert $page) => $page
        ->has('documents', 1)->where('documents.0.format', 'docx')->where('documents.0.type', 'D1'));
});

it('refuses a PDF in plain words where this server cannot print one', function () {
    Storage::fake('local');
    [, $owner] = curWorkspace();
    $subject = curCleanSubject($owner, curCourse($owner));
    app()->instance(PdfConverterInterface::class, new class implements PdfConverterInterface
    {
        public function enabled(): bool
        {
            return false;
        }

        public function fromHtml(string $html): string
        {
            throw new RuntimeException('never');
        }
    });

    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/documents", ['format' => 'pdf'])->assertSessionHasErrors(['document' => __('curriculum.document_no_pdf')]);
});

it('speaks three languages on the Documents tab', function () {
    foreach (['en', 'dv', 'ar'] as $locale) {
        foreach (['tab_documents', 'make_docx', 'make_pdf', 'document_blocked', 'document_no_pdf', 'documents_read_only'] as $key) {
            expect(trans("curriculum.{$key}", [], $locale))->not->toBe("curriculum.{$key}");
        }
    }
});
