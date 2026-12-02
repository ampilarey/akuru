<?php

use App\Domains\Curriculum\Actions\Office\CurriculumOfficeAction;
use App\Domains\Curriculum\Models\CurriculumClause;
use App\Domains\Curriculum\Models\CurriculumCourse;
use App\Domains\Curriculum\Models\CurriculumCourseVersion;
use App\Domains\Curriculum\Models\CurriculumMember;
use App\Domains\Curriculum\Models\CurriculumOutcome;
use App\Domains\Curriculum\Models\CurriculumStructureRow;
use App\Domains\Curriculum\Models\CurriculumSubject;
use App\Domains\Curriculum\Models\CurriculumWeek;
use App\Domains\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Akuru Curriculum S2 (CURRICULUM_BUILD_SPEC §5, §10, §12): a course and its
 * subjects can be entered completely — details, objectives, structure,
 * clauses, and for each subject its outcomes, fifteen weeks, assessment and
 * texts. Outcomes are chosen, never typed: an id from anywhere else is
 * refused. A reviewer reads and does not write; one workspace never reaches
 * another's rows.
 */
uses(RefreshDatabase::class);

function s2Web()
{
    return test()->withoutLocalizationMiddleware();
}

/** A workspace, its owner, and an editor and a reviewer in it. */
function s2Workspace(string $name = 'Faculty of Sample Studies'): array
{
    static $n = 0;
    $n++;
    $owner = User::factory()->create(['email' => "s2owner{$n}@example.test"]);
    $workspace = app(CurriculumOfficeAction::class)->create($name, $owner->email, actingSystemAdmin()->id);
    $editor = User::factory()->create();
    $reviewer = User::factory()->create();
    CurriculumMember::query()->create(['workspace_id' => $workspace->id, 'user_id' => $editor->id, 'role' => 'editor']);
    CurriculumMember::query()->create(['workspace_id' => $workspace->id, 'user_id' => $reviewer->id, 'role' => 'reviewer']);

    return [$workspace, $owner, $editor, $reviewer];
}

function s2Course(User $by, string $title = 'Master of Sample Studies'): CurriculumCourse
{
    s2Web()->actingAs($by)->post('/curriculum/courses', ['title' => $title, 'short_name' => 'MSS', 'qualification_type' => 'masters', 'mnqf_level' => 9])->assertSessionHasNoErrors();

    return CurriculumCourse::query()->where('title', $title)->latest('id')->firstOrFail();
}

function s2Subject(User $by, CurriculumCourse $course, array $data = []): CurriculumSubject
{
    s2Web()->actingAs($by)->post("/curriculum/courses/{$course->id}/subjects", $data + ['name' => 'Research Methods', 'code' => 'smp601', 'credits' => 15, 'semester' => 1, 'kind' => 'core'])->assertSessionHasNoErrors();

    return CurriculumSubject::query()->where('course_id', $course->id)->latest('id')->firstOrFail();
}

it('makes a course with version 1 and the pass rule, lists it, and keeps a reviewer and a stranger out of writing', function () {
    [$workspace, $owner, $editor, $reviewer] = s2Workspace();
    $course = s2Course($editor);

    expect($course->stage->value)->toBe('drafting')
        ->and(CurriculumCourseVersion::query()->where('course_id', $course->id)->where('is_current', true)->value('number'))->toBe(1)
        ->and(CurriculumClause::query()->where('course_id', $course->id)->pluck('key')->sort()->values()->all())->toBe(['honesty', 'late', 'pass_rule'])
        ->and(CurriculumClause::query()->where('course_id', $course->id)->where('key', 'pass_rule')->value('text'))->toContain('Complete all assessment components');

    s2Web()->actingAs($reviewer)->get('/curriculum/courses')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Curriculum/Courses')->has('courses', 1)->where('courses.0.title', 'Master of Sample Studies')->where('can_edit', false));
    s2Web()->actingAs($reviewer)->post('/curriculum/courses', ['title' => 'Mine'])->assertForbidden();
    s2Web()->actingAs(User::factory()->create())->get('/curriculum/courses')->assertForbidden();
    s2Web()->actingAs($owner)->get('/curriculum')->assertInertia(fn (Assert $page) => $page->where('courses.0.id', $course->id));
    expect(s2Web()->actingAs($owner)->get('/curriculum/courses/export')->assertOk()->streamedContent())->toContain('Master of Sample Studies');
});

