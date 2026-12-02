<?php

use App\Domains\Curriculum\Actions\Workspace\RunChecksAction;
use App\Domains\Curriculum\Models\CurriculumCourse;
use App\Domains\Curriculum\Models\CurriculumFramework;
use App\Domains\Curriculum\Models\CurriculumObjective;
use App\Domains\Curriculum\Models\CurriculumOutcome;
use App\Domains\Curriculum\Models\CurriculumSubject;
use App\Domains\Curriculum\Models\CurriculumWorkspace;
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

it('raises nothing on a clean subject, and shows the result on its Checks tab', function () {
    [$workspace, $owner] = curWorkspace();
    $course = curCourse($owner);
    $subject = curCleanSubject($owner, $course);

    $result = app(RunChecksAction::class)->subject(curScope($workspace, $owner), $subject->id);
    expect($result['findings'])->toBe([])->and($result['counts'])->toBe(['error' => 0, 'warning' => 0, 'note' => 0]);

    curWeb()->actingAs($owner)->get("/curriculum/subjects/{$subject->id}")->assertInertia(fn (Assert $page) => $page
        ->component('Curriculum/Subject')->where('checks.counts.error', 0)->where('checks.findings', []));
});

it('raises each check the spec names on the acceptance fixture: a synthetic Master\'s course with nine faults', function () {
    [$workspace, $owner] = curWorkspace();
    $course = curCourse($owner);
    $first = curCleanSubject($owner, $course, ['name' => 'Foundations', 'code' => 'SYN701', 'semester' => 2]);
    $subject = curCleanSubject($owner, $course, ['name' => 'Applied method', 'code' => 'SYN702', 'semester' => 1]);
    $outcomes = CurriculumOutcome::query()->where('subject_id', $subject->id)->orderBy('position')->pluck('id')->all();
    $foreign = CurriculumOutcome::query()->where('subject_id', $first->id)->value('id');

    // A week whose weekly-table hours differ from its summary hours (K06).
    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/weeks/2", curWeek(2, $outcomes, ['f2f_hours' => 3, 'sync_hours' => 0]))->assertSessionHasNoErrors();
    // A week citing a missing outcome: impossible to enter.
    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/weeks/3", curWeek(3, $outcomes, ['outcome_ids' => [$foreign]]))->assertSessionHasErrors('outcome_ids');
    // A pre-requisite that differs from the structure: required, but taught a semester later (K26).
    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}", [
        'name' => 'Applied method', 'code' => 'SYN702', 'credits' => 15, 'learning_hours' => 150, 'contact_hours' => 60, 'semester' => 1, 'kind' => 'core',
        'synopsis' => 'This module applies method.', // *module* in a CoC document (K21)
        'prerequisites' => [$first->id],
        'objective_ids' => CurriculumObjective::query()->where('course_id', $course->id)->pluck('id')->all(),
        'vetters' => [['name' => 'Expert One', 'title' => 'Professor'], ['name' => 'Expert Two', 'title' => 'Lecturer']],
    ])->assertSessionHasNoErrors();
    // A missing pass-rule line (K20).
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/clauses", ['pass_rule' => "Complete all assessment components\nObtain at least 50% overall.", 'late' => 'Late work loses marks.', 'honesty' => 'Plagiarism fails.'])->assertSessionHasNoErrors();
    // A single core text dated 1981 (K18, K19).
    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/texts", ['items' => [['kind' => 'core', 'author' => 'Old, B.', 'title' => 'Method in 1981', 'year' => 1981]]])->assertSessionHasNoErrors();
    // A last week with six new topics (K14), every week mapped to all outcomes (K10),
    // and weeks' credits adding to 12 against 15 stated (K04).
    for ($n = 1; $n <= 15; $n++) {
        $week = curWeek($n, $outcomes, ['outcome_ids' => $outcomes, 'credits' => $n <= 3 ? 0 : 1]);
        if ($n === 2) {
            $week['sync_hours'] = 0;
        }
        if ($n === 15) {
            $week = ['is_review' => false, 'topic' => 'Six new things', 'subtopics' => ['One', 'Two', 'Three', 'Four', 'Five', 'Six']] + $week;
        }
        curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/weeks/{$n}", $week)->assertSessionHasNoErrors();
    }

    $scope = curScope($workspace, $owner);
    $subjectIds = curIds(app(RunChecksAction::class)->subject($scope, $subject->id));
    $courseResult = app(RunChecksAction::class)->course($scope, $course->id);

    expect($subjectIds)->toContain('K04', 'K06', 'K10', 'K14', 'K18', 'K19', 'K20', 'K21')
        ->and(curIds($courseResult))->toContain('K26');

    $findings = collect(app(RunChecksAction::class)->subject($scope, $subject->id)['findings']);
    expect($findings->firstWhere('id', 'K06'))->toMatchArray(['severity' => 'error', 'tab' => 'weeks', 'week' => 2])
        ->and($findings->firstWhere('id', 'K14'))->toMatchArray(['severity' => 'note', 'week' => 15])
        ->and($findings->where('id', 'K04')->pluck('message')->implode(' '))->toContain('12')
        ->and($findings->firstWhere('id', 'K20')['tab'])->toBe('clauses')
        ->and($findings->first()['severity'])->toBe('error');

    // The course page carries its own checks and each subject's tally.
    curWeb()->actingAs($owner)->get("/curriculum/courses/{$course->id}")->assertInertia(fn (Assert $page) => $page
        ->component('Curriculum/Course')->has('checks.subjects', 2)
        ->where('checks.subjects', fn ($rows) => collect($rows)->firstWhere('id', $subject->id)['counts']['error'] > 0));
});

