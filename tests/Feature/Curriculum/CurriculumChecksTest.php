<?php

use App\Domains\Curriculum\Actions\Office\CurriculumOfficeAction;
use App\Domains\Curriculum\Actions\Workspace\RunChecksAction;
use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Enums\MemberRole;
use App\Domains\Curriculum\Models\CurriculumCourse;
use App\Domains\Curriculum\Models\CurriculumFramework;
use App\Domains\Curriculum\Models\CurriculumMember;
use App\Domains\Curriculum\Models\CurriculumObjective;
use App\Domains\Curriculum\Models\CurriculumOutcome;
use App\Domains\Curriculum\Models\CurriculumSubject;
use App\Domains\Curriculum\Models\CurriculumWorkspace;
use App\Domains\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Akuru Curriculum S3 (CURRICULUM_BUILD_SPEC §9, §12): the checks, computed
 * from the record. A clean synthetic subject raises nothing; the spec's
 * acceptance fixture — a synthetic Master's course with nine named faults —
 * raises each named check. The workspace's limits and the office's framework
 * data are what the checks read.
 */
uses(RefreshDatabase::class);

function s3Web()
{
    return test()->withoutLocalizationMiddleware();
}

/** @return array{0: CurriculumWorkspace, 1: User, 2: User} */
function s3Workspace(): array
{
    static $n = 0;
    $n++;
    $owner = User::factory()->create(['email' => "s3owner{$n}@example.test"]);
    $workspace = app(CurriculumOfficeAction::class)->create("Checks Faculty {$n}", $owner->email, actingSystemAdmin()->id);
    $editor = User::factory()->create();
    CurriculumMember::query()->create(['workspace_id' => $workspace->id, 'user_id' => $editor->id, 'role' => 'editor']);

    return [$workspace, $owner, $editor];
}

function s3Scope(CurriculumWorkspace $workspace, User $owner): CurriculumScope
{
    return new CurriculumScope((int) $workspace->id, (int) $owner->id, MemberRole::Owner, (string) $workspace->name, (string) $workspace->slug);
}

function s3Course(User $owner): CurriculumCourse
{
    s3Web()->actingAs($owner)->post('/curriculum/courses', ['title' => 'Master of Synthetic Studies', 'qualification_type' => 'masters', 'mnqf_level' => 9])->assertSessionHasNoErrors();
    $course = CurriculumCourse::query()->latest('id')->firstOrFail();
    s3Web()->actingAs($owner)->post("/curriculum/courses/{$course->id}/clauses", [
        'pass_rule' => "Complete all assessment components\nObtain a minimum of 50% in all unaided assessments\nObtain at least 50% overall.",
        'late' => 'Late work loses five per cent a day.',
        'honesty' => 'Work that is not your own fails.',
    ])->assertSessionHasNoErrors();
    s3Web()->actingAs($owner)->post("/curriculum/courses/{$course->id}/objectives", ['items' => [['text' => 'ތަޙުޤީޤީ ގޮތުން ވިސްނުން.'], ['text' => 'Apply method to evidence.']]])->assertSessionHasNoErrors();

    return $course;
}

/**
 * A subject that passes every check: 15 credits, 150 learning hours and 60
 * contact hours over fifteen weeks; four outcomes, each with a domain, taught
 * and assessed; two kinds of task adding to 100; two recent core texts.
 */
