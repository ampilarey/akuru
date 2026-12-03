<?php

use App\Domains\Curriculum\Models\CurriculumCourse;
use App\Domains\Curriculum\Models\CurriculumDocument;
use App\Domains\Curriculum\Models\CurriculumMember;
use App\Domains\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Akuru Curriculum S5 (CURRICULUM_BUILD_SPEC §6, §7, §12): D2, the subject
 * approval form, answered from the record where it can be; D3, the course
 * document, with its structure, framework and descriptor tables generated
 * from the subjects; and a zip of the whole course. Each passes a structure
 * test against its section of the spec.
 */
uses(RefreshDatabase::class);

/** Each paragraph's text, in order, from a .docx's bytes; and the document part. */
function s5Docx(string $bytes): array
{
    $path = tempnam(sys_get_temp_dir(), 's5');
    file_put_contents($path, $bytes);
    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue();
    $xml = (string) $zip->getFromName('word/document.xml');
    $zip->close();
    @unlink($path);
    $dom = new DOMDocument;
    expect($dom->loadXML($xml))->toBeTrue();
    $xpath = new DOMXPath($dom);
    $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
    $texts = [];
    foreach ($xpath->query('//w:p') as $p) {
        $text = '';
        foreach ($xpath->query('.//w:t', $p) as $t) {
            $text .= $t->textContent;
        }
        $texts[] = $text;
    }

    return [$texts, $xml];
}

/** The first label of $labels not found, in order, at the start of a paragraph. */
function s5MissingInOrder(array $texts, array $labels): ?string
{
    $at = 0;
    foreach ($labels as $label) {
        for ($i = $at; $i < count($texts); $i++) {
            if (str_starts_with($texts[$i], $label)) {
                $at = $i + 1;

                continue 2;
            }
        }

        return $label;
    }

    return null;
}

/** A graduate certificate (60 credits) of four clean subjects, with its document fields filled. */
it('writes D2 against §6: every group and line in order, Yes or No where the record settles it, a remark with every No', function () {
    Storage::fake('local');
    [, $owner] = curWorkspace();
    $subject = curCleanSubject($owner, curCourse($owner));

    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/documents", ['type' => 'D2', 'format' => 'docx'])->assertSessionHasNoErrors();
    $document = CurriculumDocument::query()->sole();
    expect($document->type)->toBe('D2');
    [$texts, $xml] = s5Docx(Storage::disk('local')->get($document->path));

    expect(s5MissingInOrder($texts, [
        'Subject Approval by Faculty Curriculum Committee', 'Subject Code', 'Subject Name', 'Parent Faculty', 'Department', 'Please check each criterion',
        'Criteria', 'YES / NO', 'Remarks',
        'Title', 'Course(s)', 'Subject Title', 'Outcomes aligned with MNQF level descriptors', 'Outcomes aligned with the course learning outcomes', 'The subject benchmarked',
        'Subject Details', 'Faculty', 'Subject Code', 'Subject Name', 'Total Credits', 'Total Learning Hours', 'Mode(s) of Delivery', 'Minimum Qualification and Experience',
        'Pre-Requisites & Co-Requisites', 'Time Commitment', 'Year', 'Semester(s)',
        'Synopsis and outcomes', 'Synopsis gives a clear description', 'Outcomes appropriate to the level', "Outcomes use Bloom's action verbs", 'Number of outcomes is between 4 and 8',
        'Outcomes matched using the curriculum framework of the course form',
        'Contact Hour Summary', 'Contact hours for 15 weeks shown', 'Blended: face-to-face session hours', 'Blended: synchronous hours', 'Blended: asynchronous hours',
        'Week 1', 'A detailed list of topics', 'Objectives appropriate to the level', 'Content and objectives aligned', 'Readings aligned with the content', 'Pedagogy appropriate',
        'Credits reflect the content coverage', 'Total Learning Hours', 'Total Contact Hours', 'Week 15',
        'Assessment 1: Proposal', 'Assessment Task', 'Outcomes covered', 'Length', 'Weight', 'Due Date', 'Aided or Unaided', 'Description', 'Level appropriate', 'Assessment 2: Viva',
        'All assessments', 'Different methods used', 'Pass criteria stated', 'Late Application reference stated', 'Academic Honesty reference stated',
        'Texts', 'Core and supplementary texts listed', 'Up to date (within 5 years) or latest edition',
        'Subject Developer / Subject Expert', 'I declare', 'Name', 'Subject Familiarity / Expertise', 'HIGH / MEDIUM / LOW', 'Signature', 'Qualification', 'Date',
        'Endorsement by the Faculty Curriculum Committee', 'Name (Chair)', 'Signature', 'Endorsed Date',
    ]))->toBeNull();

    // Answered lines: the outcome count is Yes; the year was never set, so it is No with its remark; judgement lines stay blank.
    $after = fn (string $label) => $texts[array_search($label, $texts, true) + 1] ?? null;
    expect($after('Number of outcomes is between 4 and 8'))->toBe('Yes')
        ->and($after('Year'))->toBe('No')
        ->and($texts[array_search('Year', $texts, true) + 2])->toBe('No year.')
        ->and($after('The subject benchmarked'))->toBe('')
        ->and($after("Outcomes use Bloom's action verbs"))->toBe('')
        ->and($xml)->toContain('<w:tblHeader/>');
});

