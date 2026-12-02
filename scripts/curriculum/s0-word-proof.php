<?php

/*
 * Akuru Curriculum S0 (CURRICULUM_BUILD_SPEC §12, ADR-048): the Word proof.
 * One subject outline in the CoC layout (§5), from synthetic content in
 * Thaana, Arabic and English, written as .docx, HTML and PDF through the
 * document tree and its two writers (scripts/curriculum/s0/Documents, moved
 * into the domain by S4).
 *
 *   DOCUMENTS_CHROME_PATH=/path/to/chrome php scripts/curriculum/s0-word-proof.php [out-dir]
 *
 * No database, no product code. Never run it on production.
 */
$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';
foreach (glob(__DIR__.'/s0/Documents/*.php') as $f) {
    require_once $f;
}
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domains\Curriculum\Documents\Cell;
use App\Domains\Curriculum\Documents\Heading;
use App\Domains\Curriculum\Documents\ListBlock;
use App\Domains\Curriculum\Documents\Paragraph;
use App\Domains\Curriculum\Documents\Run;
use App\Domains\Curriculum\Documents\Section;
use App\Domains\Curriculum\Documents\Table;
use App\Domains\Curriculum\Documents\Tree;

$H = 'CCC1D9';
$H2 = 'FAC090';
$H3 = 'B8CCE4';
$topics = [
    'ޠަހާރާތުގެ ތަޢާރަފު', 'ފެނުގެ ބާވަތްތައް (المياه)', 'ނަޖިސްތަކާއި އެ ސާފުކުރާ ގޮތް', 'ވުޟޫގެ ފަރުޟުތަކާއި ސުންނަތްތައް',
    'ވުޟޫ ބާޠިލުވާ ކަންތައްތައް', 'ހިނައުމާއި ތަޔައްމުމު (التيمم)', 'ނަމާދުގެ ޝަރުޠުތައް', 'ނަމާދުގެ ރުކުންތައް',
    'ނަމާދުގެ ސުންނަތްތަކާއި މަކްރޫހުތައް', 'ސަހުވު ސަޖިދަ (سجود السهو)', 'ޖަމާޢަތް ނަމާދު', 'ހުކުރު ނަމާދު',
    'ދަތުރުވެރިޔާގެ ނަމާދު', 'ޖަނާޒާ ނަމާދު', 'މުރާޖަޢާ — Review of weeks 1–14',
];
$f2f = [2, 3, 3, 3, 3, 3, 3, 3, 3, 3, 3, 3, 3, 3, 2];
$block = [1 => 'Block 1 (4 Hours) (Topics for Week 1,2,3,4)', 5 => 'Block 2 (4 Hours) (Topics for Week 5,6,7,8)', 9 => 'Block 3 (4 Hours) (Topics for Week 9,10,11,12)', 13 => 'Block 4 (3 Hours) (Topics for Week 13,14,15)'];
$span = [1 => 4, 5 => 4, 9 => 4, 13 => 3];

$details = new Table([16, 16, 24, 20, 24], [
    [new Cell('1.   Subject Details', 5, 1, $H, true)],
    [new Cell('FACULTY', 2, 1, null, true), new Cell('Faculty of Sample Studies', 3)],
    [new Cell('SUBJECT CODE', 2, 1, null, true), new Cell('SMP101', 3)],
    [new Cell('SUBJECT NAME', 2, 1, null, true), new Cell('Fiqh of Worship — ޢިބާދާތުގެ ފިޤުހު', 3)],
    [new Cell('CREDIT AND LEARNING HOURS', 2, 2, null, true), new Cell('CREDITS', 1, 1, null, true), new Cell('15', 2)],
    [new Cell('TOTAL LEARNING HOURS', 1, 1, null, true), new Cell('150', 2)],
    [new Cell('MODE(S) OF DELIVERY', 2, 1, null, true), new Cell('Face-to-Face/Blended', 3)],
    [new Cell('MINIMUM QUALIFICATION AND EXPERIENCE REQUIRED BY INSTRUCTORS/LECTURERS', 2, 1, null, true), new Cell('ޝަރީޢާގެ ދާއިރާއިން މާސްޓަރސް ޑިގްރީ، އަދި 2 އަހަރު ކިޔަވައިދިނުމުގެ ތަޖުރިބާ', 3)],
    [new Cell('PRE-REQUISITES & CO-REQUISITES', 2, 1, null, true), new Cell('Nil', 3)],
    [new Cell('Time Commitment', 2, 1, null, true), new Cell('43 Hours', 3)],
    [new Cell('YEAR', 1, 1, null, true), new Cell('1'), new Cell('SEMESTER', 1, 1, null, true), new Cell('1', 2)],
]);