it('checks the course: credits per semester, the qualification minimum, objectives, vetters, codes', function () {
    [$workspace, $owner] = curWorkspace();
    $course = curCourse($owner);
    curCleanSubject($owner, $course, ['name' => 'One', 'code' => 'SYN701', 'semester' => 1]);
    $second = curCleanSubject($owner, $course, ['name' => 'Two', 'code' => 'syn701', 'semester' => 2, 'credits' => 30]);
    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$second->id}", ['name' => 'Two', 'code' => 'syn701', 'credits' => 30, 'learning_hours' => 300, 'semester' => 2, 'kind' => 'core', 'vetters' => [['name' => 'Only One', 'title' => '']]])->assertSessionHasNoErrors();
    CurriculumCourse::query()->whereKey($course->id)->update(['stage' => 'coc']);
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/subjects", ['name' => 'Unnamed', 'credits' => 15, 'semester' => 3, 'kind' => 'core'])->assertSessionHasNoErrors();

    $result = app(RunChecksAction::class)->course(curScope($workspace, $owner), $course->id);
    $ids = curIds($result);
    expect($ids)->toContain('K22', 'K23', 'K24', 'K25', 'K27')
        ->and(collect($result['findings'])->firstWhere('id', 'K23')['message'])->toContain('60')->toContain('120')
        ->and(collect($result['findings'])->where('id', 'K27')->count())->toBe(2);

    // Enough credits for a Master's, and the minimum check is quiet.
    CurriculumSubject::query()->where('course_id', $course->id)->update(['credits' => 60]);
    expect(curIds(app(RunChecksAction::class)->course(curScope($workspace, $owner), $course->id)))->not->toContain('K23');
});

it('reads the workspace\'s limits, which only its owner sets', function () {
    [$workspace, $owner, $editor] = curWorkspace();
    $course = curCourse($owner);
    $subject = curCleanSubject($owner, $course);
    $limits = ['weeks' => 15, 'outcomes_min' => 5, 'outcomes_max' => 8, 'subtopics_max' => 8, 'objectives_max' => 6, 'last_week_review' => true,
        'core_texts_min' => 2, 'core_texts_max' => 3, 'supplementary_max' => 4, 'dhivehi_text' => true, 'text_age_years' => 5, 'mqa' => true];

    curWeb()->actingAs($editor)->get('/curriculum/limits')->assertInertia(fn (Assert $page) => $page->component('Curriculum/Limits')->where('can_edit', false)->where('limits.outcomes_min', 4));
    curWeb()->actingAs($editor)->post('/curriculum/limits', $limits)->assertForbidden();
    curWeb()->actingAs($owner)->post('/curriculum/limits', ['outcomes_min' => 0] + $limits)->assertSessionHasErrors('outcomes_min');
    curWeb()->actingAs($owner)->post('/curriculum/limits', $limits)->assertSessionHasNoErrors();

    $ids = curIds(app(RunChecksAction::class)->subject(curScope($workspace, $owner), $subject->id));
    expect($ids)->toContain('K08')->not->toContain('K18'); // four outcomes against five; a Thaana core text is there
    curWeb()->actingAs($owner)->get("/curriculum/subjects/{$subject->id}")->assertInertia(fn (Assert $page) => $page->where('show_mqa', true));

    // A floor set above its ceiling is lifted, not left to fail every subject.
    curWeb()->actingAs($owner)->post('/curriculum/limits', ['outcomes_min' => 10, 'outcomes_max' => 6] + $limits)->assertSessionHasNoErrors();
    expect(CurriculumWorkspace::query()->find($workspace->id)->settings['limits']['outcomes_max'])->toBe(10);
});

