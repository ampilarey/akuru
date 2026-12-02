<?php

use App\Domains\Curriculum\Actions\Workspace\VersionsAction;
use App\Domains\Curriculum\Models\CurriculumCourse;
use App\Domains\Curriculum\Models\CurriculumCourseVersion;
use App\Domains\Curriculum\Models\CurriculumDocument;
use App\Domains\Curriculum\Models\CurriculumMember;
use App\Domains\Curriculum\Models\CurriculumReview;
use App\Domains\Curriculum\Models\CurriculumRoundSubject;
use App\Domains\Curriculum\Models\CurriculumStructureRow;
use App\Domains\Curriculum\Models\CurriculumSubject;
use App\Domains\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Akuru Curriculum S6 (CURRICULUM_BUILD_SPEC §7, §10, §12): versions with
 * Annex 1, the course's stage, review comments with replies and status, and
 * revision rounds with an outstanding list. Done when a revised course
 * prints its annex from two versions and a comment can be answered and
 * closed.
 */
uses(RefreshDatabase::class);

/** Every paragraph's text of a stored .docx. */
function s6Texts(string $bytes): array
{
    $path = tempnam(sys_get_temp_dir(), 's6');
    file_put_contents($path, $bytes);
    $zip = new ZipArchive;
    $zip->open($path);
    $xml = (string) $zip->getFromName('word/document.xml');
    $zip->close();
    @unlink($path);
    preg_match_all('#<w:p[ >].*?</w:p>#s', $xml, $paragraphs);

    return array_map(fn ($p) => html_entity_decode(strip_tags(preg_replace('#<w:t[^>]*>#', '', $p)), ENT_QUOTES | ENT_XML1), $paragraphs[0]);
}

it('prints Annex 1 from two versions: renamed, unchanged, new and removed subjects, each with its rationale', function () {
    Storage::fake('local');
    [$workspace, $owner] = curWorkspace();
    $course = curCourse($owner);
    CurriculumCourse::query()->whereKey($course->id)->update(['qualification_type' => 'certificate_3']);
    $a = curCleanSubject($owner, $course, ['name' => 'Foundations', 'code' => 'SYN701']);
    $b = curCleanSubject($owner, $course, ['name' => 'Old methods', 'code' => 'SYN702']);
    curCleanSubject($owner, $course, ['name' => 'Kept as it was', 'code' => 'SYN703']);
    expect(app(VersionsAction::class)->annex(curScope($workspace, $owner), $course->id))->toBeNull();

    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/versions", ['label' => '2027 revision', 'note' => 'After the MQA review.'])->assertSessionHasNoErrors();
    expect(CurriculumCourseVersion::query()->where('course_id', $course->id)->orderBy('number')->pluck('is_current', 'number')->all())->toBe([1 => false, 2 => true])
        ->and(CurriculumStructureRow::query()->whereHas('version', fn ($q) => $q->where('number', 1))->whereNull('snapshot')->count())->toBe(0);

    // Revise: rename one, remove one, add one.
    CurriculumSubject::query()->whereKey($a->id)->update(['name' => 'Foundations of research']);
    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$b->id}/delete")->assertRedirect();
    $d = curCleanSubject($owner, $course, ['name' => 'New methods', 'code' => 'SYN704']);
    $row = CurriculumStructureRow::query()->whereHas('version', fn ($q) => $q->where('is_current', true))->where('subject_id', $d->id)->firstOrFail();
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/versions/notes", ['notes' => [$row->id => 'Added to meet the sector\'s needs.']])->assertSessionHasNoErrors();

    $annex = app(VersionsAction::class)->annex(curScope($workspace, $owner), $course->id);
    $rows = collect($annex['sections'][0]['rows'])->keyBy(fn ($r) => ($r['new'] ?? $r['old'])['code']);
    expect($annex['old'])->toBe(1)->and($annex['new'])->toBe(2)->and($annex['sections'][0]['title'])->toBe('Semester 1')
        ->and($rows['SYN701']['changes'])->toBe('Yes: name')->and($rows['SYN701']['old']['name'])->toBe('Foundations')
        ->and($rows['SYN703']['changes'])->toBe('No')
        ->and($rows['SYN704']['changes'])->toBe('New')->and($rows['SYN704']['note'])->toBe('Added to meet the sector\'s needs.')
        ->and($rows['SYN702']['changes'])->toBe('Removed')->and($rows['SYN702']['new'])->toBeNull();

    // The course document prints it, in a landscape section of its own.
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/documents", ['format' => 'docx'])->assertSessionHasNoErrors();
    $texts = s6Texts(Storage::disk('local')->get(CurriculumDocument::query()->sole()->path));
    $from = array_search('Annex 1', $texts, true);
    expect($from)->not->toBeFalse();
    $annexTexts = array_slice($texts, $from);
    expect($annexTexts)->toContain('Existing course', 'Revised course', 'Any changes?', 'Rationale and justification', 'Semester 1', 'Yes: name', 'New', 'Removed', 'No', 'Foundations', 'Foundations of research', 'Added to meet the sector\'s needs.');
});