function s3CleanSubject(User $owner, CurriculumCourse $course, array $data = []): CurriculumSubject
{
    s3Web()->actingAs($owner)->post("/curriculum/courses/{$course->id}/subjects", $data + ['name' => 'ތަޙުޤީޤުގެ އުސޫލު', 'code' => 'SYN701', 'credits' => 15, 'semester' => 1, 'kind' => 'core'])->assertSessionHasNoErrors();
    $subject = CurriculumSubject::query()->where('course_id', $course->id)->latest('id')->firstOrFail();
    s3Web()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}", [
        'name' => $subject->name, 'code' => $subject->code, 'credits' => 15, 'learning_hours' => 150, 'contact_hours' => 60,
        'semester' => $data['semester'] ?? 1, 'kind' => 'core', 'synopsis' => 'A synthetic subject about method.',
        'objective_ids' => CurriculumObjective::query()->where('course_id', $course->id)->pluck('id')->all(),
        'vetters' => [['name' => 'Expert One', 'title' => 'Professor'], ['name' => 'Expert Two', 'title' => 'Lecturer']],
    ])->assertSessionHasNoErrors();
    s3Web()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/outcomes", ['items' => [
        ['text' => 'ތަޙުޤީޤުގެ ބާވަތްތައް ބަޔާންކުރުން.', 'domains' => ['knowledge']],
        ['text' => 'أن يحلل الطالب الأدلة.', 'domains' => ['cognitive']],
        ['text' => 'Design a small study.', 'domains' => ['practice']],
        ['text' => 'Present findings clearly.', 'domains' => ['communication']],
    ]])->assertSessionHasNoErrors();
    $outcomes = CurriculumOutcome::query()->where('subject_id', $subject->id)->orderBy('position')->pluck('id')->all();
    for ($n = 1; $n <= 15; $n++) {
        s3Web()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/weeks/{$n}", s3Week($n, $outcomes))->assertSessionHasNoErrors();
    }
    s3Web()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/assessments", ['items' => [
        ['task' => 'Proposal', 'type' => 'Written', 'length' => '2000 words', 'weight' => 40, 'due' => 'Week 7', 'aided' => 'aided', 'details' => 'A study proposal.', 'outcome_ids' => [$outcomes[0], $outcomes[2]]],
        ['task' => 'Viva', 'type' => 'Oral', 'length' => '30 minutes', 'weight' => 60, 'due' => 'Week 15', 'aided' => 'unaided', 'details' => 'Defend the study.', 'outcome_ids' => [$outcomes[1], $outcomes[3]]],
    ]])->assertSessionHasNoErrors();
    s3Web()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/texts", ['items' => [
        ['kind' => 'core', 'author' => 'Sample, A.', 'title' => 'Methods Today', 'year' => (int) now()->year - 1, 'publisher' => 'Sample Press'],
        ['kind' => 'core', 'author' => 'ޙަސަން، އ.', 'title' => 'ތަޙުޤީޤު', 'year' => (int) now()->year, 'publisher' => 'Sample Press'],
    ]])->assertSessionHasNoErrors();

    return $subject->fresh();
}

/** @param list<int> $outcomes */
function s3Week(int $n, array $outcomes, array $over = []): array
{
    return $over + [
        'topic' => $n === 15 ? 'Review' : "Topic {$n}", 'pedagogy' => 'Lecture and tutorial', 'credits' => 1, 'learning_hours' => 10, 'contact_hours' => 4,
        'f2f_hours' => 3, 'sync_hours' => 1, 'async_hours' => 0, 'is_review' => $n === 15,
        'subtopics' => ["Part {$n}"], 'objectives' => ["Explain part {$n}."], 'readings' => [['text' => 'Sample, A. Methods Today.', 'pages' => (string) $n]],
        'outcome_ids' => [$outcomes[($n - 1) % 4]],
    ];
}

/** @return list<string> the ids of the checks raised */
function s3Ids(array $result): array
{
    return array_values(array_unique(array_column($result['findings'], 'id')));
}

it('raises nothing on a clean subject, and shows the result on its Checks tab', function () {
    [$workspace, $owner] = s3Workspace();
    $course = s3Course($owner);
    $subject = s3CleanSubject($owner, $course);

    $result = app(RunChecksAction::class)->subject(s3Scope($workspace, $owner), $subject->id);
    expect($result['findings'])->toBe([])->and($result['counts'])->toBe(['error' => 0, 'warning' => 0, 'note' => 0]);

    s3Web()->actingAs($owner)->get("/curriculum/subjects/{$subject->id}")->assertInertia(fn (Assert $page) => $page
        ->component('Curriculum/Subject')->where('checks.counts.error', 0)->where('checks.findings', []));
});