it('writes D3 against §7: Parts A–F in order, the three generated tables, the vetting table, landscape for the wide ones', function () {
    Storage::fake('local');
    [, $owner] = curWorkspace();
    $course = curCleanCourse($owner);

    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/documents", ['format' => 'docx'])->assertSessionHasNoErrors();
    $document = CurriculumDocument::query()->sole();
    expect($document->type)->toBe('D3')->and($document->subject_id)->toBeNull();
    [$texts, $xml] = s5Docx(Storage::disk('local')->get($document->path));

    expect(s5MissingInOrder($texts, [
        'Course Approval Form for New and Revised Courses',
        'A: General', 'Title', 'Proposing Faculty/Centre', 'MNQF Level', 'Study Mode', 'Delivery Mode', 'Duration (full time)', 'Duration (part time)', 'Starting year and term',
        'Course leader', 'Office phone', 'Mobile', 'Email',
        'B: Course Details', 'Replaces an existing course?', 'Will existing students transfer?', 'Academic rationale',
        'C: Demand', 'Projected student numbers', 'In addition to the intake target?', 'Market research or needs assessment', 'Similar courses elsewhere', 'Nature and level of demand',
        'D: Admissions, Procedures and Requirements', 'General Entry Criteria', 'Alternative Entry Criteria',
        'Course Structure', 'Semester 1', 'Subject Code', 'Subject Name', 'Pre-requisite', 'Credit Points', 'Total Contact Hrs', 'Nominal Hrs', 'SYN701', 'Total', 'Semester 2', 'SYN704', 'Total', 'Grand total',
        'Relationships between subjects', 'Based on an existing course?', 'Advanced standing',
        'Curriculum Framework', 'Course objective', 'SYN701', 'SYN704',
        'Level Descriptors', 'Learning outcome', 'Knowledge and understanding', 'Practice: Applied knowledge and understanding', 'Generic cognitive skills',
        'Communication, ICT and numeracy skills', 'Autonomy, accountability and working with others', 'SYN701 — Synthetic subject 1',
        'E: Course Development and Monitoring', 'Benchmarked?', 'Outlines vetted by two experts?', 'Student support', 'Monitoring and evaluation', 'Particular issues to evaluate',
        'Teaching staff', 'Proportion taught by part-time staff', 'External involvement', 'Other accreditation', 'Consultation with other departments', 'Confirmations', 'Comments or actions',
        'Outlines vetted by two experts', 'Subject', 'Expert 1', 'Expert 2',
        'F: Summary (Head of Department)', 'Course Development', 'Essential Requirements', 'Entry Requirement', 'Workload', 'Subjects', 'Teaching Resources',
        'Signatories', 'Head of Department', 'Date', 'Head of Faculty or Centre', 'Date',
    ]))->toBeNull();

    $joined = implode("\n", $texts);
    expect($joined)->toContain('ތަޙުޤީޤީ ދިރާސާއަށް ބޭނުންވާ ހުނަރު ދިނުން.')->toContain('Year 1: 20 · Year 2: 25 · Year 3: 30')->toContain('Sample University — MA Research')
        ->and($texts)->toContain('60')                        // the grand total of credit points
        ->and(substr_count($joined, '✓'))->toBe(2 * 4 + 4 * 4) // two objectives × four subjects, four outcomes × four subjects
        ->and($xml)->toContain('w:orient="landscape"');

    // Part F: answered from the checks where they decide; the rest left blank.
    $after = fn (string $label) => $texts[array_search($label, $texts, true) + 1] ?? null;
    expect($after('Total credits meet the MNQF minimum'))->toBe('Yes')
        ->and($after('Every outline is vetted by two experts'))->toBe('Yes')
        ->and($after('Library resources are adequate'))->toBe('');
});

it('stops D3 and the zip while the course or any subject shows an error', function () {
    Storage::fake('local');
    [, $owner] = curWorkspace();
    $course = curCourse($owner);
    curCleanSubject($owner, $course);
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/subjects", ['name' => 'Unfinished', 'credits' => 15, 'semester' => 1, 'kind' => 'core'])->assertSessionHasNoErrors();

    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/documents", ['format' => 'docx'])->assertSessionHasErrors('document');
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/documents", ['format' => 'zip'])->assertSessionHasErrors('document');
    expect(CurriculumDocument::query()->count())->toBe(0);
});