$summary = [
    [new Cell('Contact Hour Summary', 6, 1, $H2, true, 'center')],
    [new Cell('Weeks', 2, 3, $H2, true, 'center'), new Cell('Contact Hours', 4, 1, $H2, true, 'center')],
    [new Cell('Face-to-Face [Regular]', 1, 2, $H2, true, 'center'), new Cell('Blended', 3, 1, $H2, true, 'center')],
    [new Cell('Face-to-Face [Sessions]', 1, 1, $H2, true, 'center'), new Cell('Synchronous', 1, 1, $H2, true, 'center'), new Cell('Asynchronous', 1, 1, $H2, true, 'center')],
];
$weekly = [
    [new Cell('Week', 1, 2, $H3, true, 'center'), new Cell('Topics', 1, 2, $H3, true, 'center'), new Cell('Pedagogy', 1, 2, $H3, true, 'center'), new Cell('Credits', 1, 2, $H3, true, 'center'),
        new Cell('Total Learning Hours', 1, 2, $H3, true, 'center'), new Cell('Total Contact Hours', 1, 2, $H3, true, 'center'), new Cell('Contact Hours (Blended)', 3, 1, $H3, true, 'center')],
    [new Cell('F2F', 1, 1, $H3, true, 'center'), new Cell('Synchronous', 1, 1, $H3, true, 'center'), new Cell('Asynchronous', 1, 1, $H3, true, 'center')],
];
$details_weeks = [];
foreach ($topics as $i => $topic) {
    $n = $i + 1;
    $row = [new Cell('Week'), new Cell((string) $n, 1, 1, null, false, 'center'), new Cell((string) $f2f[$i], 1, 1, null, false, 'center')];
    if (isset($block[$n])) {
        $row[] = new Cell($block[$n], 1, $span[$n], null, false, 'center');
    }
    $row[] = new Cell('1', 1, 1, null, false, 'center');
    $row[] = new Cell('1', 1, 1, null, false, 'center');
    $summary[] = $row;
    $weekly[] = [new Cell('Week '.$n), new Cell($topic), new Cell('Lecture (2hrs) / Tutorial (1hr)'), new Cell('1', 1, 1, null, false, 'center'),
        new Cell('10', 1, 1, null, false, 'center'), new Cell((string) ($f2f[$i]), 1, 1, null, false, 'center'), new Cell('0', 1, 1, null, false, 'center'), new Cell('1', 1, 1, null, false, 'center'), new Cell('1', 1, 1, null, false, 'center')];
    $details_weeks[] = new Heading('Week '.$n, 2);
    $details_weeks[] = new Paragraph([new Run('Topic: ', true), new Run($topic)]);
    $details_weeks[] = new Paragraph(new Run('Subtopics:', true));
    $details_weeks[] = new ListBlock(['ލުޣަވީ މާނައާއި އިސްޠިލާޙީ މާނަ', 'ޤުރްއާނާއި ސުންނަތުން ދަލީލު: قال تعالى ﴿وَثِيَابَكَ فَطَهِّرْ﴾', 'Key terms in English with SMP101 codes'], false);
    $details_weeks[] = new Paragraph(new Run('Lesson Objectives:', true));
    $details_weeks[] = new Paragraph('By the end of this topic students will be able to:');
    $details_weeks[] = new ListBlock(['މައުޟޫޢުގެ މާނަ ބަޔާންކޮށްދިނުން', 'أن يذكر الطالب الدليل من القرآن والسنة', 'Apply the ruling to a given case']);
    $details_weeks[] = new Paragraph([new Run('Learning Outcomes Covered: ', true), new Run($n % 2 ? '1, 3' : '2, 4')]);
    $details_weeks[] = new Paragraph(new Run('Readings:', true));
    $details_weeks[] = new ListBlock(['ابن قدامة، المغني، الجزء 1 (ص 10-25)', 'ޢަލީ، ފިޤުހުގެ އަސާސްތައް (ޞ 4-19)', 'Sample, A. (2023). An Introduction to Fiqh. Malé: Sample Press, pp. 4–19.'], false);
}
$summary[] = [new Cell('Total', 2, 2, null, true), new Cell((string) array_sum($f2f), 1, 2, null, true, 'center'), new Cell('15', 1, 1, null, true, 'center'), new Cell('15', 1, 1, null, true, 'center'), new Cell('15', 1, 1, null, true, 'center')];
$summary[] = [new Cell((string) (array_sum($f2f) + 30), 3, 1, null, true, 'center')];
$weekly[] = [new Cell('Total', 3, 1, null, true), new Cell('15', 1, 1, null, true, 'center'), new Cell('150', 1, 1, null, true, 'center'), new Cell((string) array_sum($f2f), 1, 1, null, true, 'center'),
    new Cell('0', 1, 1, null, true, 'center'), new Cell('15', 1, 1, null, true, 'center'), new Cell('15', 1, 1, null, true, 'center')];

