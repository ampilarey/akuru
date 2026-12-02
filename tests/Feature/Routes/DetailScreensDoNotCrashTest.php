<?php

use App\Domains\Identity\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

/**
 * Detail screens — the pages that show one record — load without crashing.
 *
 * `StaffScreensDoNotCrashTest` and `PortalScreensDoNotCrashTest` between them
 * sweep every screen with no `{parameter}`. That leaves the pages that actually
 * display data, which are the ones most likely to fall over on a null relation,
 * and until this test nothing loaded a single one of them.
 *
 * **How a route gets swept — two ways, neither of them guessing.**
 *
 * 1. **Reflection.** The controller's signature says which model a parameter
 *    is: `ClassRoom $classRoom` names the table exactly.
 * 2. **A declared value** in `detailDeclaredParams()`, keyed by route URI, for
 *    controllers that take `int $course` and resolve through an Action so there
 *    is nothing to reflect.
 *
 * What is never done is inferring from the parameter's *name*. `{session}` is a
 * Hifz session on one route and an offering session on another; `{course}` is an
 * ordinary course on `catalog/courses/{course}/outline` and a **club** on
 * `academics/clubs/{club}`. A guard that guesses between those by name is a
 * guard that asserts nothing.
 *
 * **The rows come from the app's own seeders** (`DatabaseSeeder`, which
 * includes `PilotRehearsalSeeder`) wherever it provides them, so the sweep runs
 * against representative data rather than against rows invented to make it
 * pass. Where it provides none, a small builder below creates one.
 *
 * The assertion is the same narrow one as its siblings: **no 5xx**. 403, 404
 * and redirects are all allowed — a detail screen may legitimately refuse, and
 * one pointed at a row it cannot show should 404 rather than throw.
 *
 * **What that costs, stated plainly.** A screen whose row does not suit it
 * lands on its refusal branch, and then the sweep proves only that the route
 * does not throw — not that the page renders. (The research CMS's edit screen
 * was the live example until R2 retired it.) Rendering is what the
 * browser walk checks; this test is the floor beneath it, not a substitute.
 */

/**
 * Routes still out of reach, and why. Pinned rather than counted: if a new
 * detail route lands that cannot be resolved, this list stops matching and the
 * test fails, forcing the decision instead of silently skipping the screen.
 *
 * Every entry here is a screen with **no crash coverage**. The list is meant to
 * shrink, and it already has: `admin/public-site/courses/{course}` and
 * `announcements/{announcement}/edit` were on it, described as taking an int
 * parameter. That reason was wrong. Reflection found no binding because those
 * controllers had **no such method at all**, and both routes answered 500 to
 * anyone who reached them. They are gone now, along with three sibling write
 * routes, and `RoutesHaveControllerMethodsTest` keeps the whole class out.
 *
 * The lesson is worth keeping next to the list: an entry here says "not
 * covered", never "not broken". A plausible-sounding reason is the easiest
 * place for a live fault to hide.
 *
 * @return array<string, string> uri => reason
 */
