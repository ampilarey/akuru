<?php

namespace App\Support\Navigation;

/**
 * Where every Inertia screen lives in the shell's navigation.
 *
 * The map is grouped **by role and by frequency** (docs/APPSHELL_NAV_IA.md):
 * the handful of destinations a role uses in its first week of term sit in
 * the always-visible primary bar; everything else is one labelled group in
 * the *More* menu. Nothing here decides who may open a page — every route
 * still enforces its own gate. `BuildNavigationAction` reads that gate off
 * the route and hides links the person could only be refused; the `roles`
 * hint below is for the pages that are `auth`-only (the portal, learning,
 * teaching), where the route cannot say which kind of person the page is for.
 *
 * Labels are keys in `lang/nav.php`; the English text beside each is the
 * fallback and what the tests read.
 */
final class NavigationMap
{
    public const ADMINS = ['super_admin', 'admin', 'headmaster', 'supervisor'];

    public const STAFF = ['super_admin', 'admin', 'headmaster', 'supervisor', 'teacher'];

    public const FAMILY = ['parent', 'student'];

    /**
     * The primary bar per role. A person with several roles gets the union,
     * in this order, without repeats.
     *
     * @return array<string, list<array{key: string, href: string, can?: list<string>}>>
     */
    public static function primary(): array
    {
        $fills = ['registers.fill', 'registers.manage'];

        return [
            'admins' => [
                ['key' => 'today', 'href' => '/academics/registers/today', 'can' => $fills],
                ['key' => 'years', 'href' => '/academics/years'],
                ['key' => 'students', 'href' => '/people/students'],
                ['key' => 'exams', 'href' => '/exams/schedule'],
                ['key' => 'gradebook', 'href' => '/exams/gradebook', 'can' => ['exams.manage', 'exams.enter-any']],
                ['key' => 'invoices', 'href' => '/finance/invoices'],
            ],
            'teacher' => [
                ['key' => 'my_day', 'href' => '/portal/teacher', 'can' => $fills],
                ['key' => 'today', 'href' => '/academics/registers/today', 'can' => $fills],
                ['key' => 'registers', 'href' => '/academics/registers', 'can' => ['registers.manage']],
                ['key' => 'review_notes', 'href' => '/academics/absence-notes', 'can' => ['manage_attendance']],
                ['key' => 'teach', 'href' => '/teach/schedule'],
                // C16 slice N6: the review queue of the courses assigned to them.
                ['key' => 'reviews', 'href' => '/catalog/reviews', 'can' => ['courses.review']],
                ['key' => 'check_in', 'href' => '/portal/staff-check-in'],
            ],
            'parent' => [
                ['key' => 'children', 'href' => '/portal/children'],
                ['key' => 'fees', 'href' => '/portal/invoices'],
                ['key' => 'results', 'href' => '/portal/exams'],
                ['key' => 'absence_notes', 'href' => '/portal/absence-notes'],
                ['key' => 'school_calendar', 'href' => '/portal/holidays'],
            ],
            'student' => [
                ['key' => 'learn', 'href' => '/learn'],
                ['key' => 'schedule', 'href' => '/learn/schedule'],
                ['key' => 'homework', 'href' => '/portal/homework'],
                ['key' => 'my_attendance', 'href' => '/portal/attendance'],
                ['key' => 'results', 'href' => '/portal/exams'],
                // BLOG_PLAN BL1: a student asks to start a blog, and sees it.
                ['key' => 'my_blog', 'href' => '/my-blog'],
            ],
            'course_creator' => [
                ['key' => 'catalog', 'href' => '/catalog/courses'],
                ['key' => 'offerings', 'href' => '/catalog/offerings'],
                ['key' => 'questions', 'href' => '/catalog/questions'],
            ],
            'writer' => [
                ['key' => 'write', 'href' => '/write'],
                // BLOG_PLAN BL2a: a writer's posts are written on My blog.
                ['key' => 'my_blog', 'href' => '/my-blog'],
            ],
            'reviewer' => [
                ['key' => 'review', 'href' => '/review'],
            ],
            // BOOKSHOP_PLAN B1a: a vendor member's own shop.
            // COMMERCE_PARITY_PLAN P6b: a driver's own deliveries.
            'driver' => [
                ['key' => 'deliveries', 'href' => '/deliveries'],
            ],
            // LENDING_AND_USED_BOOKS_PLAN L4: a lender's own page and the shelf.
            'lender' => [
                ['key' => 'my_lending', 'href' => '/my-lending', 'hard' => true],
                ['key' => 'lending_shelf', 'href' => '/lending', 'hard' => true],
                ['key' => 'free_items', 'href' => '/free-items', 'hard' => true],
            ],
            'vendor' => [
                ['key' => 'vendor_portal', 'href' => '/vendor'],
            ],
            // *My learning* (SIGN_IN_PLAN ID2a): a person's own courses.
            'learner' => [
                ['key' => 'my_learning', 'href' => '/learn'],
                ['key' => 'schedule', 'href' => '/learn/schedule'],
                ['key' => 'browse_courses', 'href' => '/learn/catalog'],
                // BLOG_PLAN BL1: a course learner is a student too.
                ['key' => 'my_blog', 'href' => '/my-blog'],
            ],
            // Akuru Curriculum (CURRICULUM_BUILD_SPEC): a workspace member's bar.
            'curriculum' => [
                ['key' => 'curriculum_home', 'href' => '/curriculum'],
                ['key' => 'curriculum_courses', 'href' => '/curriculum/courses'],
                ['key' => 'curriculum_members', 'href' => '/curriculum/members'],
            ],
            // *My account* (SIGN_IN_PLAN ID2b): a person who holds no other
            // workspace — the enrolments they made, and the courses to start.
            'account' => [
                ['key' => 'my_account', 'href' => '/my-account'],
                ['key' => 'my_enrolments', 'href' => '/my-enrollments'],
                ['key' => 'browse_courses', 'href' => '/learn/catalog'],
            ],
            // B10b: a Bookstore admin runs the Bookstore office screen.
            'bookshop_manager' => [
                ['key' => 'bookshop', 'href' => '/admin/bookshop'],
                ['key' => 'akuru_fulfilment', 'href' => '/admin/bookshop/akuru'],
                ['key' => 'print_desk', 'href' => '/admin/bookshop/print'],
                ['key' => 'complaints', 'href' => '/admin/bookshop/complaints'],
                ['key' => 'sms_campaigns', 'href' => '/admin/bookshop/campaigns'],
                ['key' => 'shop_customers', 'href' => '/admin/bookshop/customers'],
                ['key' => 'shop_credit', 'href' => '/admin/bookshop/credit'],
                ['key' => 'lending_office', 'href' => '/admin/lending'],
                ['key' => 'shop', 'href' => '/shop'],
            ],
            // The Institute workspace (STATUS §5id): the business side's doors.
            'institute' => [
                ['key' => 'website_cms', 'href' => '/admin/public-site/pages'],
                ['key' => 'commerce', 'href' => '/admin/commerce'],
                ['key' => 'library_office', 'href' => '/admin/library'],
                ['key' => 'bookshop', 'href' => '/admin/bookshop', 'can' => ['bookshop.manage']],
                ['key' => 'manage_users', 'href' => '/admin/users'],
            ],
        ];
    }