it('puts the MQA documents in the zip while the MQA layout is on: D6 at the root, each D4 beside its D1', function () {
    Storage::fake('local');
    [$workspace, $owner] = curWorkspace();
    $course = curCleanCourse($owner);
    $names = function () use ($owner, $course): array {
        curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/documents", ['format' => 'zip'])->assertSessionHasNoErrors();
        $path = tempnam(sys_get_temp_dir(), 'c2z');
        file_put_contents($path, Storage::disk('local')->get(CurriculumDocument::query()->latest('id')->first()->path));
        $zip = new ZipArchive;
        $zip->open($path);
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $d6 = (string) $zip->getFromName('D6-programme-accreditation.docx');
        $zip->close();
        @unlink($path);
        sort($names);

        return [$names, $d6];
    };

    [$off] = $names();
    expect($off)->not->toContain('D6-programme-accreditation.docx')->and($off)->not->toContain('syn701/D4-module-outline.docx');

    $workspace->update(['settings' => array_replace_recursive((array) $workspace->settings, ['layouts' => ['mqa' => true]])]);
    [$on, $d6] = $names();
    expect($on)->toBe([
        'D3-course-document.docx', 'D6-programme-accreditation.docx',
        'syn701/D1-subject-outline.docx', 'syn701/D2-approval-form.docx', 'syn701/D4-module-outline.docx',
        'syn702/D1-subject-outline.docx', 'syn702/D2-approval-form.docx', 'syn702/D4-module-outline.docx',
        'syn703/D1-subject-outline.docx', 'syn703/D2-approval-form.docx', 'syn703/D4-module-outline.docx',
        'syn704/D1-subject-outline.docx', 'syn704/D2-approval-form.docx', 'syn704/D4-module-outline.docx',
    ])->and(substr($d6, 0, 2))->toBe('PK');
});

it('zips the whole course as Word files: D3, and each subject\'s D1 and D2', function () {
    Storage::fake('local');
    [, $owner] = curWorkspace();
    $course = curCleanCourse($owner);

    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/documents", ['format' => 'zip'])->assertSessionHasNoErrors();
    $document = CurriculumDocument::query()->sole();
    $path = tempnam(sys_get_temp_dir(), 's5z');
    file_put_contents($path, Storage::disk('local')->get($document->path));
    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue();
    $names = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $names[] = $zip->getNameIndex($i);
    }
    $zip->close();
    @unlink($path);
    sort($names);
    expect($names)->toBe([
        'D3-course-document.docx',
        'syn701/D1-subject-outline.docx', 'syn701/D2-approval-form.docx',
        'syn702/D1-subject-outline.docx', 'syn702/D2-approval-form.docx',
        'syn703/D1-subject-outline.docx', 'syn703/D2-approval-form.docx',
        'syn704/D1-subject-outline.docx', 'syn704/D2-approval-form.docx',
    ]);

    $response = curWeb()->actingAs($owner)->get("/curriculum/documents/{$document->id}")->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('zip')->and($response->headers->get('Content-Disposition'))->toContain('master-of-synthetic-studies-zip-course-documents.zip');
    curWeb()->actingAs($owner)->get("/curriculum/courses/{$course->id}")->assertInertia(fn (Assert $page) => $page->has('documents', 1)->where('documents.0.type', 'ZIP'));
});

it('saves the course document\'s own fields, shows them back, and keeps a reviewer to reading', function () {
    [$workspace, $owner] = curWorkspace();
    $course = curCourse($owner);
    $reviewer = User::factory()->create();
    CurriculumMember::query()->create(['workspace_id' => $workspace->id, 'user_id' => $reviewer->id, 'role' => 'reviewer']);

    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/document-fields", ['rationale' => 'Why.', 'demand' => ['year1' => 'many']])->assertSessionHasErrors('demand.year1');
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/document-fields", ['rationale' => 'Why.', 'demand' => ['year1' => 12, 'in_addition' => false], 'benchmarks' => "One\n\nTwo", 'confirmations' => ['b' => true]])->assertSessionHasNoErrors();
    curWeb()->actingAs($reviewer)->post("/curriculum/courses/{$course->id}/document-fields", ['rationale' => 'Overwritten.'])->assertForbidden();

    $saved = CurriculumCourse::query()->find($course->id);
    expect($saved->rationale)->toBe('Why.')->and($saved->demand)->toMatchArray(['year1' => 12, 'in_addition' => false])
        ->and($saved->benchmarks)->toBe(['One', 'Two'])->and($saved->confirmations)->toBe(['b' => true]);
    curWeb()->actingAs($reviewer)->get("/curriculum/courses/{$course->id}")->assertInertia(fn (Assert $page) => $page
        ->where('document_fields', fn ($f) => $f['rationale'] === 'Why.' && $f['demand.year1'] === 12 && $f['benchmarks'] === "One\nTwo" && $f['confirmations.b'] === true)
        ->has('options.document_parts.E'));
});

it('speaks three languages on the course document and its documents', function () {
    foreach (['en', 'dv', 'ar'] as $locale) {
        foreach (['tab_course_document', 'cdf_part_B', 'cdf_demand_year1', 'cdf_confirmations_f', 'document_d2', 'document_d3', 'document_zip', 'make_zip'] as $key) {
            expect(trans("curriculum.{$key}", [], $locale))->not->toBe("curriculum.{$key}");
        }
    }
});