function unresolvedDetailScreens(): array
{
    return [
        // Scalars: there is no row to point at, so nothing to build.
        // (The mushaf page screen was a second entry here. F5 moved it to
        // `quran/mushafs/{mushaf}/pages/{pageNumber}` and it is now declared in
        // `detailDeclaredParams()` with a real page row, so it is swept.)
        'payments/ref/{merchant_reference}/status' => 'string reference, not a row',

        // Family-facing detail screens are no longer listed here at all:
        // `detailScreens()` hands them to `FamilyDetailScreensDoNotCrashTest`,
        // which sweeps them as an enrolled student.

        // Swept elsewhere. These two are NOT uncovered — `AdminResourcePagesSmokeTest`
        // loads both against its own `HifzDemoSeeder` fixture. They are listed
        // here only because *this* test cannot build their rows, and the
        // distinction matters: the docblock above calls this list "screens with
        // no crash coverage", which for these two would simply be false.
        // (`substitutions/requests/{request}` was a third until this slice gave
        // it a row here, so it is now swept in both places.)
        // Not a screen at all: it streams a recording, and its second parameter
        // is a kind (submission|correction) rather than a row. Directly covered
        // by RecitationAudioTest, which loads both kinds as a teacher and as the
        // student, and pins the 403 and 404 paths.
        'recitations/{submission}/audio/{kind}' => 'covered by RecitationAudioTest (both kinds, both roles)',

        // Not a screen: the retired Blade student record's URL, kept as a
        // redirect to `people/students/{student}` for old bookmarks. It is a
        // closure, so reflection has no controller to read a model from.
        // `LegacyStudentScreensRetiredTest` loads it and pins where it lands.
        'students/{student}' => 'redirect to the React profile; covered by LegacyStudentScreensRetiredTest',

        // Not a screen: it streams a bank-transfer slip (private media) to the
        // shop with an order under that checkout. BookshopFulfilmentTest loads
        // it as that shop (200) and as another shop (404).
        'vendor/slips/{slip}' => 'streams a private slip file; covered by BookshopFulfilmentTest (own shop 200, other shop 404)',
        // B9: a writer applicant's identity document, served inline to the
        // office. WriterApplicationExtrasTest loads it as the office (200),
        // as the applicant (403) and for an application without one (404).
        'admin/library/applications/{application}/document' => 'streams a private identity document; covered by WriterApplicationExtrasTest',
        // COMMERCE_PARITY_PLAN P2: one side of an ID card, streamed to the office that owns its purpose.
        // COMMERCE_PARITY_PLAN P8c: one credit account's statement, streamed as CSV to the office.
        'admin/bookshop/credit/{account}/statement' => 'streams a credit statement CSV; covered by ShopCreditTest',
        // COMMERCE_PARITY_PLAN P7c: one Bookstore customer; the id is a user with an order, which the sweep's fixtures do not plant.
        'admin/bookshop/customers/{customer}' => 'a customer page; covered by ShopCustomersTest (200 for a customer, 404 for someone who never ordered)',
        'admin/identity-checks/{verification}/{side}' => 'streams a private identity card; covered by IdentityVerificationTest',
        // COMMERCE_PARITY_PLAN P6b: a delivery's proof photo, streamed to the office or the driver.
        'deliveries/{delivery}/proof' => 'streams a private delivery photo; covered by AkuruDeliveryTest',
        // BLOG_PLAN BL3b: streams the caller's own waiting banner or picture (private media); a 404 with none. Covered by BlogPageMediaTest.
        'my-blog/design/image/{kind}' => 'streams the blogger\'s own waiting blog-page image; covered by BlogPageMediaTest',
        // Not screens of their own: both render the public vendor page from
        // the storefront's draft, for a designer's or the office's iframe.
        // StorefrontSectionsTest loads the page preview as its shop and the
        // office preview as the office (200) and as a vendor (403).
        'vendor/storefront/pages/{page}/preview' => 'the public vendor page from a draft; covered by StorefrontSectionsTest',
        'admin/bookshop/storefronts/{vendor}/preview' => 'a slug, not a row; the public vendor page from a draft, for the office; covered by StorefrontSectionsTest',
        // B6: Akuru's commission tax invoice, one printable page for the shop
        // and one for the office. VendorMoneyTest loads both (own shop 200,
        // another shop's 404, office 200).
        'vendor/money/invoices/{invoice}' => 'a commission invoice for the printer; covered by VendorMoneyTest',
        'admin/bookshop/commission-invoices/{invoice}' => 'a commission invoice for the printer, office side; covered by VendorMoneyTest',
        'teachers/{teacher}' => 'redirect to the React staff profile; covered by LegacyTeacherScreensRetiredTest',
        'announcements/{announcement}' => 'redirect to the portal noticeboard; covered by AnnouncementsAdminTest',

        'quran-progress/{quran_progress}' => 'covered by AdminResourcePagesSmokeTest (quran-progress.show)',
        'quran-progress/{quran_progress}/edit' => 'covered by AdminResourcePagesSmokeTest (quran-progress.edit)',

        // Payments are left alone on purpose: the ledger is append-only
        // (rule 12) and a sweep has no business inventing rows in it.
        'payments/return/{payment}' => 'money path; a sweep does not invent ledger rows',
        'payments/status/{payment}' => 'money path',
        'payments/{payment}/receipt' => 'money path',
    ];
}

