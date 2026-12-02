<?php

namespace App\Support\Navigation;

/**
 * The workspaces: one per job a person may hold, each with its own home,
 * primary bar and *More* groups. The shell shows one workspace at a time
 * and a switcher for the others (the owner, 2026-09-27: "admin or super
 * admin can be a dean or supervisor or teacher, but their setting should be
 * seen when he changes to his specific role"; STATUS §5id, ADR-040).
 *
 * A workspace never grants access: every route still enforces its own gate
 * and `BuildNavigationAction` hides what the person could only be refused.
 * The workspace decides which home, which bar and which groups are shown —
 * the Institute's (the business: website, users, system, shops, the
 * library office), the School's (education: admissions, academics, the
 * office), a family's, a shop's.
 *
 * Order matters: a person who holds several lands on the first they hold,
 * and the switcher lists them in this order. Staff first, because running
 * the institute or the school is the job the person signed in to do (E7).
 *
 * A workspace's groups are its own, the way an EduPage account's drawer is
 * (docs/SIGN_IN_PLAN.md, ID1): the School's office groups, its teaching and
 * its communication; a household's Communication, Education, Evaluation
 * and Other; a shop, a writer's desk or the Bookstore office nothing of
 * the school's. Every workspace ends with the same Personal group (`me`).
 */
final class WorkspaceMap
{
    /** The workspace of a signed-in person who holds no other: their own account, *My account*. */
    public const ACCOUNT = 'account';

    /**
     * *My learning*: held by a login with learning of its own, not by a role
     * (`ResolveWorkspacesAction::learns`, docs/SIGN_IN_PLAN.md ID2a). Last, so
     * a parent who enrols lands on Family and switches to their own courses,
     * and a person with no other workspace lands here.
     */
    public const LEARNER = 'learner';

    /**
     * Akuru Curriculum (CURRICULUM_BUILD_SPEC): held by a person who belongs
     * to a curriculum workspace, not by a role
     * (`ResolveWorkspacesAction::writesCurriculum`). Its screens resolve the
     * workspace themselves (ADR-049).
     */
    public const CURRICULUM = 'curriculum';

    /** The groups a family and a pupil hold, in EduPage's order. */
    private const HOUSEHOLD = ['communication', 'education', 'evaluation', 'other', 'me'];

    /**
     * The account's own workspace (docs/SIGN_IN_PLAN.md ID2b): held by a
     * person who holds no other, and never listed in `all()` because no role
     * and no fact opens it — it is what is left. Its home is *My account*
     * inside the shell; its Education group is the courses they may enrol
     * in and the enrolments they made.
     */
    private const ACCOUNT_DEFINITION = ['roles' => [], 'groups' => ['education', 'me'], 'home' => 'account.home'];

    /**
     * @return array<string, array{roles: list<string>, groups: list<string>, home: string}>
     */
    public static function all(): array
    {
        return [
            // The Institute holds Admissions too since the navigation re-audit
            // (ADMIN_PANEL.md §8, STATUS §5nw): the website's course
            // registrations and their payments are the business's, and the
            // owner, running the Institute alone, "could not find enrolment".
            // The School keeps the group as well; the route gate decides who
            // may open it. Settings is a part of its own: every product's
            // settings screen in one place.
            'institute' => ['roles' => ['super_admin'], 'groups' => ['panel_website', 'panel_admissions', 'panel_money', 'panel_settings', 'panel_system', 'me'], 'home' => 'admin.index'],
            'school' => ['roles' => ['admin', 'headmaster', 'supervisor', 'teacher'], 'groups' => ['panel_admissions', 'school_year', 'people', 'day_loop', 'exams_group', 'catalog_group', 'teaching', 'finance_group', 'hr_group', 'library_group', 'communication', 'my_work', 'me'], 'home' => 'school.index'],
            'bookstore' => ['roles' => ['bookshop_manager'], 'groups' => ['me'], 'home' => 'admin.bookshop.index'],
            'family' => ['roles' => ['parent'], 'groups' => self::HOUSEHOLD, 'home' => 'portal.home'],
            'learn' => ['roles' => ['student'], 'groups' => self::HOUSEHOLD, 'home' => 'portal.home'],
            'vendor' => ['roles' => ['vendor'], 'groups' => ['me'], 'home' => 'vendor.index'],
            // COMMERCE_PARITY_PLAN P6b: Akuru's drivers — their deliveries, on the phone.
            'deliveries' => ['roles' => ['driver'], 'groups' => ['me'], 'home' => 'deliveries.index'],
            // LENDING_AND_USED_BOOKS_PLAN L4: a lender's own books and loans (My lending is a public page, D7).
            'lending' => ['roles' => ['lender'], 'groups' => ['me'], 'home' => 'public.lending.mine'],
            'writing' => ['roles' => ['writer', 'reviewer'], 'groups' => ['me'], 'home' => 'write.index'],
            'catalog' => ['roles' => ['course_creator'], 'groups' => ['catalog_group', 'me'], 'home' => 'catalog.courses.index'],
            self::CURRICULUM => ['roles' => [], 'groups' => ['curriculum_group', 'me'], 'home' => 'curriculum.home'],
            self::LEARNER => ['roles' => [], 'groups' => ['education', 'me'], 'home' => 'learn.dashboard'],
        ];
    }

