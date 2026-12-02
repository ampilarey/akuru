<?php

use App\Domains\Curriculum\Actions\Office\CurriculumOfficeAction;
use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Enums\MemberRole;
use App\Domains\Curriculum\Models\CurriculumCourse;
use App\Domains\Curriculum\Models\CurriculumMember;
use App\Domains\Curriculum\Models\CurriculumObjective;
use App\Domains\Curriculum\Models\CurriculumOutcome;
use App\Domains\Curriculum\Models\CurriculumSubject;
use App\Domains\Curriculum\Models\CurriculumWorkspace;
use App\Domains\Identity\Models\User;

/*
 * Akuru Curriculum fixtures shared by its feature tests (S3 onward): a
 * workspace with an owner and an editor, a synthetic Master's course with
 * its clauses and objectives, and a subject that passes every check.
 * Synthetic content only (the owner's samples are never copied in).
 */

function curWeb()
{
    return test()->withoutLocalizationMiddleware();
}

/** @return array{0: CurriculumWorkspace, 1: User, 2: User} */
function curWorkspace(): array
{
    static $n = 0;
    $n++;
    $owner = User::factory()->create(['email' => "s3owner{$n}@example.test"]);
    $workspace = app(CurriculumOfficeAction::class)->create("Checks Faculty {$n}", $owner->email, actingSystemAdmin()->id);
    $editor = User::factory()->create();
    CurriculumMember::query()->create(['workspace_id' => $workspace->id, 'user_id' => $editor->id, 'role' => 'editor']);

    return [$workspace, $owner, $editor];
}

function curScope(CurriculumWorkspace $workspace, User $owner): CurriculumScope
{
    return new CurriculumScope((int) $workspace->id, (int) $owner->id, MemberRole::Owner, (string) $workspace->name, (string) $workspace->slug);
}

function curCourse(User $owner): CurriculumCourse
{
    curWeb()->actingAs($owner)->post('/curriculum/courses', ['title' => 'Master of Synthetic Studies', 'qualification_type' => 'masters', 'mnqf_level' => 9])->assertSessionHasNoErrors();
    $course = CurriculumCourse::query()->latest('id')->firstOrFail();
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/clauses", [
        'pass_rule' => "Complete all assessment components\nObtain a minimum of 50% in all unaided assessments\nObtain at least 50% overall.",
        'late' => 'Late work loses five per cent a day.',
        'honesty' => 'Work that is not your own fails.',
    ])->assertSessionHasNoErrors();
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/objectives", ['items' => [['text' => 'ތަޙުޤީޤީ ގޮތުން ވިސްނުން.'], ['text' => 'Apply method to evidence.']]])->assertSessionHasNoErrors();

    return $course;
}

/**
 * A subject that passes every check: 15 credits, 150 learning hours and 60
 * contact hours over fifteen weeks; four outcomes, each with a domain, taught
 * and assessed; two kinds of task adding to 100; two recent core texts.
 */