/**
 * The second way a route gets swept: a **declared** parameter value, for
 * controllers that take `int $course` and resolve through an Action rather than
 * type-hinting a model.
 *
 * Keyed by route URI, never by parameter name. `{session}` is a Hifz session on
 * one route and an offering session on another, and `{course}` is an ordinary
 * course on `catalog/courses/{course}/outline` but a **club** on
 * `academics/clubs/{club}` — clubs have no table of their own, they are
 * `courses` rows carrying `course_type = 'club'` (E17, rule 11). Declaring by
 * URI keeps each of those explicit instead of collapsing them into one guess.
 *
 * @return array<string, callable(array<string, int|string>): (array<string, int|string>|null)>
 */
function detailDeclaredParams(): array
{
    $course = fn (array $seeded): array => ['course' => $seeded['course']];

    return [
        'academics/clubs/{club}' => fn (array $s): array => ['club' => $s['club']],
        'academics/clubs/{club}/attendance-sheet' => fn (array $s): array => ['club' => $s['club']],
        'catalog/courses/{course}/outline' => $course,
        'catalog/courses/{course}/activities' => $course,
        'catalog/courses/{course}/assessments' => $course,
        'catalog/courses/{course}/rubrics' => $course,
        'catalog/offerings/{offering}/sessions' => fn (array $s): array => ['offering' => $s['offering']],
        // The only two-parameter route here, and the reason this map is keyed
        // by URI: `{session}` means an *offering* session on this route and a
        // Hifz session elsewhere.
        'catalog/offerings/{offering}/sessions/{session}/attendance' => fn (array $s): array => [
            'offering' => $s['offering'],
            'session' => $s['offering_session'],
        ],
        'catalog/player/{lesson}' => fn (array $s): array => ['lesson' => $s['lesson']],
        'admin/public-site/news/{post}' => fn (array $s): array => ['post' => $s['news_post']],
        'admin/public-site/news/{post}/edit' => fn (array $s): array => ['post' => $s['news_post']],
        // Mushaf page mapping (F5). `{pageNumber}` is a scalar the route looks
        // up against the mushaf, so reflection cannot resolve it and the pair
        // has to be declared together.
        // Akuru Curriculum S2: a course and a subject, built through the real Actions below.
        'curriculum/courses/{course}' => fn (array $s): array => ['course' => $s['curriculum_course']],
        'curriculum/courses/{course}/subjects/export' => fn (array $s): array => ['course' => $s['curriculum_course']],
        'curriculum/subjects/{subject}' => fn (array $s): array => ['subject' => $s['curriculum_subject']],
        'curriculum/documents/{document}' => fn (array $s): array => ['document' => $s['curriculum_document']],
        'curriculum/imports/{import}' => fn (array $s): array => ['import' => $s['curriculum_import']],
        'curriculum/assist/runs/{run}' => fn (array $s): array => ['run' => $s['curriculum_assistant_run']],
        'quran/mushafs/{mushaf}/pages/{pageNumber}' => fn (array $s): array => [
            'mushaf' => $s['mushaf'],
            'pageNumber' => $s['mushaf_page'],
        ],
    ];
}

/**
 * The rows those declared routes point at. Built once per test run.
 *
 * `DatabaseSeeder` provides ten courses but **no** offerings, modules, lessons
 * or clubs, and every seeded course is `course_type = 'general'` — checked
 * rather than assumed, after an earlier count of mine read the walk database by
 * mistake and made them look present.
 *
 * @return array<string, int|string>
 */