it('raises each check the spec names on the acceptance fixture: a synthetic Master\'s course with nine faults', function () {
    [$workspace, $owner] = s3Workspace();
    $course = s3Course($owner);
    $first = s3CleanSubject($owner, $course, ['name' => 'Foundations', 'code' => 'SYN701', 'semester' => 2]);
    $subject = s3CleanSubject($owner, $course, ['name' => 'Applied method', 'code' => 'SYN702', 'semester' => 1]);
    $outcomes = CurriculumOutcome::query()->where('subject_id', $subject->id)->orderBy('position')->pluck('id')->all();
    $foreign = CurriculumOutcome::query()->where('subject_id', $first->id)->value('id');

    // A week whose weekly-table hours differ from its summary hours (K06).
    s3Web()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/weeks/2", s3Week(2, $outcomes, ['f2f_hours' => 3, 'sync_hours' => 0]))->assertSessionHasNoErrors();
    // A week citing a missing outcome: impossible to enter.
    s3Web()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/weeks/3", s3Week(3, $outcomes, ['outcome_ids' => [$foreign]]))->assertSessionHasErrors('outcome_ids');
    // A pre-requisite that differs from the structure: required, but taught a semester later (K26).
    s3Web()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}", [
        'name' => 'Applied method', 'code' => 'SYN702', 'credits' => 15, 'learning_hours' => 150, 'contact_hours' => 60, 'semester' => 1, 'kind' => 'core',
        'synopsis' => 'This module applies method.', // *module* in a CoC document (K21)
        'prerequisites' => [$first->id],
        'objective_ids' => CurriculumObjective::query()->where('course_id', $course->id)->pluck('id')->all(),
        'vetters' => [['name' => 'Expert One', 'title' => 'Professor'], ['name' => 'Expert Two', 'title' => 'Lecturer']],
    ])->assertSessionHasNoErrors();
    // A missing pass-rule line (K20).
    s3Web()->actingAs($owner)->post("/curriculum/courses/{$course->id}/clauses", ['pass_rule' => "Complete all assessment components\nObtain at least 50% overall.", 'late' => 'Late work loses marks.', 'honesty' => 'Plagiarism fails.'])->assertSessionHasNoErrors();
    // A single core text dated 1981 (K18, K19).
    s3Web()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/texts", ['items' => [['kind' => 'core', 'author' => 'Old, B.', 'title' => 'Method in 1981', 'year' => 1981]]])->assertSessionHasNoErrors();
    // A last week with six new topics (K14), every week mapped to all outcomes (K10),
    // and weeks' credits adding to 12 against 15 stated (K04).
    for ($n = 1; $n <= 15; $n++) {
        $week = s3Week($n, $outcomes, ['outcome_ids' => $outcomes, 'credits' => $n <= 3 ? 0 : 1]);
        if ($n === 2) {
            $week['sync_hours'] = 0;
        }
        if ($n === 15) {
            $week = ['is_review' => false, 'topic' => 'Six new things', 'subtopics' => ['One', 'Two', 'Three', 'Four', 'Five', 'Six']] + $week;
        }
        s3Web()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/weeks/{$n}", $week)->assertSessionHasNoErrors();
    }

    $scope = s3Scope($workspace, $owner);
    $subjectIds = s3Ids(app(RunChecksAction::class)->subject($scope, $subject->id));
    $courseResult = app(RunChecksAction::class)->course($scope, $course->id);

    expect($subjectIds)->toContain('K04', 'K06', 'K10', 'K14', 'K18', 'K19', 'K20', 'K21')
        ->and(s3Ids($courseResult))->toContain('K26');

    $findings = collect(app(RunChecksAction::class)->subject($scope, $subject->id)['findings']);
    expect($findings->firstWhere('id', 'K06'))->toMatchArray(['severity' => 'error', 'tab' => 'weeks', 'week' => 2])
        ->and($findings->firstWhere('id', 'K14'))->toMatchArray(['severity' => 'note', 'week' => 15])
        ->and($findings->where('id', 'K04')->pluck('message')->implode(' '))->toContain('12')
        ->and($findings->firstWhere('id', 'K20')['tab'])->toBe('clauses')
        ->and($findings->first()['severity'])->toBe('error');

    // The course page carries its own checks and each subject's tally.
    s3Web()->actingAs($owner)->get("/curriculum/courses/{$course->id}")->assertInertia(fn (Assert $page) => $page
        ->component('Curriculum/Course')->has('checks.subjects', 2)
        ->where('checks.subjects', fn ($rows) => collect($rows)->firstWhere('id', $subject->id)['counts']['error'] > 0));
});