it('saves a course\'s details, its objectives in order and its standard text', function () {
    [, $owner] = s2Workspace();
    $course = s2Course($owner);

    s2Web()->actingAs($owner)->post("/curriculum/courses/{$course->id}", [
        'title' => 'Master of Sample Studies', 'faculty' => 'Faculty of Sample Studies', 'mnqf_level' => 9, 'qualification_type' => 'masters',
        'study_modes' => ['full_time', 'part_time'], 'delivery_modes' => ['face_to_face', 'blended'],
        'duration' => ['full_time_years' => 1, 'full_time_semesters' => 2], 'start_term' => '2027 / Term 1',
        'leader' => ['name' => 'A. Sample', 'email' => 'leader@example.test'], 'entry_general' => 'A related bachelor\'s degree.',
    ])->assertSessionHasNoErrors();
    s2Web()->actingAs($owner)->post("/curriculum/courses/{$course->id}", ['title' => 'X', 'study_modes' => ['weekends']])->assertSessionHasErrors('study_modes.0');

    s2Web()->actingAs($owner)->post("/curriculum/courses/{$course->id}/objectives", ['items' => [['text' => 'Conduct original research.'], ['text' => 'تحليل النصوص الشرعية.']]])->assertSessionHasNoErrors();
    $first = DB::table('curriculum_objectives')->where('course_id', $course->id)->orderBy('position')->first();
    s2Web()->actingAs($owner)->post("/curriculum/courses/{$course->id}/objectives", ['items' => [['text' => 'Compare juristic opinions.'], ['id' => $first->id, 'text' => 'Conduct original research.']]])->assertSessionHasNoErrors();
    s2Web()->actingAs($owner)->post("/curriculum/courses/{$course->id}/clauses", ['late' => 'A penalty of 5% per day applies.', 'honesty' => 'Plagiarism is misconduct.'])->assertSessionHasNoErrors();

    s2Web()->actingAs($owner)->get("/curriculum/courses/{$course->id}")->assertOk()->assertInertia(fn (Assert $page) => $page->component('Curriculum/Course')
        ->where('course.faculty', 'Faculty of Sample Studies')->where('course.study_modes', ['full_time', 'part_time'])->where('course.leader.email', 'leader@example.test')
        ->where('objectives.0.text', 'Compare juristic opinions.')->where('objectives.1.id', $first->id)->has('objectives', 2)
        ->where('clauses.late', 'A penalty of 5% per day applies.')->where('clauses.pass_rule', fn ($v) => str_contains($v, '50%'))->has('t.tab_subjects'));
});

it('makes a subject with its fifteen weeks, places it in the structure, and lists the course\'s subjects by semester', function () {
    [, $owner] = s2Workspace();
    $course = s2Course($owner);
    $core = s2Subject($owner, $course);
    $elective = s2Subject($owner, $course, ['name' => 'Legal Maxims', 'code' => '', 'credits' => 15, 'semester' => 2, 'kind' => 'elective', 'elective_group' => 'Elective 1']);

    expect($core->code)->toBe('SMP601')->and($core->learning_hours)->toBe(150)->and($elective->code)->toBeNull()
        ->and(CurriculumWeek::query()->where('subject_id', $core->id)->orderBy('number')->pluck('number')->all())->toBe(range(1, 15))
        ->and(CurriculumStructureRow::query()->where('subject_id', $elective->id)->sole()->only('semester', 'elective_group'))->toBe(['semester' => 2, 'elective_group' => 'Elective 1']);

    s2Web()->actingAs($owner)->get("/curriculum/courses/{$course->id}")->assertInertia(fn (Assert $page) => $page
        ->where('subjects.0.id', $core->id)->where('subjects.0.semester', 1)->where('subjects.1.kind', 'elective')->where('subjects.1.elective_group', 'Elective 1'));
    expect(s2Web()->actingAs($owner)->get("/curriculum/courses/{$course->id}/subjects/export")->assertOk()->streamedContent())->toContain('Legal Maxims')->toContain('SMP601');
});