function detailSeededIds(): array
{
    $courseClass = \App\Domains\Courses\Models\Course::class;
    $course = $courseClass::query()->firstOrFail();

    $club = $courseClass::query()->create([
        'course_category_id' => $course->course_category_id,
        'title' => 'Chess club',
        'slug' => 'chess-club-'.Str::random(6),
        'short_desc' => 'Thursdays after school.',
        'body' => 'Open to Grade 4 and up.',
        'cover_image' => '',
        'workflow_status' => 'published',
        'course_type' => 'club',
        'status' => 'open',
    ]);

    $offering = \Illuminate\Support\Facades\DB::table('course_offerings')->insertGetId([
        'course_id' => $course->id,
        'title' => 'Term 1 offering',
        'slug' => 'term-1-offering-'.Str::random(6),
        'delivery_mode' => 'self_learning',
        'status' => 'open',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // The offering's own session. `session_type` is a backed enum
    // (`SessionType`) and is read from it rather than guessed, for the reason
    // the activity fixture learned the hard way: an invented value inserts
    // cleanly and throws only when the model casts it back.
    $offeringSessionId = \Illuminate\Support\Facades\DB::table('course_offering_sessions')->insertGetId([
        'course_offering_id' => $offering,
        'title' => 'Session one',
        'session_type' => 'face_to_face',
        'starts_at' => now()->addDay(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $moduleId = \Illuminate\Support\Facades\DB::table('course_modules')->insertGetId([
        'course_id' => $course->id,
        'title' => 'Module one',
        'position' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $lessonId = \Illuminate\Support\Facades\DB::table('lessons')->insertGetId([
        'course_id' => $course->id,
        'course_module_id' => $moduleId,
        'title' => 'Lesson one',
        'slug' => 'lesson-one-'.Str::random(6),
        'position' => 1,
        'status' => 'published',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // A lesson without a published revision is a 404 on the player by design
    // (`ResolvePublishedLessonAction` returns null and the controller aborts).
    // The sweep would still "pass" on that 404 while proving only that the
    // route does not throw — so the revision is built, and the player renders.
    $revisionId = \Illuminate\Support\Facades\DB::table('lesson_revisions')->insertGetId([
        'lesson_id' => $lessonId,
        'revision_number' => 1,
        'snapshot_json' => json_encode([
            'title' => 'Lesson one',
            'blocks' => [],
        ]),
        'published_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    \Illuminate\Support\Facades\DB::table('lessons')
        ->where('id', $lessonId)
        ->update(['current_revision_id' => $revisionId]);

    // `HifzDemoSeeder` builds a mushaf and an ayah but no `quran_pages` row, so
    // the page screen would answer 404 — and a sweep that passes on a 404 has
    // proved only that the route did not throw.
    $mushaf = \App\Domains\Courses\Components\Quran\Models\QuranMushaf::query()->first();
    if ($mushaf !== null) {
        \App\Domains\Courses\Components\Quran\Models\QuranPage::query()->firstOrCreate(
            ['quran_mushaf_id' => $mushaf->id, 'page_number' => 1],
            ['pdf_page_number' => 1],
        );
    }

    // Akuru Curriculum: a workspace with one course and one subject, made the way the screens make them.
    $curriculumOwner = (int) User::query()->value('id');
    $workspace = \App\Domains\Curriculum\Models\CurriculumWorkspace::query()->create(['name' => 'Sweep workspace', 'slug' => 'sweep-'.Str::random(6), 'owner_user_id' => $curriculumOwner]);
    \App\Domains\Curriculum\Models\CurriculumMember::query()->create(['workspace_id' => $workspace->id, 'user_id' => $curriculumOwner, 'role' => 'owner']);
    $curriculumScope = new \App\Domains\Curriculum\DTOs\CurriculumScope((int) $workspace->id, $curriculumOwner, \App\Domains\Curriculum\Enums\MemberRole::Owner, 'Sweep workspace', (string) $workspace->slug);
    $curriculumCourse = app(\App\Domains\Curriculum\Actions\Workspace\CourseRecordsAction::class)->create($curriculumScope, ['title' => 'Sweep course']);
    $curriculumSubject = app(\App\Domains\Curriculum\Actions\Workspace\SubjectRecordsAction::class)->create($curriculumScope, (int) $curriculumCourse->id, ['name' => 'Sweep subject', 'credits' => 15]);

    return [
        'curriculum_course' => (int) $curriculumCourse->id,
        'curriculum_subject' => (int) $curriculumSubject->id,
        // S9: an assistant call the writing help waits on.
        'curriculum_assistant_run' => (int) \App\Domains\Curriculum\Models\CurriculumAssistantRun::query()->create(['workspace_id' => $workspace->id, 'user_id' => $curriculumOwner, 'feature' => 'check', 'provider' => 'none', 'status' => 'queued'])->id,
        // S8: an import still being read — its review page says so.
        'curriculum_import' => (int) \App\Domains\Curriculum\Models\CurriculumImport::query()->create(['workspace_id' => $workspace->id, 'course_id' => $curriculumCourse->id, 'path' => 'curriculum/sweep.docx', 'original_name' => 'sweep.docx', 'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'status' => 'queued'])->id,
        // A document row whose file is not on this disk: the download answers 404, never a 500.
        'curriculum_document' => (int) \App\Domains\Curriculum\Models\CurriculumDocument::query()->create(['workspace_id' => $workspace->id, 'course_id' => $curriculumCourse->id, 'subject_id' => $curriculumSubject->id, 'type' => 'D1', 'format' => 'docx', 'path' => 'curriculum/sweep-missing.docx'])->id,
        'course' => (int) $course->id,
        'club' => (int) $club->id,
        'offering' => (int) $offering,
        'lesson' => (int) $lessonId,
        'offering_session' => (int) $offeringSessionId,
        'mushaf' => (int) ($mushaf?->id ?? 0),
        'mushaf_page' => 1,
        // R4: the news editor's preview and edit screens take a news post's id.
        'news_post' => (int) \App\Domains\Website\Models\Post::query()->create([
            'type' => 'news', 'title' => 'Sweep news', 'slug' => 'sweep-news-'.Str::random(6), 'summary' => 'A summary.',
            'body' => '<p>Body.</p>', 'is_published' => true, 'published_at' => now()->subDay(),
            'author_id' => User::query()->value('id'),
        ])->id,
    ];
}

/**
 * One row per model the sweep needs, preferring what the seeders already
 * produced. Only the cheap ones are built here; the rest are named in
 * `unresolvedDetailScreens()` rather than half-built.
 */
function detailFixtureRow(string $class, User $actor): ?Model
{
    $existing = $class::query()->first();

    if ($existing !== null) {
        return $existing;
    }

    return match (class_basename($class)) {
        'Announcement' => makeNotice(),
        'LessonLog' => makeLessonLog(),
        'DailyContent' => w23Published(),
        'BookTitle' => $class::query()->create(['title' => 'A Borrowed Book']),
        // The attachment route resolves the note; without a stored file it
        // answers 404, which is the guard working, not the screen failing.
        'AbsenceNote' => $class::query()->create([
            'student_id' => makeStudent(['first_name' => 'Sweep', 'last_name' => 'Note'])->id,
            'created_by' => $actor->id,
            'date' => now()->toDateString(),
            'reason' => 'Sweep fixture.',
            'type' => 'illness',
            'status' => 'submitted',
            'affects_attendance' => true,
        ]),
        'Instructor' => $class::query()->create(['name' => 'Walk Instructor', 'slug' => 'walk-instructor']),
        'Event' => $class::query()->create([
            'title' => 'Sports day',
            'slug' => 'sports-day-'.Str::random(6),
            'description' => 'On the field.',
            'location' => 'Main field',
            'start_date' => now()->addWeek(),
            'end_date' => now()->addWeek()->addHours(3),
        ]),
        'Form' => $class::query()->create([
            'created_by' => $actor->id,
            'title' => 'Trip consent',
            'fields' => [],
        ]),
        'Post' => $class::query()->create([
            'title' => 'A research note',
            'slug' => 'a-research-note-'.Str::random(6),
            'summary' => 'Short summary.',
            'body' => 'Body text.',
            'author_id' => $actor->id,
        ]),
        // The supporting-document route resolves the request; with nothing
        // attached it answers 404, which is the guard working (as for the
        // absence note above). LeaveDocumentRequirementTest covers the file.
        'SchoolRequest' => $class::query()->create([
            'type' => 'staff_leave',
            'requester_id' => $actor->id,
            'reason' => 'Sweep fixture.',
            'status' => 'pending',
            'payload' => [],
        ]),

        // Every enum value below was read out of its enum class rather than
        // guessed. An invented one inserts cleanly and then throws a ValueError
        // when the model *casts it back*, which surfaces as a 500 on the screen
        // — the trap that cost a debugging round on the family fixtures.
        'Exam' => (function () use ($class) {
            $year = makeYear(['name' => 'Exam year '.Str::random(4), 'is_current' => false]);

            return $class::query()->create([
                'academic_year_id' => $year->id,
                'term_id' => makeTerm($year)->id,
                'class_id' => makeClass($year, 'Exam class '.Str::random(4))->id,
                'subject_id' => makeSubject()->id,
                // `DatabaseSeeder` already provides six exam types.
                'exam_type_id' => \Illuminate\Support\Facades\DB::table('exam_types')->value('id'),
                'name' => 'Term test',
                'status' => 'scheduled',
            ]);
        })(),

        'CourseEnrollment' => (function () use ($class) {
            $course = \App\Domains\Courses\Models\Course::query()->firstOrFail();

            return $class::query()->create([
                'unified_student_id' => makeStudent(['first_name' => 'Enrolled', 'last_name' => 'Child'])->id,
                'course_id' => $course->id,
                'status' => 'active',
            ]);
        })(),

        'TeacherAbsence' => $class::query()->create([
            'teacher_id' => makeTeacherRow()->id,
            'from_date' => now()->toDateString(),
            'to_date' => now()->addDay()->toDateString(),
            'reason' => 'Medical leave',
            'created_by' => $actor->id,
        ]),

        'SubstitutionRequest' => (function () use ($class) {
            $year = makeYear(['name' => 'Sub year '.Str::random(4), 'is_current' => false]);

            return $class::query()->create([
                'date' => now()->toDateString(),
                'absent_teacher_id' => makeTeacherRow()->id,
                'subject_id' => makeSubject()->id,
                'classroom_id' => makeClass($year, 'Sub class '.Str::random(4))->id,
                'period_id' => makePeriodRow()->id,
            ]);
        })(),

        'PrayerRecipientGroup' => $class::query()->create([
            'name_en' => 'Friday reminders',
            'created_by' => $actor->id,
        ]),

        'PrayerBroadcast' => (function () use ($class, $actor) {
            // `island_id` points at `prayer_islands`, not `islands`.
            $island = \Illuminate\Support\Facades\DB::table('prayer_islands')->value('id')
                ?? (seedPrayerTimesFixture() ? \Illuminate\Support\Facades\DB::table('prayer_islands')->value('id') : null);

            return $island === null ? null : $class::query()->create([
                'mode' => 'daily',
                'island_id' => $island,
                'created_by' => $actor->id,
            ]);
        })(),

        default => null,
    };
}

it('loads every resolvable detail screen without a server error', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(\Database\Seeders\DatabaseSeeder::class);

    // `DatabaseSeeder` does not run `SurahSeeder`, so `surahs` is empty on a
    // fresh install — recorded in STATUS as a seeding gap, and it matters here
    // because the Hifz demo builds a mushaf against that dataset.
    $this->seed(\Database\Seeders\SurahSeeder::class);

    // Eight Hifz detail screens — four programme pages, two mushaf pages, a
    // session and a session record — were pinned for want of rows. The app's
    // own demo seeder builds exactly those, so they are swept against the
    // project's fixture rather than against rows invented here.
    $this->seed(\Database\Seeders\HifzDemoSeeder::class);

    $role = Role::findOrCreate('super_admin', 'web');
    $role->givePermissionTo(Permission::all());

    $actor = User::factory()->create(['name' => 'Detail Sweeper']);
    $actor->assignRole('super_admin');

    $byUri = [];
    foreach (RouteFacade::getRoutes() as $route) {
        if (in_array('GET', $route->methods(), true)) {
            $byUri[$route->uri()][] = $route;
        }
    }

    $crashed = [];
    $swept = [];
    $unresolved = [];

    $seededIds = detailSeededIds();
    $declared = detailDeclaredParams();

    foreach (detailScreens() as [$name, $uri, $params]) {
        $route = null;
        foreach ($byUri[$uri] ?? [] as $candidate) {
            if (($candidate->getName() ?? '') === $name) {
                $route = $candidate;
            }
        }
        $route ??= ($byUri[$uri][0] ?? null);

        if ($route === null) {
            continue;
        }

        // A declared value wins over reflection: these routes have no model to
        // reflect, which is the whole reason they are declared.
        if (array_key_exists($uri, $declared)) {
            $values = $declared[$uri]($seededIds);
            $path = $uri;

            foreach ($values as $param => $value) {
                $path = str_replace('{'.$param.'}', (string) $value, $path);
            }

            $swept[] = $uri;

            try {
                $response = $this->withoutLocalizationMiddleware()
                    ->actingAs($actor->fresh())
                    ->get('/'.$path);

                if ($response->getStatusCode() >= 500) {
                    $crashed[] = sprintf('%s (%s) → %d', $path, $name, $response->getStatusCode());
                }
            } catch (Throwable $e) {
                $crashed[] = sprintf('%s (%s) threw %s: %s', $path, $name, $e::class, $e->getMessage());
            }

            continue;
        }

        $bindings = routeModelBindings($route);
        $path = $uri;
        $resolved = true;

        foreach ($params as $param) {
            $class = $bindings[$param] ?? null;
            $row = $class === null ? null : detailFixtureRow($class, $actor);

            if ($row === null) {
                $resolved = false;

                break;
            }

            $path = str_replace('{'.$param.'}', (string) $row->getRouteKey(), $path);
        }

        if (! $resolved) {
            $unresolved[$uri] = true;

            continue;
        }

        $swept[] = $uri;

        try {
            $response = $this->withoutLocalizationMiddleware()
                ->actingAs($actor->fresh())
                ->get('/'.$path);

            if ($response->getStatusCode() >= 500) {
                $crashed[] = sprintf('%s (%s) → %d', $path, $name, $response->getStatusCode());
            }
        } catch (Throwable $e) {
            $crashed[] = sprintf('%s (%s) threw %s: %s', $path, $name, $e::class, $e->getMessage());
        }
    }

    // The gap is pinned, not counted. A new unresolvable detail route fails
    // here rather than slipping through unswept.
    $stillUnresolved = array_keys($unresolved);
    sort($stillUnresolved);
    $declared = array_keys(unresolvedDetailScreens());
    sort($declared);

    expect($stillUnresolved)->toBe(
        $declared,
        "The set of unsweepable detail screens changed.\nAdd the new one to\n"
        ."unresolvedDetailScreens() with its reason, or — better — give it a row\n"
        ."in detailFixtureRow() so it is actually swept.\n"
    );

    // If this collapses, the resolution above silently stopped working and the
    // test is loading nothing.
    expect(count($swept))->toBeGreaterThan(15);

    expect($crashed)->toBeEmpty(
        count($crashed)." detail screen(s) return a server error:\n".implode("\n", $crashed)
    );
});