it('checks the course: credits per semester, the qualification minimum, objectives, vetters, codes', function () {
    [$workspace, $owner] = s3Workspace();
    $course = s3Course($owner);
    s3CleanSubject($owner, $course, ['name' => 'One', 'code' => 'SYN701', 'semester' => 1]);
    $second = s3CleanSubject($owner, $course, ['name' => 'Two', 'code' => 'syn701', 'semester' => 2, 'credits' => 30]);
    s3Web()->actingAs($owner)->post("/curriculum/subjects/{$second->id}", ['name' => 'Two', 'code' => 'syn701', 'credits' => 30, 'learning_hours' => 300, 'semester' => 2, 'kind' => 'core', 'vetters' => [['name' => 'Only One', 'title' => '']]])->assertSessionHasNoErrors();
    CurriculumCourse::query()->whereKey($course->id)->update(['stage' => 'coc']);
    s3Web()->actingAs($owner)->post("/curriculum/courses/{$course->id}/subjects", ['name' => 'Unnamed', 'credits' => 15, 'semester' => 3, 'kind' => 'core'])->assertSessionHasNoErrors();

    $result = app(RunChecksAction::class)->course(s3Scope($workspace, $owner), $course->id);
    $ids = s3Ids($result);
    expect($ids)->toContain('K22', 'K23', 'K24', 'K25', 'K27')
        ->and(collect($result['findings'])->firstWhere('id', 'K23')['message'])->toContain('60')->toContain('120')
        ->and(collect($result['findings'])->where('id', 'K27')->count())->toBe(2);

    // Enough credits for a Master's, and the minimum check is quiet.
    CurriculumSubject::query()->where('course_id', $course->id)->update(['credits' => 60]);
    expect(s3Ids(app(RunChecksAction::class)->course(s3Scope($workspace, $owner), $course->id)))->not->toContain('K23');
});

it('reads the workspace\'s limits, which only its owner sets', function () {
    [$workspace, $owner, $editor] = s3Workspace();
    $course = s3Course($owner);
    $subject = s3CleanSubject($owner, $course);
    $limits = ['weeks' => 15, 'outcomes_min' => 5, 'outcomes_max' => 8, 'subtopics_max' => 8, 'objectives_max' => 6, 'last_week_review' => true,
        'core_texts_min' => 2, 'core_texts_max' => 3, 'supplementary_max' => 4, 'dhivehi_text' => true, 'text_age_years' => 5, 'mqa' => true];

    s3Web()->actingAs($editor)->get('/curriculum/limits')->assertInertia(fn (Assert $page) => $page->component('Curriculum/Limits')->where('can_edit', false)->where('limits.outcomes_min', 4));
    s3Web()->actingAs($editor)->post('/curriculum/limits', $limits)->assertForbidden();
    s3Web()->actingAs($owner)->post('/curriculum/limits', ['outcomes_min' => 0] + $limits)->assertSessionHasErrors('outcomes_min');
    s3Web()->actingAs($owner)->post('/curriculum/limits', $limits)->assertSessionHasNoErrors();

    $ids = s3Ids(app(RunChecksAction::class)->subject(s3Scope($workspace, $owner), $subject->id));
    expect($ids)->toContain('K08')->not->toContain('K18'); // four outcomes against five; a Thaana core text is there
    s3Web()->actingAs($owner)->get("/curriculum/subjects/{$subject->id}")->assertInertia(fn (Assert $page) => $page->where('show_mqa', true));

    // A floor set above its ceiling is lifted, not left to fail every subject.
    s3Web()->actingAs($owner)->post('/curriculum/limits', ['outcomes_min' => 10, 'outcomes_max' => 6] + $limits)->assertSessionHasNoErrors();
    expect(CurriculumWorkspace::query()->find($workspace->id)->settings['limits']['outcomes_max'])->toBe(10);
});