    /**
     * The *More* menu. Items carry `roles` only where the route is `auth`-only
     * and cannot say who the page is for, and `workspaces` where a group is
     * shared by several workspaces but the item belongs to some of them only
     * — a family's fees in Family and Learn, never in the School a
     * teacher-parent also holds (docs/SIGN_IN_PLAN.md, ID1).
     *
     * Which groups a workspace holds is `WorkspaceMap`'s call. The School
     * keeps the office's groups; Family and Learn are laid out the way
     * EduPage lays out an account's drawer — Communication, Education,
     * Evaluation, Other; every workspace ends with the same Personal group.
     *
     * @return list<array{key: string, items: list<array{key: string, href: string, roles?: ?list<string>, can?: list<string>, workspaces?: list<string>, hard?: bool}>}>
     */
    public static function groups(): array
    {
        $staff = self::STAFF;
        // The school office's own screens, gated by role on the route; a
        // teacher was offered them and refused (the school audit, TD1).
        $office = ['super_admin', 'admin', 'headmaster', 'supervisor'];
        $family = self::FAMILY;
        // Pages whose gate is in the controller rather than on the route: the
        // hint mirrors it, any one of the abilities admits.
        $fills = ['registers.fill', 'registers.manage'];
        // The workspaces a family's own screens belong to.
        $households = ['family', 'learn'];

        return [
            ['key' => 'school_year', 'items' => [
                ['key' => 'years', 'href' => '/academics/years'],
                ['key' => 'rooms', 'href' => '/academics/rooms'],
                ['key' => 'periods', 'href' => '/academics/periods'],
                ['key' => 'timetable', 'href' => '/academics/timetable', 'roles' => $office],
                ['key' => 'bookings', 'href' => '/academics/bookings'],
                ['key' => 'meetings', 'href' => '/academics/meetings'],
                ['key' => 'calendar', 'href' => '/academics/calendar'],
                ['key' => 'events', 'href' => '/academics/events'],
                ['key' => 'clubs', 'href' => '/academics/clubs'],
                ['key' => 'attendance_policy', 'href' => '/academics/attendance-policy'],
                ['key' => 'absence_reasons', 'href' => '/academics/absence-types'],
                // The navigation re-audit (ADMIN_PANEL.md §8): the class
                // directory and the end-of-year promotion wizard had no door.
                ['key' => 'classes', 'href' => '/academics/classes'],
                ['key' => 'promotion', 'href' => '/academics/promotion'],
            ]],
            ['key' => 'people', 'items' => [
                ['key' => 'students', 'href' => '/people/students'],
                ['key' => 'staff', 'href' => '/people/staff'],
                ['key' => 'custom_fields', 'href' => '/people/custom-fields', 'can' => ['custom_fields.manage']],
                ['key' => 'sensitive_info', 'href' => '/people/sensitive'],
            ]],
            ['key' => 'day_loop', 'items' => [
                // The staff overview: today's numbers for whoever runs registers or exams.
                ['key' => 'overview', 'href' => '/portal/overview', 'can' => ['registers.manage', 'exams.manage']],
                ['key' => 'my_day', 'href' => '/portal/teacher', 'roles' => $staff, 'can' => $fills],
                ['key' => 'today', 'href' => '/academics/registers/today', 'can' => $fills],
                ['key' => 'registers', 'href' => '/academics/registers', 'can' => ['registers.manage']],
                ['key' => 'plans', 'href' => '/academics/plans', 'roles' => $staff, 'can' => $fills],
                ['key' => 'materials', 'href' => '/academics/materials', 'roles' => $staff, 'can' => $fills],
                // The whole school's report: gated like the controller, on the two
                // abilities every staff role holds and no family role does.
                ['key' => 'attendance', 'href' => '/academics/attendance', 'roles' => $staff, 'can' => ['manage_attendance', 'registers.manage']],
                ['key' => 'absences', 'href' => '/academics/attendance/absences', 'roles' => $staff, 'can' => ['mark_attendance', 'manage_attendance']],
                ['key' => 'review_notes', 'href' => '/academics/absence-notes', 'can' => ['manage_attendance']],
                ['key' => 'behavior', 'href' => '/academics/behavior', 'roles' => $staff, 'can' => ['behavior.record', 'behavior.manage']],
                ['key' => 'pickup', 'href' => '/academics/pickup'],
                ['key' => 'gate', 'href' => '/academics/gate'],
                ['key' => 'gate_cards', 'href' => '/academics/gate/cards'],
                ['key' => 'work_showcase', 'href' => '/academics/work'],
                ['key' => 'lost_and_found', 'href' => '/academics/found-items'],
                // Blade screens the Blade nav used to link by hand; `hard`,
                // so the Inertia shell loads them whole (STATUS §5id).
                ['key' => 'announcements', 'href' => '/announcements', 'hard' => true, 'roles' => $staff],
                ['key' => 'substitutions', 'href' => '/substitutions/requests', 'hard' => true, 'roles' => $staff],
            ]],
            ['key' => 'exams_group', 'items' => [
                ['key' => 'exams', 'href' => '/exams/schedule'],
                ['key' => 'weights', 'href' => '/exams/weights'],
                ['key' => 'gradebook', 'href' => '/exams/gradebook', 'can' => ['exams.manage', 'exams.enter-any']],
                ['key' => 'scales', 'href' => '/exams/scales'],
                ['key' => 'exam_types', 'href' => '/exams/types'],
                ['key' => 'competencies', 'href' => '/exams/competencies'],
                ['key' => 'standards', 'href' => '/exams/standards'],
                ['key' => 'report_templates', 'href' => '/exams/report-templates'],
                ['key' => 'report_cards', 'href' => '/exams/report-cards'],
                ['key' => 'awards', 'href' => '/exams/awards'],
            ]],
            ['key' => 'catalog_group', 'items' => [
                ['key' => 'catalog', 'href' => '/catalog/courses'],
                ['key' => 'offerings', 'href' => '/catalog/offerings'],
                ['key' => 'questions', 'href' => '/catalog/questions'],
                ['key' => 'reviews', 'href' => '/catalog/reviews', 'can' => ['courses.manage', 'courses.review']],
                ['key' => 'arabic', 'href' => '/catalog/arabic'],
                ['key' => 'arabic_report', 'href' => '/catalog/arabic/reports'],
                ['key' => 'quran', 'href' => '/catalog/quran'],
                // ADMIN_PANEL.md §8: the Qur'an oversight report had no door.
                ['key' => 'quran_oversight', 'href' => '/catalog/quran/oversight'],
                ['key' => 'subjects', 'href' => '/catalog/subjects'],
                ['key' => 'glossary', 'href' => '/catalog/glossary'],
                ['key' => 'audiences', 'href' => '/catalog/audiences'],
                ['key' => 'levels', 'href' => '/catalog/levels'],
                ['key' => 'certificates', 'href' => '/catalog/certificates'],
                ['key' => 'reports', 'href' => '/catalog/reports'],
                ['key' => 'completions', 'href' => '/catalog/reports/completions'],
            ]],
            // The School's teaching. Until ID1 this was `learn_group`, which also
            // carried a person's own learning (Learn, Schedule), a writer's desk
            // and a vendor's shop into every workspace that held it.
            ['key' => 'teaching', 'items' => [
                ['key' => 'teach', 'href' => '/teach/schedule', 'roles' => $staff],
                ['key' => 'my_meetings', 'href' => '/teach/meetings', 'roles' => $staff],
                ['key' => 'recitations', 'href' => '/teach/recitations', 'roles' => $staff],
                // The Qur'an teacher's assignments and milestone reviews (SPEC §52):
                // no door until the navigation re-audit (ADMIN_PANEL.md §8).
                ['key' => 'quran_assignments', 'href' => '/teach/assignments', 'roles' => $staff],
                ['key' => 'quran_milestones', 'href' => '/teach/milestones', 'roles' => $staff],
                // The halaqa sheet had no door (STATUS §5pu).
                ['key' => 'quran_sessions', 'href' => '/teach/quran-sessions', 'roles' => $staff],
                // The dean too, as the queue's own gate admits (STATUS §5ps).
                ['key' => 'pronunciation', 'href' => '/teach/pronunciation', 'roles' => $staff],
                // BLOG_PLAN BL2a: a class teacher checks their students' blog posts first.
                ['key' => 'blog_posts', 'href' => '/teach/blog-posts', 'roles' => $staff],
                // The Hifz hub redirects to a role's dashboard, Inertia since STATUS §5jw, so a visit follows it.
                ['key' => 'hifz', 'href' => '/hifz', 'can' => ['view_hifz_programs']],
                // Blade screens the Blade nav used to link by hand (STATUS §5id).
                ['key' => 'quran_progress', 'href' => '/quran-progress', 'hard' => true],
                ['key' => 'e_learning', 'href' => '/e-learning', 'hard' => true],
            ]],
            // What the school and a family say to each other. Messages, notices,
            // forms and requests are the School's too; the rest a household's.
            ['key' => 'communication', 'items' => [
                ['key' => 'messages', 'href' => '/portal/messages'],
                ['key' => 'notices', 'href' => '/portal/announcements'],
                ['key' => 'forms', 'href' => '/portal/forms'],
                // One screen for a family's requests and a staff member's leave; the
                // controller admits whoever may submit or review.
                ['key' => 'requests', 'href' => '/academics/requests', 'can' => ['requests.submit', 'requests.review']],
                ['key' => 'absence_notes', 'href' => '/portal/absence-notes', 'roles' => $family, 'workspaces' => $households],
                ['key' => 'fees', 'href' => '/portal/invoices', 'roles' => $family, 'workspaces' => $households],
                ['key' => 'event_signup', 'href' => '/portal/events', 'roles' => $family, 'workspaces' => $households],
                ['key' => 'collecting_my_child', 'href' => '/portal/pickup', 'roles' => ['parent'], 'workspaces' => ['family']],
            ]],
            // A household's learning — a parent's children, a pupil's own
            // courses — and, in *My learning*, a person's own (ID2a); in *My
            // account*, the courses to start (ID2b). The household's screens
            // name their workspaces, so a parent who also learns sees none of
            // their children's in My learning.
            ['key' => 'education', 'items' => [
                ['key' => 'children', 'href' => '/portal/children', 'roles' => ['parent'], 'workspaces' => ['family']],
                ['key' => 'children_learning', 'href' => '/portal/learning', 'roles' => ['parent'], 'workspaces' => ['family']],
                ['key' => 'learn', 'href' => '/learn', 'workspaces' => ['learn', 'learner']],
                ['key' => 'schedule', 'href' => '/learn/schedule', 'workspaces' => ['learn', 'learner']],
                ['key' => 'browse_courses', 'href' => '/learn/catalog', 'workspaces' => ['learner', 'account']],
                // Every enrolment this login made, a child's included, with its
                // payment and receipt (ID2b) — a parent's too, who registered
                // their children for the Institute's courses on the website.
                ['key' => 'my_enrolments', 'href' => '/my-enrollments', 'workspaces' => ['family', 'learner', 'account']],
                ['key' => 'homework', 'href' => '/portal/homework', 'roles' => $family, 'workspaces' => $households],
                ['key' => 'school_calendar', 'href' => '/portal/holidays', 'roles' => $family, 'workspaces' => $households],
                ['key' => 'library_books', 'href' => '/portal/loans', 'roles' => $family, 'workspaces' => $households],
                ['key' => 'hifz', 'href' => '/hifz', 'can' => ['view_hifz_programs'], 'workspaces' => $households],
                ['key' => 'e_learning', 'href' => '/e-learning', 'hard' => true],
            ]],
            ['key' => 'evaluation', 'items' => [
                ['key' => 'results', 'href' => '/portal/exams', 'roles' => $family],
                ['key' => 'my_report_cards', 'href' => '/portal/report-cards', 'roles' => $family],
                ['key' => 'my_attendance', 'href' => '/portal/attendance', 'roles' => $family],
                ['key' => 'my_behavior', 'href' => '/portal/behavior', 'roles' => $family],
                ['key' => 'my_awards', 'href' => '/portal/awards', 'roles' => $family],
                ['key' => 'performance', 'href' => '/portal/performance', 'roles' => $family],
                ['key' => 'arrivals', 'href' => '/portal/movements', 'roles' => ['parent'], 'workspaces' => ['family']],
            ]],
            ['key' => 'other', 'items' => [
                ['key' => 'lost_property', 'href' => '/portal/found-items', 'roles' => $family],
                ['key' => 'my_childs_work', 'href' => '/portal/work', 'roles' => ['parent'], 'workspaces' => ['family']],
            ]],
            ['key' => 'finance_group', 'items' => [
                ['key' => 'fee_items', 'href' => '/finance/fee-items'],
                ['key' => 'fee_structures', 'href' => '/finance/fee-structures'],
                ['key' => 'invoices', 'href' => '/finance/invoices'],
                ['key' => 'arrears', 'href' => '/finance/arrears'],
                ['key' => 'payment_plans', 'href' => '/finance/payment-plans'],
                ['key' => 'adjustments', 'href' => '/finance/adjustments'],
                ['key' => 'manual_receipt', 'href' => '/finance/receipts/manual'],
                ['key' => 'collections', 'href' => '/finance/collections'],
                ['key' => 'reconciliation', 'href' => '/finance/reconciliation'],
                // ADMIN_PANEL.md §8: the bank-statement import had no door.
                ['key' => 'bank_statements', 'href' => '/finance/bank-statements'],
                ['key' => 'finance_settings', 'href' => '/finance/settings'],
            ]],
            ['key' => 'hr_group', 'items' => [
                ['key' => 'staff_attendance', 'href' => '/hr/attendance'],
                ['key' => 'staff_reports', 'href' => '/hr/attendance/reports'],
                ['key' => 'leave_types', 'href' => '/hr/leave-types'],
                ['key' => 'leave_balances', 'href' => '/hr/leave-balances'],
                ['key' => 'contracts', 'href' => '/hr/contracts'],
                ['key' => 'compliance', 'href' => '/hr/compliance'],
                ['key' => 'jobs', 'href' => '/hr/postings'],
                ['key' => 'applications', 'href' => '/hr/applications'],
                ['key' => 'onboarding', 'href' => '/hr/onboarding'],
                ['key' => 'appraisals', 'href' => '/hr/appraisals'],
                ['key' => 'observations', 'href' => '/hr/observations'],
                ['key' => 'cpd', 'href' => '/hr/cpd'],
                ['key' => 'payroll', 'href' => '/hr/payroll'],
                ['key' => 'hr_settings', 'href' => '/hr/settings'],
            ]],
            ['key' => 'library_group', 'items' => [
                ['key' => 'circulation', 'href' => '/circulation'],
                ['key' => 'borrower_cards', 'href' => '/circulation/cards'],
            ]],
            // A member of staff's own record: attendance, leave, appraisals, pay.
            ['key' => 'my_work', 'items' => [
                ['key' => 'check_in', 'href' => '/portal/staff-check-in', 'roles' => $staff],
                ['key' => 'my_leave', 'href' => '/portal/leave', 'roles' => $staff],
                ['key' => 'my_performance', 'href' => '/portal/appraisals', 'roles' => $staff],
                ['key' => 'payslips', 'href' => '/portal/payslips', 'roles' => $staff],
            ]],
            // Personal: what any signed-in person has whatever job they are
            // doing — their profile, the Digital Library, the Bookstore and
            // the wallet that pays for both. The last group of every
            // workspace. Until ID1 this was `mine`, which also carried the
            // school's messages, notices and forms and a Home that was the
            // family portal into a vendor's menu (SIGN_IN_PLAN F1, F2).
            //
            // Every one of them is a Blade page in the website's layout, so
            // `hard`: an Inertia visit would get a non-Inertia response and
            // show it in a modal, which is what the shell did with all seven
            // until ID1 (`WorkspaceMenusAreTheirOwnTest` now checks every
            // item in the map).
            // Akuru Curriculum: the workspace's own screens, in its own workspace only.
            ['key' => 'curriculum_group', 'items' => [
                ['key' => 'curriculum_home', 'href' => '/curriculum', 'workspaces' => ['curriculum']],
                ['key' => 'curriculum_courses', 'href' => '/curriculum/courses', 'workspaces' => ['curriculum']],
                ['key' => 'curriculum_members', 'href' => '/curriculum/members', 'workspaces' => ['curriculum']],
            ]],
            ['key' => 'me', 'items' => [
                ['key' => 'profile', 'href' => '/profile', 'hard' => true],
                // The password screen (Inertia, `auth` only): until the
                // re-audit it was an address to type — the owner, 2026-10-03:
                // "i dont see place to change the PW" (ADMIN_PANEL.md §8).
                ['key' => 'change_password', 'href' => '/account/set-password'],
                // The Akuru Digital Library (L-track): the shelf, what I have and
                // can continue, and the wallet that pays for it.
                ['key' => 'library', 'href' => '/library', 'hard' => true],
                ['key' => 'my_library', 'href' => '/my-library', 'hard' => true],
                ['key' => 'my_wallet', 'href' => '/my-wallet', 'hard' => true],
                // BOOKSHOP_PLAN B1b: the public bookshop; B2: my orders in it;
                // B7: what a customer saved for later; B9d: a school's bulk quotes.
                ['key' => 'shop', 'href' => '/shop', 'hard' => true],
                ['key' => 'my_orders', 'href' => '/my-orders', 'hard' => true],
                ['key' => 'my_wishlist', 'href' => '/my-wishlist', 'hard' => true],
                ['key' => 'my_quotes', 'href' => '/my-quotes', 'hard' => true],
            ]],
            // The admin panel. A Blade screen would carry `hard` (the shell
            // opens it with a full page load, because an Inertia visit to a
            // Blade route gets a non-Inertia response and shows it in a modal —
            // the admin-panel audit, STATUS §5hs); since C9 slice 12 (STATUS
            // §5jn) every screen here is Inertia and none does. Visibility
            // still comes off each route's own gate — `role:super_admin` hides
            // Users and Settings from everyone else, `can:commerce.manage`
            // hides Commerce.
            // The admin panel, in five parts, each a group of its own
            // (`adminPanel()`): Admissions belongs to the School workspace
            // and, since the re-audit, the Institute too; the other four
            // are the Institute's (STATUS §5id, §5nw).
            ...self::adminPanel(),
        ];
    }