it('keeps a new course\'s document without an annex', function () {
    Storage::fake('local');
    [, $owner] = curWorkspace();
    $course = curCourse($owner);
    CurriculumCourse::query()->whereKey($course->id)->update(['qualification_type' => 'certificate_1']);
    curCleanSubject($owner, $course);

    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/documents", ['format' => 'docx'])->assertSessionHasNoErrors();
    expect(s6Texts(Storage::disk('local')->get(CurriculumDocument::query()->sole()->path)))->not->toContain('Annex 1');
    curWeb()->actingAs($owner)->get("/curriculum/courses/{$course->id}")->assertInertia(fn (Assert $page) => $page->has('work.versions.versions', 1)->where('work.versions.stage', 'drafting'));
});

it('lets any member record a comment, and the owner answer it, close it and open it again', function () {
    [$workspace, $owner] = curWorkspace();
    $reviewer = User::factory()->create();
    CurriculumMember::query()->create(['workspace_id' => $workspace->id, 'user_id' => $reviewer->id, 'role' => 'reviewer']);
    $course = curCourse($owner);
    $subject = curCleanSubject($owner, $course);
    $elsewhere = curCleanSubject($owner, curCourse($owner), ['code' => 'OTH701']);

    curWeb()->actingAs($reviewer)->post("/curriculum/courses/{$course->id}/reviews", ['body' => 'coc', 'comment' => 'ނަތީޖާތައް ބްލޫމްގެ ފިޔަވަޅުތަކާ ގުޅުވާ.', 'subject_id' => $subject->id])->assertSessionHasNoErrors();
    curWeb()->actingAs($reviewer)->post("/curriculum/courses/{$course->id}/reviews", ['body' => 'mqa', 'comment' => 'Wrong course.', 'subject_id' => $elsewhere->id])->assertNotFound();
    curWeb()->actingAs($reviewer)->post("/curriculum/courses/{$course->id}/reviews", ['body' => 'nobody', 'comment' => 'x'])->assertSessionHasErrors('body');
    $review = CurriculumReview::query()->sole();
    expect($review->status->value)->toBe('open')->and($review->body->value)->toBe('coc');

    curWeb()->actingAs($reviewer)->post("/curriculum/reviews/{$review->id}/reply", ['reply' => 'Mine.'])->assertForbidden();
    curWeb()->actingAs($owner)->post("/curriculum/reviews/{$review->id}/reply", ['reply' => 'Outcomes now start with measurable verbs.'])->assertSessionHasNoErrors();
    expect($review->fresh()->status->value)->toBe('answered');
    curWeb()->actingAs($owner)->post("/curriculum/reviews/{$review->id}/status", ['closed' => true])->assertSessionHasNoErrors();
    expect($review->fresh()->status->value)->toBe('closed')->and($review->fresh()->closed_at)->not->toBeNull();
    curWeb()->actingAs($owner)->post("/curriculum/reviews/{$review->id}/status", ['closed' => false])->assertSessionHasNoErrors();
    expect($review->fresh()->status->value)->toBe('answered');

    curWeb()->actingAs($reviewer)->get("/curriculum/courses/{$course->id}")->assertInertia(fn (Assert $page) => $page
        ->where('work.reviews.0.subject', 'SYN701 ތަޙުޤީޤުގެ އުސޫލު')->where('work.reviews.0.reply', 'Outcomes now start with measurable verbs.')->where('work.bodies', ['faculty', 'coc', 'mqa']));
    $csv = curWeb()->actingAs($reviewer)->get("/curriculum/courses/{$course->id}/reviews/export")->assertOk()->streamedContent();
    expect($csv)->toContain('ނަތީޖާތައް ބްލޫމްގެ')->toContain('answered');

    [, $stranger] = curWorkspace();
    curWeb()->actingAs($stranger)->post("/curriculum/reviews/{$review->id}/reply", ['reply' => 'x'])->assertNotFound();
});