    /**
     * @return array{roles: list<string>, groups: list<string>, home: string}
     */
    public static function definition(string $workspace): array
    {
        return self::all()[$workspace] ?? self::ACCOUNT_DEFINITION;
    }

    /**
     * Which primary bars (`NavigationMap::primary()` keys) a person's roles
     * contribute inside a workspace. Roles from another workspace add
     * nothing here: a super admin who is also a teacher gets the Institute
     * bar in the Institute and the teacher's bar in the School.
     *
     * @param  list<string>  $roles
     * @return list<string>
     */
    public static function barsFor(string $workspace, array $roles): array
    {
        $has = fn (string ...$wanted): bool => array_intersect($wanted, $roles) !== [];

        return match ($workspace) {
            'institute' => ['institute'],
            'school' => [
                ...($has('admin', 'headmaster', 'supervisor') ? ['admins'] : []),
                ...($has('teacher') ? ['teacher'] : []),
            ],
            'bookstore' => ['bookshop_manager'],
            'family' => ['parent'],
            'learn' => ['student'],
            'vendor' => ['vendor'],
            'deliveries' => ['driver'],
            'lending' => ['lender'],
            'writing' => [
                ...($has('writer') ? ['writer'] : []),
                ...($has('reviewer') ? ['reviewer'] : []),
            ],
            'catalog' => ['course_creator'],
            self::CURRICULUM => ['curriculum'],
            self::LEARNER => ['learner'],
            self::ACCOUNT => ['account'],
            default => [],
        };
    }

    /**
     * The groups a workspace's phone tab bar carries (ADMIN_PANEL.md §7 M7,
     * C15 slice 7). The shell draws Home, one tab per group named here and
     * Alerts, below `sm` only; a tab opens a sheet of that group's screens.
     * The Institute is the one workspace with a bar: Website, Shops,
     * Settings and System are the panel's map, and the owner runs it from
     * a phone (Admissions is one card on the home, not a tab — six tabs is
     * the most a 390 px phone carries). The School has thirteen groups, a
     * family's and a shop's menus are short — a bar would be either a
     * scroll or a repeat of the drawer, so they have none.
     *
     * @return list<string>
     */
    public static function tabsFor(string $workspace): array
    {
        return match ($workspace) {
            'institute' => ['panel_website', 'panel_money', 'panel_settings', 'panel_system'],
            default => [],
        };
    }

    /**
     * The home route of a person in a workspace. A teacher who runs nothing
     * else lands on their own day, not the school office; a reviewer who
     * does not write lands on the review queue.
     *
     * @param  list<string>  $roles
     */
    public static function homeFor(string $workspace, array $roles): string
    {
        $has = fn (string ...$wanted): bool => array_intersect($wanted, $roles) !== [];

        return match (true) {
            $workspace === 'school' && ! $has('admin', 'headmaster', 'supervisor') => 'portal.teacher',
            $workspace === 'writing' && ! $has('writer') => 'review.index',
            default => self::definition($workspace)['home'],
        };
    }
}