function curCleanSubject(User $owner, CurriculumCourse $course, array $data = []): CurriculumSubject
{
    // A refusal by the rate limit carries no errors either: insist on the redirect back.
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/subjects", $data + ['name' => 'ތަޙުޤީޤުގެ އުސޫލު', 'code' => 'SYN701', 'credits' => 15, 'semester' => 1, 'kind' => 'core'])->assertSessionHasNoErrors()->assertRedirect();
    $subject = CurriculumSubject::query()->where('course_id', $course->id)->latest('id')->firstOrFail();
    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}", [
        'name' => $subject->name, 'code' => $subject->code, 'credits' => 15, 'learning_hours' => 150, 'contact_hours' => 60,
        'semester' => $data['semester'] ?? 1, 'kind' => 'core', 'synopsis' => 'A synthetic subject about method.',
        'objective_ids' => CurriculumObjective::query()->where('course_id', $course->id)->pluck('id')->all(),
        'vetters' => [['name' => 'Expert One', 'title' => 'Professor'], ['name' => 'Expert Two', 'title' => 'Lecturer']],
    ])->assertSessionHasNoErrors();
    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/outcomes", ['items' => [
        ['text' => 'ތަޙުޤީޤުގެ ބާވަތްތައް ބަޔާންކުރުން.', 'domains' => ['knowledge']],
        ['text' => 'أن يحلل الطالب الأدلة.', 'domains' => ['cognitive']],
        ['text' => 'Design a small study.', 'domains' => ['practice']],
        ['text' => 'Present findings clearly.', 'domains' => ['communication']],
    ]])->assertSessionHasNoErrors();
    $outcomes = CurriculumOutcome::query()->where('subject_id', $subject->id)->orderBy('position')->pluck('id')->all();
    for ($n = 1; $n <= 15; $n++) {
        curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/weeks/{$n}", curWeek($n, $outcomes))->assertSessionHasNoErrors();
    }
    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/assessments", ['items' => [
        ['task' => 'Proposal', 'type' => 'Written', 'length' => '2000 words', 'weight' => 40, 'due' => 'Week 7', 'aided' => 'aided', 'details' => 'A study proposal.', 'outcome_ids' => [$outcomes[0], $outcomes[2]]],
        ['task' => 'Viva', 'type' => 'Oral', 'length' => '30 minutes', 'weight' => 60, 'due' => 'Week 15', 'aided' => 'unaided', 'details' => 'Defend the study.', 'outcome_ids' => [$outcomes[1], $outcomes[3]]],
    ]])->assertSessionHasNoErrors();
    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/texts", ['items' => [
        ['kind' => 'core', 'author' => 'Sample, A.', 'title' => 'Methods Today', 'year' => (int) now()->year - 1, 'publisher' => 'Sample Press'],
        ['kind' => 'core', 'author' => 'ޙަސަން، އ.', 'title' => 'ތަޙުޤީޤު', 'year' => (int) now()->year, 'publisher' => 'Sample Press'],
    ]])->assertSessionHasNoErrors();

    return $subject->fresh();
}

/** @param list<int> $outcomes */
function curWeek(int $n, array $outcomes, array $over = []): array
{
    return $over + [
        'topic' => $n === 15 ? 'Review' : "Topic {$n}", 'pedagogy' => 'Lecture and tutorial', 'credits' => 1, 'learning_hours' => 10, 'contact_hours' => 4,
        'f2f_hours' => 3, 'sync_hours' => 1, 'async_hours' => 0, 'is_review' => $n === 15,
        'subtopics' => ["Part {$n}"], 'objectives' => ["Explain part {$n}."], 'readings' => [['text' => 'Sample, A. Methods Today.', 'pages' => (string) $n]],
        'outcome_ids' => [$outcomes[($n - 1) % 4]],
    ];
}

/** @return list<string> the ids of the checks raised */
function curIds(array $result): array
{
    return array_values(array_unique(array_column($result['findings'], 'id')));
}

/** A graduate certificate of four clean subjects with every D3 field filled: passes every check. */
function curCleanCourse(User $owner): CurriculumCourse
{
    $course = curCourse($owner);
    CurriculumCourse::query()->whereKey($course->id)->update(['qualification_type' => 'graduate_certificate', 'mnqf_level' => 8]);
    foreach ([1, 2, 3, 4] as $n) {
        curCleanSubject($owner, $course, ['name' => "Synthetic subject {$n}", 'code' => "SYN70{$n}", 'semester' => $n <= 2 ? 1 : 2]);
    }
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/document-fields", [
        'replaces' => '', 'students_transfer' => false, 'rationale' => 'ތަޙުޤީޤީ ދިރާސާއަށް ބޭނުންވާ ހުނަރު ދިނުން.',
        'demand' => ['year1' => 20, 'year2' => 25, 'year3' => 30, 'in_addition' => true, 'research' => 'A synthetic survey of graduates.', 'similar' => 'None in the country.', 'nature' => 'Steady.'],
        'subject_relationships' => 'Semester 1 prepares semester 2.', 'based_on' => '',
        'advanced_standing' => ['allowed' => false, 'details' => ''],
        'benchmarks' => "Sample University — MA Research\nOther University — MRes",
        'support' => 'Advisers each semester.', 'monitoring' => ['plan' => 'Annual review.', 'feedback' => true, 'review' => true],
        'issues' => '', 'staff' => 'Four lecturers.', 'part_time_share' => '25%',
        'external' => ['involvement' => 'Industry panel.', 'accreditation' => ''], 'consultation' => ['text' => 'Faculty board.'],
        'confirmations' => ['a' => true, 'b' => true, 'c' => true, 'd' => true, 'e' => true, 'f' => null, 'comments' => ''],
    ])->assertSessionHasNoErrors();

    return $course->fresh();
}