it('saves a subject\'s details, requisites and objectives from its own course only', function () {
    [, $owner] = s2Workspace();
    $course = s2Course($owner);
    $methods = s2Subject($owner, $course);
    $capstone = s2Subject($owner, $course, ['name' => 'Capstone Project', 'code' => 'SMP699', 'credits' => 15, 'semester' => 2, 'kind' => 'core']);
    s2Web()->actingAs($owner)->post("/curriculum/courses/{$course->id}/objectives", ['items' => [['text' => 'Conduct original research.']]]);
    $objective = DB::table('curriculum_objectives')->where('course_id', $course->id)->value('id');
    $elsewhere = s2Subject($owner, s2Course($owner, 'Another course'));

    $details = ['name' => 'Capstone Project', 'code' => 'SMP699', 'credits' => 15, 'learning_hours' => 150, 'contact_hours' => 54, 'kind' => 'core', 'semester' => 2,
        'synopsis' => 'މި މާއްދާއިން ދަރިވަރުން ދިރާސާއެއް ކުރާނެއެވެ.', 'delivery_modes' => ['face_to_face'], 'lecturer_requirement' => 'A master\'s degree and two years of teaching.',
        'prerequisites' => [$methods->id], 'objective_ids' => [$objective], 'vetters' => [['name' => 'Expert One', 'title' => 'Senior Lecturer'], ['name' => 'Expert Two', 'title' => 'Lecturer']],
        'mqa' => ['delivery_rationale' => 'Supervision suits research.', 'nonsense' => 'dropped']];
    s2Web()->actingAs($owner)->post("/curriculum/subjects/{$capstone->id}", $details)->assertSessionHasNoErrors();
    s2Web()->actingAs($owner)->post("/curriculum/subjects/{$capstone->id}", ['prerequisites' => [$elsewhere->id]] + $details)->assertSessionHasErrors('prerequisites');

    s2Web()->actingAs($owner)->get("/curriculum/subjects/{$capstone->id}")->assertOk()->assertInertia(fn (Assert $page) => $page->component('Curriculum/Subject')
        ->where('subject.contact_hours', 54)->where('subject.prerequisites', [$methods->id])->where('subject.objective_ids', [$objective])
        ->where('subject.vetters.1.name', 'Expert Two')->where('subject.mqa.delivery_rationale', 'Supervision suits research.')->missing('subject.mqa.nonsense')
        ->where('siblings', fn ($s) => collect($s)->pluck('id')->all() === [$methods->id])->where('show_mqa', false)->has('t.tab_weeks'));
});

it('saves outcomes, weeks, assessments and texts — outcomes chosen from the subject\'s own, never another\'s', function () {
    [, $owner] = s2Workspace();
    $course = s2Course($owner);
    $subject = s2Subject($owner, $course);
    $other = s2Subject($owner, $course, ['name' => 'Other', 'code' => 'SMP602', 'credits' => 15, 'kind' => 'core']);

    s2Web()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/outcomes", ['items' => [
        ['text' => 'Explain research paradigms.', 'domains' => ['knowledge', 'cognitive']],
        ['text' => 'أن يحلل الطالب المناهج البحثية.', 'domains' => ['practice', 'imaginary']],
    ]])->assertSessionHasErrors('items.1.domains.1');
    s2Web()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/outcomes", ['items' => [
        ['text' => 'Explain research paradigms.', 'domains' => ['knowledge', 'cognitive']],
        ['text' => 'أن يحلل الطالب المناهج البحثية.', 'domains' => ['practice']],
    ]])->assertSessionHasNoErrors();
    [$lo1, $lo2] = CurriculumOutcome::query()->where('subject_id', $subject->id)->orderBy('position')->pluck('id')->all();
    s2Web()->actingAs($owner)->post("/curriculum/subjects/{$other->id}/outcomes", ['items' => [['text' => 'Elsewhere.']]]);
    $foreign = CurriculumOutcome::query()->where('subject_id', $other->id)->value('id');

    $week = ['topic' => 'ތަޢާރަފު — Introduction', 'pedagogy' => 'Lecture (2hrs) / Tutorial (1hr)', 'credits' => 1, 'learning_hours' => 10, 'contact_hours' => 3, 'f2f_hours' => 2, 'sync_hours' => 1, 'async_hours' => 0,
        'subtopics' => ['Paradigms', '', 'Methods'], 'objectives' => ['Define a paradigm.'], 'readings' => [['text' => 'Sample, A. (2023). Methods.', 'pages' => '4-19']], 'outcome_ids' => [$lo1, $lo2]];
    s2Web()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/weeks/1", ['outcome_ids' => [$foreign]] + $week)->assertSessionHasErrors('outcome_ids');
    s2Web()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/weeks/1", $week)->assertSessionHasNoErrors();
    s2Web()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/weeks/16", $week)->assertNotFound();

    s2Web()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/assessments", ['items' => [
        ['task' => 'Quiz', 'length' => '1 hour', 'weight' => 20, 'due' => 'Week 6', 'aided' => 'unaided', 'details' => 'Short answers.', 'outcome_ids' => [$lo1]],
        ['task' => 'Final examination', 'length' => '2 hours', 'weight' => 80, 'due' => 'Exam week', 'aided' => 'unaided', 'outcome_ids' => [$lo1, $lo2]],
    ]])->assertSessionHasNoErrors();
    s2Web()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/assessments", ['items' => [['task' => 'Essay', 'outcome_ids' => [$foreign]]]])->assertSessionHasErrors('items.0.outcome_ids');
    s2Web()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/texts", ['items' => [
        ['kind' => 'core', 'author' => 'Sample, A.', 'title' => 'An Introduction to Methods', 'year' => 2023, 'publisher' => 'Sample Press'],
        ['kind' => 'supplementary', 'title' => 'ابن قدامة، المغني', 'edition_note' => 'latest edition'],
    ]])->assertSessionHasNoErrors();

    s2Web()->actingAs($owner)->get("/curriculum/subjects/{$subject->id}")->assertInertia(fn (Assert $page) => $page
        ->where('outcomes.1.number', 2)->where('outcomes.0.domains', ['knowledge', 'cognitive'])
        ->where('weeks.0.subtopics', ['Paradigms', 'Methods'])->where('weeks.0.readings.0.pages', '4-19')->where('weeks.0.outcome_ids', [$lo1, $lo2])
        ->where('totals.credits', 1)->where('totals.contact_hours', 3)
        ->where('assessments.1.outcome_ids', [$lo1, $lo2])->where('texts.1.edition_note', 'latest edition'));

    // Reordering keeps an outcome's id, so what covers it survives; removing one removes its links.
    s2Web()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/outcomes", ['items' => [['id' => $lo2, 'text' => 'أن يحلل الطالب المناهج البحثية.']]])->assertSessionHasNoErrors();
    expect(DB::table('curriculum_week_outcomes')->pluck('outcome_id')->all())->toBe([$lo2])
        ->and(DB::table('curriculum_assessment_outcomes')->pluck('outcome_id')->unique()->values()->all())->toBe([$lo2]);
});