    /**
     * The admin panel as five groups, in the order the homes show them:
     * Website & content, Admissions, Shops & money, Settings and System.
     * A section that is a cluster of screens carries them as `children`;
     * the homes list them as chips, the phone's tab sheets too, and the
     * More menus leave them out.
     *
     * Settings (ADMIN_PANEL.md §8, the owner 2026-10-03: "make it easily
     * accessible to different setting like bookstore, library etc") is one
     * part with every product's settings screen: the system's, the
     * Library's, the Bookstore's (a section of its office page, reached by
     * its anchor) and the translations. The Library's own settings screen
     * is also a chip under the Library office, so both roads lead there.
     *
     * The reading alerts and the OTP-abuse log stay off the map on
     * purpose: a list that accuses people is opened from its parent
     * screen, by decision (`AdminPagesAreReachableTest`).
     *
     * @return list<array{key: string, items: list<array{key: string, href: string, can?: list<string>, hard?: bool, children?: list<array{key: string, href: string, hard?: bool}>}>}>
     */
    public static function adminPanel(): array
    {
        return [
            ['key' => 'panel_website', 'items' => [
                ['key' => 'website_cms', 'href' => '/admin/public-site/pages', 'children' => [
                    ['key' => 'cms_pages', 'href' => '/admin/public-site/pages'],
                    // R4: the news editor, and its categories (ADMIN_PANEL.md §8).
                    ['key' => 'cms_news', 'href' => '/admin/public-site/news'],
                    ['key' => 'cms_news_categories', 'href' => '/admin/public-site/news/categories'],
                    ['key' => 'cms_courses', 'href' => '/admin/public-site/courses'],
                    // C16 slice N2: the course categories, a screen of their own.
                    ['key' => 'cms_course_categories', 'href' => '/admin/public-site/courses/categories'],
                    ['key' => 'cms_daily_content', 'href' => '/admin/public-site/daily-content'],
                    ['key' => 'cms_daily_queue', 'href' => '/admin/public-site/daily-content/queue'],
                    ['key' => 'cms_subscriptions', 'href' => '/admin/public-site/daily-subscriptions'],
                    ['key' => 'cms_leads', 'href' => '/admin/public-site/leads'],
                    ['key' => 'cms_funnel', 'href' => '/admin/public-site/funnel'],
                ]],
                // The instructors shown on the public website: website content.
                ['key' => 'admin_instructors', 'href' => '/admin/instructors'],
                ['key' => 'prayer_times', 'href' => '/admin/prayer-times/islands', 'children' => [
                    ['key' => 'prayer_islands', 'href' => '/admin/prayer-times/islands'],
                    ['key' => 'prayer_groups', 'href' => '/admin/prayer-times/groups'],
                    ['key' => 'prayer_broadcasts', 'href' => '/admin/prayer-times/broadcasts'],
                    ['key' => 'prayer_import', 'href' => '/admin/prayer-times/import'],
                ]],
                ['key' => 'pronunciation_office', 'href' => '/admin/pronunciation'],
            ]],
            ['key' => 'panel_admissions', 'items' => [
                ['key' => 'admin_enrolments', 'href' => '/admin/enrollments', 'children' => [
                    ['key' => 'enrolment_payments', 'href' => '/admin/enrollments/payments'],
                ]],
            ]],
            ['key' => 'panel_money', 'items' => [
                ['key' => 'commerce', 'href' => '/admin/commerce'],
                // The Library office and its four inner screens (ADMIN_PANEL.md
                // §8): until the re-audit they were buttons on the office page
                // only. The reading alerts stay a button there, by decision.
                ['key' => 'library_office', 'href' => '/admin/library', 'children' => [
                    ['key' => 'library_insights', 'href' => '/admin/library/insights'],
                    ['key' => 'library_promotions', 'href' => '/admin/library/promotions'],
                    // LIBRARY_PLAN §19 (B4d): bundles.
                    ['key' => 'library_bundles', 'href' => '/admin/library/bundles'],
                    ['key' => 'library_reviewers', 'href' => '/admin/library/reviewers'],
                    ['key' => 'library_settings', 'href' => '/admin/library/settings'],
                    // BACKLOG B11 (BP3): copyright reports from the public pages.
                    ['key' => 'library_copyright', 'href' => '/admin/library/copyright'],
                ]],
                // ST5 (STATUS §5uy): the Blogs office, out from under the
                // Library's — the glance is the office itself (BLOG_PLAN BL7),
                // then requests (BL1), page changes (BL3a), comments (BL5), tips (BL6a).
                ['key' => 'blogs_office', 'href' => '/admin/library/blog-insights', 'children' => [
                    ['key' => 'blog_requests', 'href' => '/admin/library/blog-requests'],
                    ['key' => 'blog_pages', 'href' => '/admin/library/blog-pages'],
                    ['key' => 'blog_comments', 'href' => '/admin/library/comments'],
                    ['key' => 'blog_tips', 'href' => '/admin/library/tips'],
                ]],
                // ST2: the office's own pages (Today is the office itself).
                ['key' => 'bookshop', 'href' => '/admin/bookshop', 'can' => ['bookshop.manage'], 'children' => [
                    ['key' => 'bookshop_shops', 'href' => '/admin/bookshop/office/shops'],
                    ['key' => 'bookshop_storefront', 'href' => '/admin/bookshop/office/storefront'],
                    ['key' => 'bookshop_checks', 'href' => '/admin/bookshop/office/checks'],
                    ['key' => 'bookshop_money', 'href' => '/admin/bookshop/office/money'],
                    ['key' => 'bookshop_reports', 'href' => '/admin/bookshop/office/reports'],
                ]],
                // COMMERCE_PARITY_PLAN P6a: the orders Akuru packs, and its charges.
                ['key' => 'akuru_fulfilment', 'href' => '/admin/bookshop/akuru', 'can' => ['bookshop.manage']],
                // NAME_TAGS_PLAN NT1: the print desk's settings and lists; NT2: its templates, opened from the desk.
                ['key' => 'print_desk', 'href' => '/admin/bookshop/print', 'can' => ['bookshop.manage'], 'children' => [
                    ['key' => 'print_templates', 'href' => '/admin/bookshop/print/templates'],
                    // NT4: the queue of paid jobs the desk prints.
                    ['key' => 'print_queue', 'href' => '/admin/bookshop/print/queue'],
                    // PRINT_PRODUCTS_PLAN PP6b: Akuru's school quotes for print.
                    ['key' => 'print_quotes', 'href' => '/admin/bookshop/print/quotes'],
                    // ST3: the desk's own pages (its settings are the desk itself).
                    ['key' => 'print_papers', 'href' => '/admin/bookshop/print/desk/papers'],
                    ['key' => 'print_layouts', 'href' => '/admin/bookshop/print/desk/layouts'],
                    ['key' => 'print_products', 'href' => '/admin/bookshop/print/desk/products'],
                ]],
                // COMMERCE_PARITY_PLAN P7a: the problems customers report on orders.
                ['key' => 'complaints', 'href' => '/admin/bookshop/complaints', 'can' => ['bookshop.manage']],
                // COMMERCE_PARITY_PLAN P7b: SMS offers to customers who asked for them.
                ['key' => 'sms_campaigns', 'href' => '/admin/bookshop/campaigns', 'can' => ['bookshop.manage']],
                // COMMERCE_PARITY_PLAN P7c: the customers, with the office's tags and notes.
                ['key' => 'shop_customers', 'href' => '/admin/bookshop/customers', 'can' => ['bookshop.manage']],
                // COMMERCE_PARITY_PLAN P8c: credit accounts for schools.
                ['key' => 'shop_credit', 'href' => '/admin/bookshop/credit', 'can' => ['bookshop.manage']],
                // LENDING_AND_USED_BOOKS_PLAN L1: lenders, their ID cards, the loans (D6: the Bookstore team).
                ['key' => 'lending_office', 'href' => '/admin/lending', 'can' => ['bookshop.manage']],
                // Akuru Curriculum (CURRICULUM_BUILD_SPEC S1): the workspaces, opened and suspended here.
                ['key' => 'curriculum_office', 'href' => '/admin/curriculum', 'children' => [
                    ['key' => 'curriculum_office', 'href' => '/admin/curriculum'],
                    // S3: the framework data the checks read, versioned by the office.
                    ['key' => 'curriculum_framework', 'href' => '/admin/curriculum/framework'],
                    // S7: the writing assistant — its key, switches and usage.
                    ['key' => 'curriculum_assistant', 'href' => '/admin/curriculum/assistant'],
                    // S10: prices are settings; this is every purchase and who pays.
                    ['key' => 'curriculum_billing', 'href' => '/admin/curriculum/billing'],
                    ['key' => 'curriculum_settings', 'href' => '/admin/settings/office/curriculum'],
                ]],
            ]],
            // Every product's settings in one part (ADMIN_PANEL.md §8), and
            // settings only (ST5): the index, then one entry per settings
            // page, each product's together. School screens stay on the
            // School workspace (ADR-040).
            ['key' => 'panel_settings', 'items' => [
                ['key' => 'all_settings', 'href' => '/admin/settings'],
                ['key' => 'system_settings', 'href' => '/admin/settings/system'],
                ['key' => 'library_settings', 'href' => '/admin/library/settings'],
                ['key' => 'blog_settings', 'href' => '/admin/settings/office/blogs', 'can' => ['library.manage']],
                ['key' => 'bookshop_settings', 'href' => '/admin/bookshop/settings', 'can' => ['bookshop.manage']],
                ['key' => 'bookstore_rules', 'href' => '/admin/settings/office/bookstore', 'can' => ['bookshop.manage']],
                ['key' => 'bookstore_money', 'href' => '/admin/settings/office/bookstore_money', 'can' => ['bookshop.manage']],
                // The print desk's own page is its settings since ST3; the desk's work is under Shops.
                ['key' => 'print_settings', 'href' => '/admin/bookshop/print', 'can' => ['bookshop.manage']],
                ['key' => 'lending_settings', 'href' => '/admin/settings/office/lending', 'can' => ['bookshop.manage']],
                ['key' => 'wallet_settings', 'href' => '/admin/settings/office/wallet', 'can' => ['commerce.manage']],
                ['key' => 'translations', 'href' => '/admin/translations'],
            ]],
            ['key' => 'panel_system', 'items' => [
                ['key' => 'manage_users', 'href' => '/admin/users'],
                ['key' => 'ops_checklist', 'href' => '/admin/operations'],
                ['key' => 'feature_walkthrough', 'href' => '/admin/operations/features'],
            ]],
        ];
    }

    /**
     * Every href the map names, once — for the test that checks each one is
     * a real GET route, so the menu can never carry a dead link. An href may
     * carry an anchor or a query: `path()` is the route's part of it.
     *
     * @return list<string>
     */
    public static function hrefs(): array
    {
        $hrefs = [];
        foreach (self::primary() as $items) {
            foreach ($items as $item) {
                $hrefs[] = $item['href'];
            }
        }
        foreach (self::groups() as $group) {
            foreach ($group['items'] as $item) {
                $hrefs[] = $item['href'];
                foreach ($item['children'] ?? [] as $child) {
                    $hrefs[] = $child['href'];
                }
            }
        }

        return array_values(array_unique($hrefs));
    }

    /**
     * The path of an href without its anchor or query: what a route is
     * matched on.
     */
    public static function path(string $href): string
    {
        return strtok($href, '#?') ?: '/';
    }
}
