<?php

/*
 * Walk fixture for curriculum-import.mjs (Akuru Curriculum S8): plants one
 * import with a synthetic proposal on a course, as if the assistant had
 * read an old outline — the assistant itself stays switched off on a
 * walk's site. Synthetic content only. Refuses to run outside local or
 * testing: never on production.
 *
 *   php scripts/smoke/fixtures/curriculum-import.php <course-id>
 */
$root = dirname(__DIR__, 3);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (! app()->environment(['local', 'testing'])) {
    fwrite(STDERR, "Refusing: this fixture runs only on a local or testing site.\n");
    exit(1);
}
$course = App\Domains\Curriculum\Models\CurriculumCourse::query()->findOrFail((int) ($argv[1] ?? 0));
$f = fn (?string $v, ?string $s = null) => ['value' => $v, 'source' => $s ?? $v];
$path = 'curriculum/'.$course->workspace_id.'/imports/walk-'.Illuminate\Support\Str::uuid().'.docx';
Illuminate\Support\Facades\Storage::disk('local')->put($path, 'synthetic');
$import = App\Domains\Curriculum\Models\CurriculumImport::query()->create([
    'workspace_id' => $course->workspace_id, 'course_id' => $course->id, 'path' => $path, 'original_name' => 'ބާ-އައުޓްލައިން.docx',
    'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'status' => 'proposed', 'confirmed_own' => true,
    'created_by' => $course->created_by,
    'proposal' => [
        'subject' => [
            'code' => $f('OLD701', 'SUBJECT CODE | OLD701'), 'name' => $f('ތަޙުޤީޤުގެ އުސޫލު', 'SUBJECT NAME | ތަޙުޤީޤުގެ އުސޫލު'), 'name_alt' => $f(null),
            'synopsis' => $f('މި މާއްދާއިން ދަރިވަރުންނަށް ތަޙުޤީޤުގެ އުސޫލުތައް ދަސްވެގެން ދާނެއެވެ.'), 'credits' => $f('15', 'CREDITS | 15'),
            'learning_hours' => $f('150'), 'contact_hours' => $f('60 Hours'), 'lecturer_requirement' => $f(null), 'year' => $f('1'), 'semester' => $f('1'),
        ],
        'outcomes' => [
            ['text' => 'ތަޙުޤީޤުގެ ބާވަތްތައް ބަޔާންކުރުން.', 'domains' => ['knowledge'], 'source' => '1. ތަޙުޤީޤުގެ ބާވަތްތައް'],
            ['text' => 'أن يحلل الطالب الأدلة.', 'domains' => ['cognitive'], 'source' => '2. أن يحلل الطالب'],
        ],
        'weeks' => [['number' => 1, 'topic' => 'ތަޢާރުފު', 'pedagogy' => 'Lecture', 'credits' => '1', 'learning_hours' => '10', 'contact_hours' => '4', 'subtopics' => ['ތަޙުޤީޤުގެ މާނަ'], 'objectives' => [], 'readings' => [], 'source' => 'Week 1 | ތަޢާރުފު']],
        'assessments' => [],
        'texts' => [['kind' => 'core', 'author' => 'Sample, A.', 'title' => 'Methods Today', 'year' => '2025', 'publisher' => 'Sample Press', 'source' => 'Sample, A. (2025)']],
    ],
]);
echo $import->id."\n";