it('lets the office version the framework data the checks read, and keeps everyone else out', function () {
    [$workspace, $owner] = s3Workspace();
    $admin = actingSystemAdmin();
    expect(CurriculumFramework::query()->where('is_current', true)->value('version'))->toBe(1);

    s3Web()->actingAs($owner)->get('/admin/curriculum/framework')->assertForbidden();
    s3Web()->actingAs($admin)->get('/admin/curriculum/framework')->assertInertia(fn (Assert $page) => $page
        ->component('Curriculum/Framework')->where('current.version', 1)->where('current.data.qualifications.masters.min_credits', 120)->has('current.data.levels', 10));
    s3Web()->actingAs($admin)->post('/admin/curriculum/framework', [
        'qualifications' => ['masters' => ['min_credits' => 180]],
        'levels' => ['9' => ['entry' => 'A Level 7 degree.']],
        'note' => 'Raised for a test.',
    ])->assertSessionHasNoErrors();
    expect(CurriculumFramework::query()->where('is_current', true)->value('version'))->toBe(2)
        ->and(CurriculumFramework::query()->where('version', 1)->value('is_current'))->toBeFalse();

    $course = s3Course($owner);
    s3CleanSubject($owner, $course);
    CurriculumSubject::query()->where('course_id', $course->id)->update(['credits' => 120]);
    $message = collect(app(RunChecksAction::class)->course(s3Scope($workspace, $owner), $course->id)['findings'])->firstWhere('id', 'K23')['message'];
    expect($message)->toContain('180');

    $csv = s3Web()->actingAs($admin)->get('/admin/curriculum/framework/export')->assertOk()->streamedContent();
    expect($csv)->toContain('masters')->toContain('180');
});

it('speaks three languages on the checks, the limits and the framework', function () {
    [, $owner] = s3Workspace();
    $course = s3Course($owner);
    s3Web()->actingAs($owner)->post("/curriculum/courses/{$course->id}/subjects", ['name' => 'Bare', 'credits' => 15, 'semester' => 1, 'kind' => 'core'])->assertSessionHasNoErrors();
    $subject = CurriculumSubject::query()->latest('id')->firstOrFail();

    app()->setLocale('dv');
    s3Web()->actingAs($owner)->get("/curriculum/subjects/{$subject->id}")->assertInertia(fn (Assert $page) => $page
        ->where('checks.findings', fn ($f) => collect($f)->isNotEmpty() && collect($f)->every(fn ($x) => preg_match('/\p{Thaana}/u', $x['message']) === 1))
        ->where('t.tab_checks', 'ޗެކްތައް'));
    s3Web()->actingAs($owner)->get('/curriculum/limits')->assertInertia(fn (Assert $page) => $page->where('t.limits_title', 'ޗެކްތަކުގެ ޙައްދުތައް'));
    app()->setLocale('ar');
    s3Web()->actingAs($owner)->get("/curriculum/subjects/{$subject->id}")->assertInertia(fn (Assert $page) => $page
        ->where('checks.findings', fn ($f) => collect($f)->every(fn ($x) => preg_match('/\p{Arabic}/u', $x['message']) === 1)));
    s3Web()->actingAs(actingSystemAdmin())->get('/admin/curriculum/framework')->assertInertia(fn (Assert $page) => $page->where('t.framework_title', 'بيانات الإطار للفحوص'));
});