it('lets the office version the framework data the checks read, and keeps everyone else out', function () {
    [$workspace, $owner] = curWorkspace();
    $admin = actingSystemAdmin();
    expect(CurriculumFramework::query()->where('is_current', true)->value('version'))->toBe(1);

    curWeb()->actingAs($owner)->get('/admin/curriculum/framework')->assertForbidden();
    curWeb()->actingAs($admin)->get('/admin/curriculum/framework')->assertInertia(fn (Assert $page) => $page
        ->component('Curriculum/Framework')->where('current.version', 1)->where('current.data.qualifications.masters.min_credits', 120)->has('current.data.levels', 10));
    curWeb()->actingAs($admin)->post('/admin/curriculum/framework', [
        'qualifications' => ['masters' => ['min_credits' => 180]],
        'levels' => ['9' => ['entry' => 'A Level 7 degree.']],
        'note' => 'Raised for a test.',
    ])->assertSessionHasNoErrors();
    expect(CurriculumFramework::query()->where('is_current', true)->value('version'))->toBe(2)
        ->and(CurriculumFramework::query()->where('version', 1)->value('is_current'))->toBeFalse();

    $course = curCourse($owner);
    curCleanSubject($owner, $course);
    CurriculumSubject::query()->where('course_id', $course->id)->update(['credits' => 120]);
    $message = collect(app(RunChecksAction::class)->course(curScope($workspace, $owner), $course->id)['findings'])->firstWhere('id', 'K23')['message'];
    expect($message)->toContain('180');

    $csv = curWeb()->actingAs($admin)->get('/admin/curriculum/framework/export')->assertOk()->streamedContent();
    expect($csv)->toContain('masters')->toContain('180');
});

it('speaks three languages on the checks, the limits and the framework', function () {
    [, $owner] = curWorkspace();
    $course = curCourse($owner);
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/subjects", ['name' => 'Bare', 'credits' => 15, 'semester' => 1, 'kind' => 'core'])->assertSessionHasNoErrors();
    $subject = CurriculumSubject::query()->latest('id')->firstOrFail();

    app()->setLocale('dv');
    curWeb()->actingAs($owner)->get("/curriculum/subjects/{$subject->id}")->assertInertia(fn (Assert $page) => $page
        ->where('checks.findings', fn ($f) => collect($f)->isNotEmpty() && collect($f)->every(fn ($x) => preg_match('/\p{Thaana}/u', $x['message']) === 1))
        ->where('t.tab_checks', 'ޗެކްތައް'));
    curWeb()->actingAs($owner)->get('/curriculum/limits')->assertInertia(fn (Assert $page) => $page->where('t.limits_title', 'ޗެކްތަކުގެ ޙައްދުތައް'));
    app()->setLocale('ar');
    curWeb()->actingAs($owner)->get("/curriculum/subjects/{$subject->id}")->assertInertia(fn (Assert $page) => $page
        ->where('checks.findings', fn ($f) => collect($f)->every(fn ($x) => preg_match('/\p{Arabic}/u', $x['message']) === 1)));
    curWeb()->actingAs(actingSystemAdmin())->get('/admin/curriculum/framework')->assertInertia(fn (Assert $page) => $page->where('t.framework_title', 'بيانات الإطار للفحوص'));
});