$assessment = new Table([5, 25, 14, 16, 10, 16, 14], [
    [new Cell('5. Assessment of Learning', 7, 1, $H, true)],
    array_map(fn ($t) => new Cell($t, 1, 1, $H, true, 'center'), ['#', 'Assessment Task', 'Learning Outcomes', 'Length', 'Weight', 'Due Date', 'Aided/ Unaided']),
    [new Cell('1'), new Cell('ލިޔެގެން ކުރާ އިމްތިޙާން (Quiz)'), new Cell('1-2'), new Cell('1 Hr'), new Cell('20%'), new Cell('Week 6'), new Cell('Unaided')],
    [new Cell('2'), new Cell('Assignment / بحث قصير'), new Cell('2-4'), new Cell('1500-2000 words'), new Cell('30%'), new Cell('Week 11'), new Cell('Aided')],
    [new Cell('3'), new Cell('Final Examination'), new Cell('1-5'), new Cell('2 Hrs'), new Cell('50%'), new Cell('Exam Week'), new Cell('Unaided')],
]);

$tree = new Tree('SMP101 Subject Outline', [new Section([
    new Heading('Subject Outline', 0, 'ltr', 'center'),
    new Paragraph([new Run('Course: ', true), new Run('Sample Course of Studies (SCS)')]),
    new Paragraph([new Run('Subject: ', true), new Run('Fiqh of Worship — ޢިބާދާތުގެ ފިޤުހު — فقه العبادات')]),
    $details,
    new Table([1], [[new Cell('2.   Synopsis', 1, 1, $H, true)], [new Cell('މި މާއްދާއިން ދަރިވަރުންނަށް ޠަހާރާތާއި ނަމާދުގެ ޙުކުމްތައް، އޭގެ ދަލީލުތަކާއެކު ދަސްވެގެން ދާނެއެވެ. ހަފުތާއަކު އެއް މައުޟޫޢެއް ކިޔަވައިދެވޭނެއެވެ. The subject is taught over 15 weeks (SMP101).')]]),
    new Table([1], [[new Cell('3. Expected Learning Outcomes', 1, 1, $H, true)], [new Cell([
        new Paragraph('At the end of this subject, students will be able to:'),
        new ListBlock(['أن يشرح الطالب أحكام الطهارة وأدلتها.', 'أن يبيّن شروط الصلاة وأركانها وواجباتها.', 'ތަފާތު މަޛްހަބުތަކުގެ ރައުޔުތައް އަޅާކިޔައި ބަޔާންކޮށްދިނުން.', 'أن يطبّق الأحكام على مسائل معاصرة.', 'Explain how the rulings of weeks 1–15 apply in daily practice.']),
    ])]]),
    new Heading('4. Curricular Content', 1),
    new Paragraph('Face-to-Face/Blended, details as follows:'),
    new Table([12, 8, 20, 30, 15, 15], $summary),
    new Table([10, 28, 18, 8, 9, 9, 6, 6, 6], $weekly),
    new Heading('Lesson objectives, concepts and readings', 1),
    ...$details_weeks,
    $assessment,
    new Paragraph('To obtain a pass in this subject, students must:'),
    new ListBlock(['Complete all assessment components', 'Obtain a minimum of 50% in all unaided assessments', 'Obtain at least 50% from the overall aggregate marks of the subject.'], false),
    new Heading('Assessment Details', 2),
    new Paragraph([new Run('Assessment 1 — ', true), new Run('Due Date: Week 6 · Weighting: 20% · Type: Individual unaided quiz.')]),
    new Table([1], [[new Cell('6. Late Application of Assignment', 1, 1, $H, true)], [new Cell(['As per Assessment Policy', 'A penalty of 5% per day applies to work submitted after the due date without an approved extension. (Sample clause.)'])]]),
    new Table([1], [[new Cell('7. Academic Honesty and Plagiarism', 1, 1, $H, true)], [new Cell(['As per Plagiarism Policy', 'Plagiarism is presenting another person\'s work as one\'s own. (Sample clause.)'])]]),
    new Heading('8. Core and Supplementary Texts', 1),
    new Heading('8.1 Core Texts', 2),
    new ListBlock(['ابن قدامة، المغني (طبعة 2021)', 'Sample, A. (2023). An Introduction to Fiqh. Malé: Sample Press.'], false),
    new Heading('8.2 Supplementary Texts', 2),
    new ListBlock(['ޢަލީ، ފިޤުހުގެ އަސާސްތައް (2022)'], false),
    new Paragraph('Updated: 3-12-2026'),
])], 'en', 'SMP101 · Synthetic sample for the Word proof (S0)');

$out = $argv[1] ?? sys_get_temp_dir().'/curriculum-s0';
@mkdir($out, 0777, true);
file_put_contents("$out/s0-subject-outline.docx", (new App\Domains\Curriculum\Documents\WordWriter)->write($tree));
$html = (new App\Domains\Curriculum\Documents\HtmlWriter)->write($tree, App\Support\Services\PrintFontFaces::forFile());
file_put_contents("$out/s0-subject-outline.html", $html);
$pdf = new App\Support\Services\ChromePdfConverter(getenv('DOCUMENTS_CHROME_PATH') ?: config('documents.pdf.chrome_path'), 90);
file_put_contents("$out/s0-subject-outline.pdf", $pdf->fromHtml($html));
echo "Written to {$out}\n";