it('runs a revision round: assigned subjects, the outstanding list on the assignee\'s home, done by the assignee only', function () {
    [$workspace, $owner] = curWorkspace();
    $reviewer = User::factory()->create();
    CurriculumMember::query()->create(['workspace_id' => $workspace->id, 'user_id' => $reviewer->id, 'role' => 'reviewer']);
    $course = curCourse($owner);
    $a = curCleanSubject($owner, $course, ['code' => 'SYN701']);
    $b = curCleanSubject($owner, $course, ['code' => 'SYN702']);
    $outsider = User::factory()->create();

    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/rounds", ['title' => 'After the committee', 'due_on' => now()->subDay()->toDateString(), 'assignees' => [$a->id => $outsider->id]])->assertSessionHasErrors('assignees');
    curWeb()->actingAs($reviewer)->post("/curriculum/courses/{$course->id}/rounds", ['title' => 'x', 'assignees' => [$a->id => $reviewer->id]])->assertForbidden();
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/rounds", ['title' => 'After the committee', 'due_on' => now()->subDay()->toDateString(), 'assignees' => [$a->id => $reviewer->id, $b->id => null]])->assertSessionHasNoErrors();

    curWeb()->actingAs($reviewer)->get('/curriculum')->assertInertia(fn (Assert $page) => $page
        ->has('outstanding', 1)->where('outstanding.0.subject_id', $a->id)->where('outstanding.0.overdue', true)->where('outstanding.0.round', 'After the committee'));
    curWeb()->actingAs($owner)->get("/curriculum/courses/{$course->id}")->assertInertia(fn (Assert $page) => $page
        ->where('work.rounds.0.overdue', true)->has('work.rounds.0.items', 2)->has('work.members', 3));

    $mine = CurriculumRoundSubject::query()->where('subject_id', $a->id)->sole();
    $other = CurriculumRoundSubject::query()->where('subject_id', $b->id)->sole();
    curWeb()->actingAs($reviewer)->post("/curriculum/rounds/items/{$other->id}/done", ['done' => true])->assertForbidden();
    curWeb()->actingAs($reviewer)->post("/curriculum/rounds/items/{$mine->id}/done", ['done' => true])->assertSessionHasNoErrors();
    expect($mine->fresh()->done_at)->not->toBeNull();
    curWeb()->actingAs($reviewer)->get('/curriculum')->assertInertia(fn (Assert $page) => $page->where('outstanding', []));
});

it('sets the course\'s stage and accreditation dates, for the owner and editors only', function () {
    [$workspace, $owner, $editor] = curWorkspace();
    $reviewer = User::factory()->create();
    CurriculumMember::query()->create(['workspace_id' => $workspace->id, 'user_id' => $reviewer->id, 'role' => 'reviewer']);
    $course = curCourse($owner);

    curWeb()->actingAs($editor)->post("/curriculum/courses/{$course->id}/stage", ['stage' => 'accredited', 'accredited_on' => '2027-01-10', 'accreditation_ends_on' => '2026-01-10'])->assertSessionHasErrors('accreditation_ends_on');
    curWeb()->actingAs($reviewer)->post("/curriculum/courses/{$course->id}/stage", ['stage' => 'coc'])->assertForbidden();
    curWeb()->actingAs($editor)->post("/curriculum/courses/{$course->id}/stage", ['stage' => 'accredited', 'accredited_on' => '2027-01-10', 'accreditation_ends_on' => '2032-01-09'])->assertSessionHasNoErrors();
    $saved = CurriculumCourse::query()->find($course->id);
    expect($saved->stage->value)->toBe('accredited')->and($saved->accreditation_ends_on->format('Y-m-d'))->toBe('2032-01-09');
});

it('speaks three languages on versions, reviews and rounds', function () {
    foreach (['en', 'dv', 'ar'] as $locale) {
        foreach (['tab_versions', 'tab_reviews', 'version_start', 'review_add', 'review_close', 'body_coc', 'round_create', 'outstanding_title', 'round_overdue'] as $key) {
            expect(trans("curriculum.{$key}", [], $locale))->not->toBe("curriculum.{$key}");
        }
    }
});