it('keeps a reviewer to reading, and one workspace out of another\'s courses and subjects', function () {
    [, $owner, , $reviewer] = s2Workspace('Workspace A');
    $course = s2Course($owner);
    $subject = s2Subject($owner, $course);
    [, $ownerB] = s2Workspace('Workspace B');

    s2Web()->actingAs($reviewer)->get("/curriculum/subjects/{$subject->id}")->assertOk()->assertInertia(fn (Assert $page) => $page->where('can_edit', false));
    s2Web()->actingAs($reviewer)->post("/curriculum/subjects/{$subject->id}/weeks/1", ['topic' => 'Mine'])->assertForbidden();
    s2Web()->actingAs($reviewer)->post("/curriculum/subjects/{$subject->id}/delete")->assertForbidden();

    s2Web()->actingAs($ownerB)->get("/curriculum/courses/{$course->id}")->assertNotFound();
    s2Web()->actingAs($ownerB)->get("/curriculum/subjects/{$subject->id}")->assertNotFound();
    s2Web()->actingAs($ownerB)->post("/curriculum/subjects/{$subject->id}/weeks/1", ['topic' => 'Theirs'])->assertNotFound();
    s2Web()->actingAs($ownerB)->post("/curriculum/courses/{$course->id}/subjects", ['name' => 'Planted', 'credits' => 15, 'kind' => 'core'])->assertNotFound();
    expect(CurriculumWeek::query()->where('subject_id', $subject->id)->where('number', 1)->value('topic'))->toBeNull();

    s2Web()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/delete")->assertRedirect("/curriculum/courses/{$course->id}");
    expect(CurriculumSubject::query()->whereKey($subject->id)->exists())->toBeFalse()->and(CurriculumStructureRow::query()->count())->toBe(0);
});

it('speaks three languages on the course and subject screens', function () {
    foreach (['en', 'dv', 'ar'] as $locale) {
        foreach (['courses_title', 'tab_weeks', 'outcomes_covered', 'domain_autonomy', 'error_not_this_subject', 'qtype_masters'] as $key) {
            expect(trans("curriculum.{$key}", [], $locale))->not->toBe("curriculum.{$key}");
        }
    }
});
