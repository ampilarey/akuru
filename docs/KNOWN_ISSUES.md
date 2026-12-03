# Known issues

Ranked by **harm > wrong data > blocked task > confusion > cosmetic**.  
Evidence is a pilot section, a `file:line` on current `main` (after #86–#93), or a merged PR.

Re-checked 2026-08-26 against merged `main` and Round 3 (`docs/PILOT_REHEARSAL.md`);
the owner-decision list below re-audited against `main` on **2026-09-12**. Round 2 items that landed in #86–#92 are in **Fixed on main** at the bottom — not dropped, not still claimed open.

---

## Decisions only the owner can make (consolidated 2026-09-10, re-audited 2026-09-12)

The agent-buildable backlog is empty. **Re-audited 2026-09-12** — item 6 was
wrong (all seven Wave 4 features ship), item 9 was materially overstated, and
the audit itself uncovered a live defect, now fixed (see "Found by the
2026-09-12 audit" below). Everything below was raised during
autonomous sessions, deliberately **not** decided, and scattered across STATUS
sections — collected here so there is one list to work from. Each is phrased as
a question with a default, so "do nothing" is always a legible choice.

**Before any deploy**

1. ~~**Walk the app on `test.akuru.edu.mv`.**~~ — **done 2026-09-24
   (STATUS §5fz).** All thirty-five browser walks pass against the staging
   host, seeded there by the owner: six runs, the reds all seeder
   assumptions, walk timing and the walker's timezone, plus one dead
   dashboard list and one silent recorder, every one fixed. The deploy
   script, the built assets and the seeded database on that host are sound
   for everything the walks cover. Still unwalked there: OTP login (owner
   action 1's second box).
2. **Set `BML_WEBHOOK_SECRET`**, and confirm with BML that they sign HMAC-`sha256`
   over the raw body under `X-BML-Signature`. The webhook now fails closed
   (STATUS §5bp), so **with no secret and no opt-out, no payment will confirm**.
   The implementation's assumption about their scheme has never been checked
   against BML's own documentation.
3. ~~**Verify the `permissions` table** on `test.akuru.edu.mv` holds all 34 dotted
   names, and that the six seeder-only roles exist.~~ — since 2026-09-27
   (STATUS §5ij) the pull line's `migrate --force` creates every school role
   and syncs its set, so the table holds what the code checks after the
   next pull; nothing to verify by hand.
4. **Rotate the super-admin password.** Raised repeatedly; the seeded
   credentials are in `docs/AUTHENTICATION_GUIDE.md`.
5. **Apply branch protection** (`docs/BRANCH_PROTECTION.md`). Structurally
   impossible from an agent session.

**Product scope**

6. ~~**Wave 4 — does the Institute actually run these?**~~ **All seven are
   built** (re-verified against `main` on 2026-09-12: routes, models,
   migrations and feature tests for each). E8 pick-up, E15 lost & found,
   E16 physical lending, E17 interest groups, E18 gate arrivals, E19 sensitive
   information, E21 work showcase.

   This entry said "Verified against the code on 2026-09-10: all seven
   genuinely unbuilt" and priced them at ≈7½–8½ weeks. That was already wrong
   when written for some of them and wrong for all seven within days, and it
   is the worst kind of stale: it asked the owner to decide whether to fund
   work that already existed. Two decisions **do** survive it, and they are
   about operating the features rather than building them: **E18 needs the
   hardware decision** (what scans at the gate) and **E19 needs the privacy
   policy** that governs who may read a sensitive note.
7. **`docs/APPSHELL_NAV_IA.md`** — accept / accept with edits / reject. The nav
   wrap is still live. See top-five item 2. Now measured in a browser: ~90
   links across **eleven rows**, roughly the top quarter of a 1200px viewport,
   on every page (STATUS §5bv).
7b. **Bidi alignment on Dhivehi and Arabic screens** (STATUS §5bz). An English
   sentence on an RTL page renders its full stop at the **front**
   (`.No exams still in marks entry after the exam date`). One CSS rule fixes
   it — `unicode-bidi: plaintext` under `[dir="rtl"]`, tested live — but the
   same rule left-aligns English text, and with ~87% of the UI still English
   that means nearly every line on every RTL screen. **Correct punctuation and
   left alignment, or wrong punctuation and right alignment**, until translation
   catches up and the question disappears. Screenshots of both were captured
   during the walk; decide from those, not from this description.
8. **Confirm or reject `docs/migrations/s11-deploy-3-cleanup-proposal.md`.**

**Security and permissions**

9. **The Hifz module declares no role guard on its routes** —
   `app/Domains/Hifz/routes.php` is still `['auth', 'trackActivity']` and
   nothing else. **Narrowed twice since this was written.** F5 (ADR-029) took
   sessions, session records, mistakes and the mushaf admin out of that file
   entirely; what is left is the hub, five dashboards, programmes, enrolments,
   milestones and reports.

   And the remaining surface is **not** the open door the sentence implies.
   `tests/Feature/Hifz/HifzCrossRoleAccessTest.php` now sweeps every
   parameterless Hifz GET as two different families in the same halaqa and
   pins what actually happens: every controller either authorizes explicitly or
   scopes its query through `HifzScopeService`, the reports are gated on
   `view_hifz_reports`, and the one controller that does neither
   (`HifzHubController`) is a redirect ending in `abort(403)`. No screen showed
   one family the other's child.

   So the role matrix is still a product decision worth taking — a parent can
   load `/hifz/supervisor` and see a supervisor-shaped page scoped to their own
   children, which is confusing — but it is a **tidiness** decision, not an
   exposure. Default: leave the routes as they are and keep the test.
10. ~~**`admin` is granted `Permission::all()`, identical to `super_admin`**,
    while the comment directly above it in `RoleSeeder` says "most permissions
    (school operations, not system-level)". The code and its comment disagree;
    which one is wrong is yours to say.~~ — **decided and built 2026-09-27
    (ADR-040 slice 2, STATUS §5ie).** The comment was right. The educational
    admin's set is `App\Support\Authorization\RoleGrants::educationalAdmin()`
    — the school's office and its money, the academics read only, nothing of
    the Institute — shipped by migration `2026_09_27_000001` (`sync`, so the
    role also stops holding things) and read by the seeder. The Institute's
    routes admit `super_admin` alone.
11. **Only three of the nine roles are created by a migration** (`super_admin`,
    `reviewer`, `writer`). The other six exist only if `RoleSeeder` has run, so
    every permission-granting migration no-ops its role grants on a
    migrate-only database — meaning **role changes cannot be shipped by deploy
    at all**. Moving role creation into a migration touches the role matrix.

    **Partly acted on, 2026-09-13 (§8 sweep).** Migration
    `2026_09_13_000005` now `firstOrCreate`s two of them: `course_creator`,
    which SPEC §8.3 names and which did not exist at all, and `supervisor`,
    whose §8.4 duties all answered 403 because the role held no `courses.`
    permission and was absent from the `/catalog` route group. On every
    existing deployment `supervisor` is already there, so that half is a no-op
    and the role matrix does not move; it matters only on a migrate-only
    database, where the grant would otherwise have silently done nothing and
    left §8.4 as broken as it was found.

    **Further acted on, 2026-09-27 (§5ie):** `admin` is now created by the
    migration that ships its permission set, so a migrate-only database gets
    a correctly scoped educational admin.

    **Closed 2026-09-27 (STATUS §5ij, BACKLOG C10):** every school role is
    now created and synced to its set by migration `2026_09_27_000004`,
    from `RoleGrants`, which the seeder reads too — so a migrate-only
    database and a seeded one hold the same matrix, and a role change is
    one more migration. `SpecRolesExistTest` asserts all seven.
12. ~~**A supervisor can grant a place on a paid course.** The admissions group is
    guarded by role alone, while the money endpoints next door also require
    `can:payments.refund` / `can:payments.record`. Tightening it changes who can
    do their job during admissions.~~ — **decided and built 2026-09-27
    (ADR-040 slice 2).** Admissions are administration: `admin/enrollments/*`
    admits `super_admin`, `admin` and `headmaster` (the owner: "school fees,
    principal can see"); a supervisor is refused
    (`EnrollmentDecisionRouteTest`).

**Data model**

13. **Repeating pupils keep a roster row on the *old* academic year.**
    `repeat()` touches the existing row rather than creating one on the target
    year. Intended, or a gap?

**Language**

14. ~~**200 English UI keys have no Dhivehi and no Arabic**, 152 of them
    referenced from live `public.*` pages — the marketing site, admissions and
    checkout. A ratchet stops it growing (STATUS §5bm).~~ — **closed
    2026-10-09 (STATUS §5pp).**
    - The C19 and C20 slices translated every key a page names, and their
      walks read each page in Dhivehi and Arabic.
    - The last 37 were reached by nothing, so they were deleted. They were
      the old home page's placeholders, five weekdays and old enrolment
      words.
    - The untranslated baseline is empty, so a new English key cannot ship
      without its Dhivehi and Arabic.
    - The translations are the agent's. A native speaker's read is still
      worth having, and both languages can be edited from the admin screen
      without a deploy (§5bn).

---

## Found auditing the shop owner's and the Institute office's pages on a phone (2026-10-21)

The seeded vendor and super admin opened every page their shell offers:
15 and about 90 pages, under /dv and /ar, at 390 px (`office-phone.mjs`).
Every page answered and read right to left, and none scrolled sideways
or raised an error.

### Small text links across some thirty admin pages, and a table that was not stacked — **fixed (2026-10-21, STATUS §5uc)**

- **Small targets:**
  - section links ("Leads →"), *Export CSV*, back links, *Withdraw*,
    *Edit* and *Save* were 16–20 px underlined lines;
  - the editor's toolbar buttons were 20 px wide;
  - a file picker was 22 px;
  - shop and Lending breadcrumbs were 21 px.
- **Tables:** the ID-card queue (`Components/IdentityCard.jsx`, on the
  Bookstore and Library offices) and the rubric result were desk tables
  on a phone. The phone-first test read only `Pages/`, so it never saw
  them.



The seeded teacher and headmaster opened every page their shell offers: 43
and 117 pages, under /dv and /ar, at 390 px (`staff-phone.mjs`). All read
right to left, and none scrolled sideways.

### Three menu links refused the person they were offered to — **fixed (2026-10-21, STATUS §5ub)**

- **The timetable builder** (`/academics/timetable`) is gated to the
  office's roles. It was in the teacher's menu, and the teacher's home
  tile linked to it: a 403.
- **Custom fields** (`/people/custom-fields`) needs `custom_fields.manage`.
  It was offered to the headmaster, who lacks it.
- ***My meetings*** refused staff with no teacher record, a headmaster for
  one, though *My schedule* shows them an empty page.

### Small targets on 18 school pages — **fixed (2026-10-21, STATUS §5ub)**

- **Width:** a one-word action in a table cell (Thaana *Open*, *Delete*,
  *Forum*) was 44 px tall but 21–23 px wide.
- **Height:** the timetable's *Remove* was 16 px. Back, export and section
  links, the school home's chips and the overview's links were 14–20 px
  tall.



The seeded parent and pupil opened every page their shell offers: 39 and
35 pages, each under /dv and /ar, at 390 px (`household.mjs`).
- **What held:** every page answered, read right to left, and nothing
  scrolled sideways.
- **What didn't:** the six findings below.

### *Children's learning* printed codes — **fixed (2026-10-21, STATUS §5tv)**

A child's relationship read FATHER and an enrolment's state read
`active`, the database's own words, in every language. Both are now
said from the `learn` book.

### Three ledgers did not stack, and some links were too small for a thumb — **fixed (2026-10-21, STATUS §5tv)**

- **Tables:** the wallet's transactions, an order's receipt lines and a
  quote's lines were plain tables on a phone.
- **Small links:**
  - e-learning's *View*, 15 px wide;
  - *Mark read*, 16 px tall;
  - the Library's policy row and header links;
  - the Learn dashboard's links;
  - the wishlist's breadcrumb;
  - *Not now* on the password page.

### The seeded work photo had no file — **fixed (2026-10-21, STATUS §5tv)**

`SmokeMarkerSeeder` recorded a photo but never wrote it, so the family's
work page drew a broken image and logged a 404. The seeder writes it now.
A test-data fault, not the product's.

### `/profile` is in English — **fixed (2026-10-21, STATUS §5tw)**

The account's own page has no Dhivehi or Arabic: its name and email, the
password change and deleting the account. It is the old Blade profile,
reached from everyone's *Me* menu.
Now in all three languages from the `account` book. Its heading is an
`h1`, and the password fields are named when a change is refused.

### A notification is in the language of whoever sent it — **fixed (2026-10-21, ADR-044, STATUS §5tx–§5tz)** for the in-app notice. Email and SMS: **fixed too (2026-10-21, LA1, STATUS §5ug)**, written in the language the account keeps

A notice is written once, when it is sent, in that request's language. A
cart reminder from the nightly job reads "Still thinking it over?" to a
family that reads Dhivehi. STATUS §5pf named the choice on 2026-10-08:
- a language kept on the account; or
- the notice's own words looked up when it is read.


### 53 walks were never in `all.mjs`, and 22 of them failed — **fixed (2026-10-20, STATUS §5tu)**

`all.mjs` is the one command that gates a deploy, and it held 102 of the 155
walk scripts. The other 53 were never run by it: the Bookstore and vendor
walks, the admin panel's, most language sweeps, and the copyright walk.
Run after each other on a fresh seed, 22 of the 53 failed.
- **Seven failed even alone**, each out of date with the app or missing a
  setup step. None was a product defect:
  - `admin-hub`: the menu's counts.
  - `admin`: the Qur'an page's new title.
  - `commerce-language`, `finance-language`: an ID typed where #768 put a
    pick-by-name box.
  - `operations`, `checkout`: the switches and contacts on their own settings
    page.
  - `workspaces`: roles it asked for by hand.
  - `checkout`: also needs `BOOKSHOP_BANK_ACCOUNT_NUMBER`.
- **The rest failed on what the shop walks before them left:**
  - a basket with someone else's items;
  - a wallet spent down;
  - stock moved;
  - a storefront already published.

  On a local server `all.mjs` now runs the smoke seeder again before the 18
  walks marked `reseed` (under a second each time). On another host, run the
  seeder before each of them, or run them one by one.
- **All 155 now run, and pass** on a fresh seed.

### Four walks fail only after others in `all.mjs` — **fixed (2026-10-20, STATUS §5tt)**

On a fresh seed, `all.mjs` passes 98/102. `blog-start`, `blog-posts`,
`blog-design` and `course-screens-language` each pass **alone** on a fresh
seed (12/12, and 422/422 for the last) and fail after the walks before them.
`library.mjs` and `earnings.mjs` make the seeded pupil (`student@`) a
writer and leave them one, so *My blog* shows the writer's page rather than
the start form. `course-screens-language` finds the wallet course's row
without its discount-code box after earlier walks have used the course.
Not a product defect. The fix is in the harness: each blog walk needs its
own pupil with a parent, or the library walks need to clean up after
themselves.

**Fixed in the harness (BP4):**
- The five writer walks (`library`, `peer-review`, `earnings`,
  `writer-language`, `library-office-language`) now use their own seeded
  adult, `smoke-writer@`, so the pupil stays a pupil.
- The catalog step in `course-screens-language` falls back to the priced
  SMOKE-Pay-Course when `buy.mjs` has already enrolled the pupil on the
  wallet course.
- `blog-posts` had also been looking for an author-page marker that BL3a
  renamed (`author-blog`, now `blog-section-latest`). The fix let the walk
  run its last steps: 22/22 where it had stopped at 12.
- The conflicting walks, run in `all.mjs` order on a fresh seed, all
  pass.

## Found reading the sign-in pages (2026-10-11)

### Anyone could reset another person's password — **fixed (2026-10-11, STATUS §5rc)**

Both public reset flows kept a reset's progress in loose session keys, and
*verified* was a flag of its own, not tied to the contact whose code was
proved:
- on either flow, a code proved for one's own number, then a new request
  for someone else's number or email, sent the new password to the other
  account;
- the forgot-password page's account, found by an ID card number, stayed in
  the session while the pages the login links to swapped the contact under
  it.

So a number, an email or an ID card number was enough to take an account.
Each flow now keeps one record of its own, written whole by every request,
and the new password is saved only once the code proved is the one the
record names (`PasswordResetFlowsKeepTheirOwnAccountTest`,
`password-reset.mjs`). Found reading `PasswordOtpController` and
`OtpPasswordResetController` for SI1.

## Found making the substitution requests work (2026-10-11)

### Nothing closes or cancels a substitution request — **fixed (2026-10-18, STATUS §5sp)**

The office now ends a request on its page: *Mark covered* closes an
assigned one, *Cancel request* cancels an open or assigned one
(`FinishSubstitutionRequestAction`). Both are final; the assignment stays as
the record. `StatusValuesAreWritableTest` no longer baselines the two values.


A request is opened, and an assignment marks it *assigned*. Removing the
assignment opens it again (`SubstitutionAssignment::boot`). No path sets
*closed* or *cancelled*, though the list filters by both, so a lesson that
was covered stays *assigned*, and one that is no longer needed stays open
until it is deleted. `StatusValuesAreWritableTest` baselines both values
(TS1, STATUS §5rh).

### A teacher's absence cannot be removed from its page — **fixed (2026-10-18, STATUS §5sq)**

The absence's page now offers *Remove absence*, after a confirmation.


`absences.destroy` exists and says *The absence is removed*, but no page
has a button for it.

## Found translating the website's forms (2026-10-11)

### The Bookstore's, the wallet's and lending's pages said their thanks twice — **fixed (FL1, STATUS §5rg)**

The public layout prints the `error`, `success` and `status` flashes on
every public page (§5dr). Eight pages printed one again inside their own
content, so the visitor read the same sentence twice:
- the cart, a product and the wishlist;
- the wallet and the gift cards;
- *My lending*;
- the registration's first page and its checkout.

They now leave it to the layout, whose copy carries the walks' test id
(`flash-success`). A source rule holds every public view to it
(`PublicLayoutSaysEachFlashOnceTest`, `flash-once.mjs`).

## Found translating the payment pages (2026-10-11)

### The registration's last page says the office approves every enrolment — **fixed (2026-10-12, STATUS §5rv)**

The last page's *What happens next?* tells every family four things. The
office reviews the enrolment and its payment, and an SMS follows once it is
approved. The enrolment is then active, and approval usually takes one or two
working days (`register.next_*`, `courses/register-complete.blade.php`). Its
payment check says the same when the payment lands: *Your enrollment now
waits for the office to approve it* (`register.payment_received`).

That is true only of a course with `requires_admin_approval`. A course
without it is active as soon as the bank confirms the payment
(`ActivatePaidEnrollmentAction`). So a family on such a course is told to
wait for an approval that will never come. The fix is to say the next steps
by the course's own setting.

Found writing the page back from the bank, which no longer says a
registration is confirmed (STATUS §5re).

**Fixed:** the page now gives the next steps by the course's own setting. Without
approval it says the enrolment is active once the bank confirms the payment, and
it leaves out the approval and the time it takes. The payment check's line
follows the same setting (`register.next_bank`, `next_active_now`,
`payment_received_active`; `CodeMinutesAndNextStepsTest`).

## Found translating the sign-in pages (2026-10-11)

### A code's SMS says it lasts 10 minutes, whatever its real life — **fixed (2026-10-12, STATUS §5rv)**

Both SMS senders word every code the same: *Valid for 10 minutes*
(`LogSmsSender::sendOtp`, `SmsGatewayService::sendOtp`). That is true only of
a new registration's code. A code that confirms a contact lasts 5 minutes,
and a sign-in, reset or enrolment code lasts 15 (`Otp::createForContact`).
So a person told 10 minutes can find the code gone at 6. The SMS is a
notification, English as C20 decided, so SI1 left its words alone. The fix
is to pass the code's minutes to the sender. Found writing the admins'
sign-in page, which says 15 (STATUS §5rd).

**Fixed:** `SmsSenderInterface::sendOtp` now takes the code's minutes, and
`OtpService` passes them: 5 to confirm a contact, 15 for the others, and 10 for a
new registration (`CodeMinutesAndNextStepsTest`).

## Found by the registration language walk (2026-10-10)

### The last page never says a payment is already waiting — **fixed (2026-10-10, STATUS §5rb)**

When a learner enrols in a course they already have a payment waiting
for, `enroll()` sends them to the last page (`courses.register.complete`)
with *You already have a payment waiting for this course. Please complete
it below.* flashed as `info`. Neither that page nor the public layout
prints `info`, so the learner lands on the page with no word of why. The
message is in the `register` book since RG1b, and the last page shows it
since RG1c (STATUS §5rb). Found reading the details form's handlers
(STATUS §5ra).

### The checkout's "use a code instead" never sends a code to a registered account — **fixed (2026-10-11, STATUS §5rd)**

The checkout's code box posts to `courses.register.start`, which sends a
contact the platform has verified back to the checkout to log in with its
password (*Account already registered*). So the box only ever sends a code
to an address or number nobody has verified, and a returning learner who
has forgotten their password is told to use the password. The fix belongs
with signing in by code (SI1): send the verified contact a login code, as
the OTP login does. Found by `register-language.mjs` (STATUS §5qz).

**Fixed, narrower than proposed.** P1's rule is that an account with a
password signs in with it, and a code is for *Forgot your password?*. A
code for every verified account would have broken that rule. The defect
was the account made by a code (by the phone sign-in or the guest
checkout), which has no password to log in with. The box now sends that
account a code, then the password page. An account with a password is
still sent to log in, with *Forgot your password?* beside the box
(`SigningInSpeaksThreeLanguagesTest`, `signin-language.mjs`).

## Found by the promotions language walk (2026-10-10)

### A campaign ended before it starts reads its window backwards — **fixed (2026-10-18, STATUS §5sr)**

Such a campaign now reads *Ended before it started* on the list (no end in
its window) and `ended_before_start` in the CSV; its data is unchanged.


Ending a campaign that has not started yet (`EndPromotionCampaignAction`)
moves its end to now, which is before its start, so the office's list
reads *starts 2027-10-10, ends 2026-10-11*, and so does the CSV. Nothing
else is wrong: an ended campaign offers nothing, and its redemptions keep
their terms. The fix is the office's choice of words, not the data's:
say *ended before it started* for such a row, or keep its end at its start.
Found by `promotions-language.mjs` (STATUS §5qy).

## Found by the Bookstore's language walk (2026-10-10)

### A customer's tags typed in Dhivehi were saved as one — **fixed (2026-10-10, STATUS §5qw)**

The office's tags box split on the Latin comma alone, and a Dhivehi or
Arabic keyboard types `،`. *ސްކޫލް، ހޯލްސޭލް* was saved as a single tag, so
a filter by either word found nobody. The box now splits on both commas,
and its hint gives its examples in the page's language.

### `shop.mjs` stopped on a shop's own page — **fixed (2026-10-10, STATUS §5qx)**

After "a shop in the list opens its own page" the walk clicked the store
index's *Shops* chip and timed out: 54 steps, on `main` and on SH1's branch
alike. The walk was stale, not the page. Since §5nh (2026-10-02) a shop's
page has its own menu, and its way back to every shop is *All of Akuru
Bookstore*. The walk now clicks that, and runs its 80 steps.

---

## Found building a mushaf's pages and images (2026-10-09)

### A locked mushaf could still be changed — **fixed (2026-10-09, STATUS §5pt)**

`lock` is the editorial step after approval, and nothing read the column.
Importing an ayah and saving a word's box went on as before. Every write now
refuses a locked mushaf with a reason.

### A word's box could join one mushaf's word to another's page — **fixed (2026-10-09, STATUS §5pt)**

The route took any page id and any word id. A page of another mushaf now
answers 404, and a word of another mushaf is refused.

## Found translating the pronunciation screens (2026-10-09)

### The dean was refused the pronunciation review queue — **fixed (2026-10-09, STATUS §5ps)**

The queue admitted a `dean`, a role nobody holds: the dean is `headmaster`.
The menu left the dean out to match. `RoleNamesExistTest` now holds every role
a gate names to the roles that exist.

### Every model activation was audited as a rollback — **fixed (2026-10-09, STATUS §5ps)**

The AI admin's *Activate* always sent `rollback: 1`, and the action believed
it. The action now decides: a rollback goes back to an earlier version.

### A model version name used twice answered 500 — **fixed (2026-10-09, STATUS §5ps)**

The table's unique index was the only check. The name is now refused with a
reason, in the page's language.

### The version form could not take a haraka accuracy — **fixed (2026-10-09, STATUS §5ps)**

The table showed the column and the server took the value; the form had no
field for it.

## Found while fixing the refused wallet payment (2026-10-09)

### A Library purchase started by card and never paid keeps its code's redemption for good — **fixed (2026-10-09, STATUS §5pn)**

A reader typed a discount code, chose the card, and closed BML's page without
paying. That left a `pending` purchase and a `pending` redemption.
`ResolveDiscountAction` counts pending redemptions against the code's limits,
so that reader's one use of a once-per-reader code was spent, and a code
limited to 100 uses ran out after 100 attempts.

The other two checkouts gave the slot back:
- **Courses:** `akuru:prune-expired` cancels a day-old pending enrolment and
  releases its redemption.
- **The Bookstore:** its checkout releases its redemption when the checkout
  expires, or when its payment cannot start.

Nothing released the Library's. Now:
- The prune releases the redemption of a Library purchase that has waited a
  day unpaid. The purchase stays `pending` for a late payment to find.
- A payment that lands after that release takes the slot back
  (`confirmLanded`), so the code is not left free for one use more.
- A payment that cannot start marks its purchase `failed` (My Library: *payment
  did not start*) and gives the slot back at once. A course checkout whose
  payment cannot start gives its slot back at once too.

### A course payment that lands after the prune leaves its code free for one use more — **fixed (2026-10-09, STATUS §5pq)**

The prune cancels a day-old pending course enrolment and gives its redemption
back. If BML's confirmation arrived after that, the webhook activated the
enrolment again, but confirmed only `pending` redemptions, so the code stayed
free for one use more.

The Library's fix could not be used here, because both reasons for giving a
slot back wrote `released`:
- an enrolment is handed back to every retry, so a `released` row on it
  could be an earlier attempt's;
- it could also be a refund's.

Re-confirming such a row could count one purchase twice, or undo a refund.

The two are now told apart:
- **Abandonment** writes `abandoned`: the prune, an expired Bookstore checkout,
  a payment that could not start.
- **A refund** keeps `released`.
- **When a payment lands**, its pending row is confirmed if there is one.
  Otherwise the latest `abandoned` row is: one payment, one use.

A refund's row is never touched. The course webhook now confirms the same way
the Library's does (`AbandonedIsNotRefundedTest`).

### Accepting the Vendor Agreement lands on a 404 — **fixed (2026-10-09, STATUS §5pm)**

`checkout.mjs` scored 32/34, on `main` as on W1's branch, from a fresh seed.
Its two reds were a real defect:
- The portal posts the agreement to `/vendor/agreement`, with no language
  prefix. `acceptAgreement` then redirects to `route('vendor.index')`, which
  in that request is `/vendor`.
- Since the ID-card scan (#670, 2026-10-03), `public/vendor/` was a folder
  holding the scanner's files (`public/vendor/tesseract`).
- A real folder answers before the front controller. `php artisan serve`
  gives 404. `public/.htaccess` sends nothing that is a folder (`!-d`) to
  `index.php`, so Apache answers from the folder: a 403 under
  `Options -Indexes`, or a listing of the scanner's files where listing is
  on.
- The acceptance was saved, but the seller was left looking at the
  agreement.

Every bare `/vendor` met the same folder:
- the portal's Home link on its other pages;
- its product search and paging;
- *Open your shop portal* on the application page;
- the link in every seller's notice.

`vendor.mjs` was 30/32 on `main` for the same reason.

The scanner's files now live in `public/ocr/tesseract`. A guard
(`PublicFilesTakeNoAddressTest`) fails CI when a file or folder in `public/`
shares its name with a route, unless it is listed with why.

### `/robots.txt` was Laravel's default file, not the app's — **fixed (2026-10-09, STATUS §5pm)**

The same guard found `public/robots.txt`, the framework's *allow everything*
default. It answered `/robots.txt` before the app's route could, so crawlers
never saw the route's `Sitemap:` line or its `Disallow` list.

The file is gone, and the localization package now leaves `/robots.txt` alone
rather than sending it on to `/en/robots.txt`. The route answers at the root.

## Found by the Library's language walk (2026-10-09)

### A wallet payment refused for too small a balance leaves its purchase behind — **fixed (2026-10-09, STATUS §5pl)**

A reader who pressed *Pay with wallet* on a Library item with less in the
wallet than its price was refused (*Insufficient wallet balance.*), and
nothing was paid. But `StartLibraryCheckoutAction` wrote the purchase, and
any discount code's redemption, before it asked `DebitWalletAction` for the
money, and nothing rolled them back when the debit refused. The purchase
stayed `pending` for good, and My Library listed it (*MVR 50.00 —
pending*). The redemption counted against the code's limits, so a code good
once per reader was spent.

`StartCourseCheckoutAction` had the same order. It left a pending enrolment,
which holds a seat, and the redemption, until the hourly prune cancelled the
enrolment a day later.

Both now write the purchase or enrolment, the redemption, the debit and the
grant or activation in one transaction, as the Bookstore's checkout already
did. `RefusedWalletPaymentLeavesNothingTest` pins it, and
`wallet-refusal.mjs` walks it (8/8; `main` 7/8).

## Found by the lesson player's language walk (2026-10-08)

### A lesson with a flashcard block was a blank page — **fixed (2026-10-08, STATUS §5ox)**

Since §15.3's text settings reached the lesson player (2026-09-13, #301), the
flashcard view spread a `textProps` that only existed in the block view around
it. Rendering a flashcard threw `ReferenceError: textProps is not defined`, so
any lesson with one — for every learner, in every language — opened to an
empty page. The tests read the published snapshot, not the drawn page, and no
walk planted a flashcard. The player now hands the card its text settings, and
`SmokeMarkerSeeder` puts a flashcard on SMOKE-Lesson; with the old player
back, the language walk fails both lesson pages on that error.

### The walks read three of the learner's codes as words — **fixed (2026-10-08, STATUS §5ox)**

`arabic.mjs` read the skill reports for `reading` and the activity for
`scored`. Since the office's report (CT6a) and the learner's (CT7a) named the
skill *Reading*, its last two steps had failed; `learn.mjs` and `assess.mjs`
would have failed the same way once the attempt's state was named *Marked*.
All three read the named words now.

## Found while scoping the assessment player's translation (2026-10-08)

### A matching question saved from the bank lost its pairs, and a marked one blanked the page — **fixed (2026-10-08, STATUS §5ow)**

The bank's form suggests a "match pairs" key as `{"1": "Alif", "2": "Baa"}`,
and `SaveQuestionAction` stored only its values, `["Alif", "Baa"]`. So every
matching question written in the bank reached a learner as an ordering, with
Up and Down buttons, and the pairing was gone. Once the pairs were kept, the
next fault was in reach: with answers shown, the learner's page joined the
key as a list and threw, leaving a blank page. The bank keeps a pairing now
and refuses one keyed 0, 1, 2…; the player writes a pairing as
`A = Alif, B = Baa` and an option by its label. Questions saved before the fix
keep their lost pairing until an author enters the key again.

## Found by the course-screens language walk (2026-10-08)

### A save on a Dhivehi or Arabic page answered in English — **fixed (2026-10-08, STATUS §5os)**

The Inertia screens send their forms to addresses without a language
(`/catalog/glossary`, `/quran/mushafs`), and LaravelLocalization leaves POST,
PUT, PATCH and DELETE alone (`httpMethodsIgnored`), so those ran in the
default language. Every translated "saved" message the course screens gained
in C19 came back in English, though the page the person returned to was in
their language. Found when a mushaf uploaded from the Dhivehi form said
*Mushaf created.* A change sent to a bare address now takes the language of
the page it came from (this site's Referer), or else the session's. Blade
forms were never affected: they post to `route()` addresses, which carry the
language.

Laravel's own validation messages were English in every language, because
there was no `validation.php` in `resources/lang` — **fixed (2026-10-08,
STATUS §5oz)**. The learner's own refusals are in the page's language since
STATUS §5pb, the course authors', markers' and certificate office's since
STATUS §5pc, and the offerings' and the Qur'an component's since STATUS §5pd
(BACKLOG C19). The Library's writers' and reviewers' since STATUS §5pe
(BACKLOG C20), and the Library office's since STATUS §5pf. The public
site's front door (header, footer, home, error pages, admissions, contact)
reads in the page's language since STATUS §5pg, and the course catalogue and
a course page since STATUS §5ph, and its events (registering included),
news, about and other pages since STATUS §5pi, the daily reminders and the
certificate check since STATUS §5pj, and the Library's shelf, an item, the
reader, My Library, the wallet and gift cards — the checkout's, the wallet's,
the gift cards' and the payment start's refusals among them — since STATUS
§5pk. The console commands stay English.

## Found by the middle-name walk (2026-10-08)

### Saving a student's profile unlinked their sign-in and wiped their email, passport and notes — **fixed (2026-10-08, STATUS §5oo)**

The office's *Save profile* on a student's page set `user_id`, `email`,
`passport` and `notes` to NULL, because the controller merged every
optional key into the request as empty whether the form sent it or not, and
the profile form sends none of those four. A learner lost their portal to an
edit of their name. Only the keys the request carries are normalised now.
Rows saved before the fix are not restored — nothing recorded the old
values; with no real students yet, only test rows can be affected.

## Found by the owner's live walkthrough (2026-10-03)

The record is STATUS §5nw; the plan is BACKLOG C16.

### Deleting a course the website had shown answered 500 — **fixed (2026-10-03, STATUS §5nx)**

Publishing a course makes its self-learning offering, and
`course_offerings.course_id` restricts the delete; `DeleteCourseAction`
counted enrolments, attempts, progress, certificates and payments but not
offerings, so Delete on any published course was a foreign-key error.
Found by the new `cms-courses.mjs` walk. Offerings are a dependent now: a
published course is kept, soft, and the flash says what it holds.

### The CMS course form asked for a slug and a cover URL — **fixed (2026-10-03, STATUS §5nx)**

The owner: "Slug * what is this?", "Cover Image URL *", "there is no cat".
The address fills from the title, the cover is an upload, categories have
a screen, and a course is published to the website from the list.

### Twelve staff screens had no door — **fixed (2026-10-03, STATUS §5nw)**

The class directory, the promotion wizard, the bank-statement import, the
Qur'an oversight report, the Qur'an teacher's assignments and milestones,
the Library office's insights, promotions, reviewers and settings, the news
categories and the password screen were reachable only by their address.
Every one is in `NavigationMap` now, and `StaffScreensHaveADoorTest` keeps
it so (`docs/ADMIN_PANEL.md` §8).

### A system admin had no Admissions — **fixed (2026-10-03, STATUS §5nw)**

Enrolments and payments were the School workspace's only, so the owner,
holding `super_admin` alone on the live host, could not find them. The
Institute holds Admissions too; the route gate decides who opens it.

### `/en/catalog/courses` answered 404 to the owner, signed in, on production — **open**

Reported 2026-10-03 during the walkthrough. Signed out the host answers 302
to the login page, as it should; locally the page answers 200 for a system
admin. Not reproduced. Possible causes to check on the host: a stale route
cache (`route:cache` is never to be run there, but a leftover
`bootstrap/cache/routes-v7.php` would do this), or the request going to the
public site's `courses` route under a different host. Until it is seen again
the catalogue is reachable from the School workspace's Catalog group.

**Looked at again 2026-10-21 (STATUS §5ul).** Nothing in the code answers
404 there: the route needs a role (403 otherwise), and the controller checks
`courses.manage` (403). Two findings:
- **A leftover route cache cannot outlive a pull:** the pull line has run
  `route:clear` since 2026-10-03.
- **System Settings now says so in red** (*The routes are cached on this
  host…*) if a cached route file is ever there. *Clear all caches* removes
  it.

If the 404 is seen again, the owner should note the full address and the
account, and look at System Settings.

## Found by the admin-panel performance and phone audit (2026-10-02)

The record is `docs/ADMIN_PANEL.md` §7 (P1–P8, M1–M9); the plan is BACKLOG
C15. Listed here: what was a defect, and what is held with a reason.

### The peer reviewers page was wider than a phone — **fixed (2026-10-02, STATUS §5nk)**

`/admin/library/reviewers` measured 79 px wider than a 390 px phone, so
Safari would zoom the page out: the Remove column's `sr-only` heading is
positioned and the table's scroller was not, the shape of §5jq's enrolments
list. It shipped on 2026-09-29 (R3b) and the phone sweep did not see it,
because `admin-mobile.mjs` listed the 40 screens of 2026-09-28 and none of
the ten added since. Fixed with `relative` on the scroller; the sweep now
carries all 50 admin screens, so the next new screen is measured on the
day it ships.

### One script carries every page — **fixed (2026-10-02, STATUS §5nl, C15 slice 1)**

`app.jsx` resolves pages eagerly, so every visitor downloads all 247 page
components (1,743 KB; 368 KB Brotli) before the first screen draws, and
again after each deploy. Not a defect in behaviour; the largest cost on a
phone. Lazy chunks are a one-line change verified by the build and the
sweeps.

### Most admin tables need a sideways swipe on a phone — **fixed (2026-10-02, STATUS §5nr, §5ns, §5nt)**

26 tables on 21 screens; on Manage users the Roles & access and Delete
actions sit 443 px past the edge. Formerly ADMIN_PANEL L15 ("the usual
pattern"); with `.table-stack` in the stylesheet since §5js it is now a
`data-label` per cell, one group of screens per PR. Three PRs (slices
6b, 6c, 6d) stacked every one of them; `admin-mobile.mjs` reports no
sideways scrolling on any of its 50 screens.

### Two writes on every page view, with no pruning — **fixed (2026-10-02, STATUS §5nn, C15 slice 3)**

`TrackUserActivity` inserts a `user_activities` row and upserts
`dashboard_analytics` inline on 943 routes, after the response is built and
before it is sent; a stall there holds the page. One screen reads either
table. To move after the response (`terminate()`) and prune at 90 days.

## Found by the owner on a phone (2026-10-01)

- **A shop's own colours never reached its page; presets did** — **fixed
  (2026-10-02, STATUS §5mz)**. A hand-picked background left the text on it
  unreadable, so Publish was disabled by a pair the vendor never touched.
  The designer now picks readable text as they pick, checks live, and
  offers *Make it readable*. The publish rule is unchanged.

- **Log out from the shell drew the home page in a modal over the shell** —
  **fixed (2026-10-01, STATUS §5mw)**. The Inertia logout followed a
  redirect to a Blade page; the controller now answers an Inertia request
  with `Inertia::location('/')`. The session had ended either way.

## Found by the Bookstore storefront walks (2026-10-01)

- **Every saved form showed its "Saved" twice** on the Inertia screens —
  **fixed (2026-10-01, STATUS §5mu)**. `AppShell` has printed the flash
  under the title since the shell existed, and 48 pages printed it again
  below. The pages' copies are gone; the shell's bar carries the test id.
- **The browser could cache nothing**, not even the built CSS and JS —
  **fixed (2026-10-01, STATUS §5mu)**; Bookstore audit finding 26.

## Found by the news editor slice R4 (2026-09-29)

- **The public site is always left-to-right** — **fixed (2026-09-29, STATUS
  §5lp; the owner: "do it")**: the layout sets `dir` from the language, the
  public views use logical classes, and `public-rtl.mjs` walks it. The record
  below is the finding as it stood. (was: open, P2). The public layout
  (`resources/views/public/layouts/public.blade.php`, line 2) writes
  `dir="ltr"` whatever the language, so `/dv/...` and `/ar/...` pages lay
  out left-to-right. The Inertia shell and the reader do switch. Setting it
  from the locale is a one-line change, but it flips every public page at
  once — the header, the product tiles, the footer, the bottom bar — so it
  wants its own slice with a walk at phone and desk width in both scripts,
  not a side-effect of the news editor. The owner may also have wanted LTR
  on purpose (the site's Dhivehi and Arabic text is set `dir="auto"` where
  it matters).
- **Event, gallery and news links passed the language where the id
  belongs** — **fixed** (news in R4; events, gallery, contact and
  admissions in STATUS §5ku). `route('public.events.show',
  [app()->getLocale(), $event->id])` builds `/en/events/en?5` — the locale
  is already a URL default, so the first positional value filled
  `{event}`. Every event and gallery link on their list pages, and the
  event registration form's action, led to an error; nobody could register
  for an event from the website. News had the same fault, found by R4's
  walk. §5ku also found that the event page read its address by id only
  while the home page, the search and the .ics file linked by slug, and
  that the events route printed any exception's message as a 500.
- **`@context` in JSON-LD is a Blade directive since Laravel 12** (fixed in
  R4). The news and event pages answered 500 whenever there was one to
  show; escaped as `@@context`.

## Found by the Bookstore audit (2026-09-26)

### Deleting a customer or a vendor would take their orders and money records with them — **fixed (2026-09-27, STATUS §5ii)**

**Fixed**: migration `2026_09_27_000003` re-creates twenty-one money-table
foreign keys `restrictOnDelete` — payments, the wallet and its ledger,
gift-card orders and redemptions, refunds, the Bookstore's checkouts,
orders, earnings and payouts, the Library's purchases and writer earnings
and payouts — so the database refuses a delete while money hangs off the
row, whatever code asks. `DeleteUserAccountAction` counts those tables
first and deactivates instead, so the office never meets the refusal as an
error. `MoneyTablesRestrictOnDeleteTest`. The record below is the finding
as it stood.

`bookshop_checkouts.user_id`, `orders.user_id` and the `vendor_id` foreign
keys on `orders`, `vendor_earnings` and `vendor_payouts` are
`cascadeOnDelete` (B2, B6). Nothing deletes a user or a vendor today —
accounts are deactivated, shops suspended — and Finance's
`payments.user_id` cascades the same way, so the Bookstore followed the
platform's precedent. But a paid order or an earning that vanishes with
its person is against the spirit of rule 12 (money records are kept, not
dropped). **Fix**: one additive migration, platform-wide, that re-creates
those foreign keys `restrictOnDelete` (payments, the wallet ledger,
orders, checkouts, earnings, payouts) so a delete is refused while money
hangs off the row. Not a Bookstore-only change, so not done in the audit
(BOOKSHOP_PLAN §15 finding 7).

### A suspended shop's owner cannot move its orders in flight — **softened (2026-09-29, STATUS §5lo): the office can now *pause* a shop instead**

**Built**: `paused` beside `active` and `suspended`. A paused shop sells nothing
— its page, products, cart adds, listing and API all lose it — but its
people keep the portal, with a banner saying why, and finish the orders
already paid. Suspended still shuts the portal, as a stop. The record below
is the finding as it stood.

Suspension shuts the portal (BOOKSHOP_PLAN §15 finding 8). Orders already
paid at that moment can only be refunded or cancelled by the office from
`/admin/bookshop`. If a shop needs to stop selling but finish delivering,
a `paused` vendor status (portal open, products hidden) is one enum value
and one query clause.

## Found by the admin-panel audit (2026-09-26)

Full record: `docs/ADMIN_PANEL.md` §3. Fixed in the same PR: the Inertia
shell's missing admin links, four listings without CSV, the unguarded
`users:clear-non-admin`, the uncapped prayer-times upload, the phantom
`super_admin@` account in the auth guide.

### Enrolment decisions record no actor — **fixed (2026-09-27, STATUS §5ih)**

Activate, reject, suspend, reinstate and the access window on
`/admin/enrollments` wrote the status and nothing about who decided or
when; `reject` wrote it straight from the controller. Refunds, manual
payments and wallet credits do record the actor. **Fixed**: an additive
`decided_by_user_id` / `decided_at` / `decision` triple on
`course_enrollments` (rule 9), stamped by the five Actions (`reject` and
the access window moved into Actions of their own), shown as "Last
decision" on the enrolment page and carried in the CSV; the payment
webhook's activation stamps nobody, because the system decided. The last
decision is kept, not a log — a general activity log of admin writes is a
separate, platform-wide decision (only behaviour records and exam status
carry audits today).

### The CMS, instructors and enrolments are gated by role alone — **decided and fixed (2026-09-27)**

`admin/public-site/*`, `admin/instructors/*` and the non-money half of
`admin/enrollments/*` carried `role:super_admin|admin|headmaster|supervisor`
and no permission, while the Blade nav showed *Website CMS* to `super_admin`
and `admin` only — so a headmaster or supervisor could edit the public site
by URL. **Decided with the workspaces (ADR-040 slice 2, STATUS §5ie)**: the
website, its instructors and prayer times are the system admin's, so those
groups admit `super_admin` alone; admissions admit `super_admin`, `admin`
and `headmaster` (item 12). The roles now say who runs what, so a `can:`
per group was not needed; `daily_content.*` and `prayer.manage` stay
granted to the headmaster and supervisor in the seeder but no route admits
them there any more (BACKLOG C10, the role-matrix tidy-up).

## Found by the bookstore's B3 walk (2026-09-26)

### Ten cart adds in a minute got the checkout refused (429) — **fixed for the bookstore (2026-09-26); everywhere else (2026-09-27, STATUS §5ik)**

Laravel's plain `throttle:N,1` keys on the signed-in user alone
(`ThrottleRequests::resolveRequestSignature`), not on the route, so every
route with a plain throttle shares **one counter per person**, each checking
it against its own limit. A customer who put ten or more things in the cart
within a minute (`throttle:60,1`) was then refused at checkout
(`throttle:10,1`) with a bare 429. The B3 walk found it by running the
checkout walk back to back: intermittent, at a different step each time.

**Fixed for the bookstore**: each of its seven limits now names its own
prefix, the third argument (`throttle:60,1,shop-cart`,
`throttle:10,1,shop-checkout`, …; `routes/web_public.php`).
`BookshopCheckoutTest` fills twelve cart lines and checks out, and fails with
a 429 on the old routes.

**Fixed everywhere else (2026-09-27, STATUS §5ik)**: the other twenty-nine
plain `throttle:N,1` strings (library checkout and reader, wallet redeem,
gift cards, course waitlist and syllabus, the whole course registration
flow, event registration, the SMS opt-outs, the learner uploads, e-mail
verification, the BML webhook, certificate verify, the prayer-times API)
each carry a prefix of their own now. The registration flow was the worst
of it: start, verify, enrol and confirm all shared one counter of ten a
minute, so a registrant who fumbled the form a few times was refused the
OTP check itself. `RouteThrottlesCarryPrefixesTest` reads every registered
route and fails on the next bare numeric throttle, and posts the
registration start until it is refused to show the verify step is not.

The record below is the finding as it stood: about thirty other routes used
a plain `throttle:N,1` (library checkout, wallet redeem, gift cards, course
waitlist and syllabus, the public forms), so they still shared one counter
per person or IP — a parent who sent several forms and then bought a book in
the same minute could be refused. Not done in B3: outside its scope (rule 1).

---

## Found by the Library completion audit (2026-09-25)

### A PDF uploaded to the Library could not be read — **fixed (2026-09-25)**

**Severity:** a book the office uploaded as a PDF, with no HTML body, was
listed with *Read online* and opened to "This item has no reader pages
yet" — for a paid item, after payment. The original was stored privately
(correct) and never read; pages came only from the body's page-break
markers.

**Fix (STATUS §5gl):** pages are extracted from the PDF on save by a
pure-PHP reader (`App\Support\Pdf`) behind `PdfPageTextExtractor`; the
body wins when both exist; a scan yields no pages and the uploader is told
at save time. **Production, once after deploying:**
`php artisan library:sync-pages` rebuilds pages for every item that has a
PDF and no pages.

### A library buyer got an "Enrollment confirmed" email — **fixed (2026-09-25)**

**Severity:** confusion, and a wrong message to the office. Since L3 every
confirmed payment raised the enrolment notice: the payer received
*Enrollment confirmed* with an empty course table and an SMS, and the office
received *new enrolment* mail and SMS for a book. Found by the gift card
purchase slice, which would have sent the same. **Fix (STATUS §5gn):**
`RaisePaymentNoticeReady` raises the notice only for payments that carry a
course; library items and gift cards have their own listeners.

### Nothing linked a signed-in reader to the Library — **fixed (2026-09-25)**

`/my-library` and `/my-wallet` were addresses to type. The shell's *Mine*
group and the public site's account menu now carry them (STATUS §5gn). Since
SIGN_IN_PLAN ID1 the group is *Personal*, every workspace's last, and its
Blade pages open as full pages rather than in a modal (STATUS §5jz).

### PDF text extraction has known limits — narrowed (2026-10-20, STATUS §5tg, §5tr)

- ~~A two-column page reads across the columns, not down them.~~ **Read
  column by column since B2** (STATUS §5tr), a spanning title first. Three
  or more columns are treated as a table and read row by row.
- Producers that write right-to-left text glyph-reversed: **Arabic** in
  presentation forms is put back in order since B2, judged by its letters'
  shapes. **Thaana** has no positional shapes to judge by and stays as
  written. Browser-printed PDFs read correctly in English, Arabic and
  Dhivehi. **Spot-read page one of a Dhivehi PDF before publishing it**;
  if it reads wrongly, paste the text into the body, which always wins.
- ~~A scanned book is pictures: no text.~~ **Read by text recognition
  since B1** (STATUS §5tg), where the host has Tesseract and the switch is
  on; otherwise as before.
- Page *images* (§36's other option) are not shown to readers. The reader
  serves text by design.

`--all` on `library:sync-pages` rebuilds every item after the extractor
improves.

## Found by owner decision 13 (2026-09-25)

### A stranger could link themselves to a real pupil from the public form — **fixed (2026-09-25)**

**Severity:** disclosure of a child's records to somebody outside the
family. The public registration form links the registering account to the
child it names, matching an existing pupil by ID card number. The link's
`verification_status` existed and the office could set it, but nothing
read it, so anyone with a phone could register a "child" under a real
pupil's number and then read that pupil's attendance, invoices and
messages, receive their absence SMS, and book a meeting about them.

**Fix (STATUS §5gk):** verification is a gate. Every family-facing resolver
goes through `VerifiedGuardianLink`; existing links were backfilled
verified; the office's own attach verifies as it goes; a self-registered
link starts unverified and shows as *awaiting the office* until a member
of staff verifies it on the pupil's Guardians tab. The office finds them
with the *Awaiting parent verification* filter on the student directory.
`GuardianLinkGateTest` pins each door; `family.mjs` walks the loop.

## Found by Deploy 3 slice 2 (2026-09-25)

### A child's login, made at registration, was never linked to the child — **fixed (2026-09-25)**

**Severity:** a family is told their child has an account and the child
cannot use it. When a parent registers a new child and sets a password,
`EnrollmentService` created the child's user, then copied the parent's
verified mobile onto it as a contact. A number belongs to one account
(`user_contacts_type_value_unique`), and registration requires a verified
contact, so for every parent who verified by mobile the copy failed. The
exception was logged and swallowed, the new user was left behind with no
student attached, and nothing on screen said so.

**Fix:** the copy is gone, because it was never needed. The forgot-password
page already finds a child's student record, then its guardian, then the
guardian's verified mobile. The user, its role and the link to the student
are now written in one transaction. `RegistrationWritesStudentsOnlyTest`
registers a child with a password, checks the login is on the student, and
requests a reset by the child's ID card to check the code goes to the
parent's phone.

### A registrant who leaves gender empty is recorded as male — **fixed (2026-09-27, STATUS §5jp); gender stays optional on the public forms (owner, 2026-09-28)**

**Severity:** wrong data, small. The registration forms let gender be left
empty; `students.gender` was a required `enum('male','female')`. The dual
write filled the gap with `male`, and `RegisterCourseStudentAction` kept
that default. The honest fix was a nullable column plus every reader that
assumes a value, or a required field on the form.

**Fixed** the first way: `students.gender` and `teachers.gender` are
nullable (one additive migration, rule 9), `RegisterCourseStudentAction`
stores an empty answer as empty and `EnsureTeacherRowAction` gives a user
with no gender on file a teacher row with none. Every reader already coped
with an empty value (the enrolment page, the student pages, the CSVs) and
no view compared it. The public forms stay optional — **requiring the field
is the owner's call** — and the office's own student form still requires it.
`GenderIsNotInventedTest`.

## Found by the gate card slice (2026-09-24)

### The QR on certificates and ID cards cannot be scanned — **fixed (2026-09-25)**

**Severity:** a promise on paper that does not work. `App\Support\Services\StudentNumberQr`
draws the three corner squares of a QR code and fills the rest with hashed
bits; it is not a QR encoding. `IssueCertificateAction` prints it as the
certificate's *scan to verify* code and `GenerateIdCardAction` prints it on
the ID card. Checked 2026-09-24 with a real decoder (`jsQR`, the one the gate
uses): the generator's code for `https://akuru.edu.mv/verify/ABC123` does not
decode at all; a genuine QR of the same address decodes at once. So nobody
has ever been able to verify a certificate by scanning it.

**Why not fixed in that slice** (rule 1): the gate cards draw their QR in the
browser with the `qrcode` package; certificates and ID cards are
server-rendered documents, so the fix needs a real encoder on the server.
Composer's GitHub-hosted QR packages were unreachable from the agent sandbox
that day (its GitHub access is scoped to this repository), which is also a
question for the fix: a pure-PHP encoder vendored in, or the package added by
someone with normal network access. The test to write first is a round trip:
encode, render, decode, compare.

**Fix (STATUS §5gi):** a small pure-PHP encoder in the app,
`App\Support\Qr\QrMatrix` (byte mode, level M, versions 1–10), behind the
same `StudentNumberQr::svg()` both documents already call. Its output matched
the npm `qrcode` package module for module in 64 comparisons across
versions 1–10 and all eight masks; `QrCodeTest` keeps a representative set as
a fixture. The certificate walk now decodes the printed QR with `jsQR` and
sends the stranger wherever it points, and it fails on the old generator.

## Found by the navigation slice (2026-09-24)

### Any parent or student can open the whole school's attendance report — **fixed (2026-09-24)**

**Severity:** disclosure. `RoleSeeder` grants the `parent` and `student`
roles `view_attendance`, and `AttendanceReportController::index` admits
`view_attendance || manage_attendance`. So a family signed in to the portal
can type `/academics/attendance` and read every pupil's rows, the chronic-
absence list and the unexcused list for the school. Found by
`NavigationIsGroupedByRoleTest`'s open-every-link check the day the shell
began hiding links people cannot open — this one it *could* open (STATUS §5ga).

**Fixed** in the slice after (STATUS §5gb): `AttendanceReportController`
gates the report and both CSVs on `manage_attendance || registers.manage` —
every staff role holds one, no family role holds either.
`AttendanceReportIsStaffOnlyTest` seeds the real roles and reads a parent
and a student refused (each still holding `view_attendance`) and all five
staff roles admitted. The navigation hint mirrors the new gate.

## Found by the 2026-09-12 audit

### A full class could be oversold from the admin screen — **fixed (2026-09-13)**

**Severity: P1 — wrong data (a class over its own limit), one click deep.**

`AdminEnrollmentController::activate()` was `$enrollment->update(['status' =>
'active'])`: no Action, no seat check. `rejected`, `cancelled` and `suspended`
are not occupying statuses, the Blade screen offers "Activate enrolment" on
anything not already active, and one click moved a row into an occupying status
without consulting the limit.

`SuspendEnrollmentAction::reinstate()` **already did the check**, with a comment
explaining why. The same crossing was guarded on one route into `active` and not
on the other.

`ActivateEnrollmentAction` (Courses) now charges only the crossing — a `pending`
enrolment already holds its seat and must not be charged twice, or every
activation on an exactly-full class would be refused. Both paths now reserve and
save in one transaction, which `EnforceSeatLimitAction`'s docblock requires and
`reinstate()` was not doing.

### An abandoned checkout burned a discount code for good — **fixed (2026-09-13)**

**Severity: P2 — a family loses a discount they never used.**

`RecordDiscountRedemptionAction`'s docblock describes `RELEASED` as the state
for a failed payment, *"so usage limits never leak from abandoned checkouts
forever"*. **Nothing ever wrote it** — `transition()` was only ever called with
`'confirmed'`, and there is no payment-failed event in the system.

`ResolveDiscountAction` counts pending and confirmed against `usage_limit` and
`per_user_limit`, so opening checkout and closing the tab spent the code, and a
100-use code ran out after 100 attempts.

`akuru:prune-expired` now releases the pending redemptions of the enrolments it
cancels and deletes. Confirmed ones are left alone.

### The admin enrolment screen could not show a refusal — **fixed (2026-09-13)**

**Severity: P3 — confusion, but it hid the two fixes above.**

`admin/enrollments/show.blade.php` rendered `session('success')` and not
`session('error')`. `suspend()` and `reinstate()` have returned
`back()->with('error', ...)` since they shipped, so a refused action redirected
to a page that said nothing. Found by walking the seat fix, not by reading.

### A salary deduction decided by a substring of a free-text note — **fixed (2026-09-13)**

**Severity: P1 — wrong money, on a payslip.**

`leave_types.paid` is a boolean. `ApproveStaffLeaveAction` had it in hand and
spent it writing an English sentence into `staff_attendance.remarks`
("Approved unpaid leave"), and `CountUnpaidLeaveDaysAction` read it back with
`where('remarks', 'like', '%unpaid%')->count()`. That count multiplies
`basic_salary / working_days` onto a payslip.

Three failures, all confirmed by tests that fail against the old code:

1. **A half day cost a whole day's pay.** `'Half-day unpaid leave'` matches
   `%unpaid%`, and `count()` counts rows. The half that `CountLeaveDaysAction`
   and the leave ledger are both careful about was dropped at the only point
   where it cost money. On a 10,000 salary: **454.55 deducted instead of
   227.27.**
2. **The platform is trilingual.** A remark in Dhivehi or Arabic never matched,
   so unpaid leave silently became paid.
3. **Any note containing the word deducted a day** — including one saying the
   leave was *not* unpaid — and editing a note changed someone's salary.

This was the **only** place in the application where business logic read a
free-text field with `LIKE` (the one other match is a CLI search).

Fixed by carrying the fact: `staff_attendance.leave_paid` and
`leave_day_fraction`, written by the approval action and read by the counter
(rule 11). Additive migration + exact backfill — the four strings were
machine-written, so half-days recover precisely — then the reader switched
(rule 9). `remarks` keeps every word it had and is a note for a human again.

Walked in Chromium (2026-09-13) with `PAYROLL_ENABLED` on locally: a half-day
unpaid leave gives Aishath Shifa gross **10,000.00**, net **9,072.73** on
`/en/hr/payroll`. Before the fix, net was 8,845.45.

**Still open (owner question, not a defect):** `CountLeaveDaysAction` counts
**calendar** days, so leave spanning a weekend or a public holiday spends
entitlement on days nobody works. The system knows its holidays —
`calendar_days` and `AutoFillHolidayStaffAttendanceAction` — but no spec says
whether leave is counted in calendar or working days, so this was not changed.
**Decided 2026-10-21 (ADR-045, STATUS §5um):** leave is counted in working
days. The weekend and the calendar's holidays are left out, and
`HR_LEAVE_COUNTS=calendar` switches back.

### Two percent fee adjustments billed a family minus 200 — **fixed (2026-09-13)**

**Severity: P1 — wrong money, on an invoice a parent receives.**

`ApplyFeeAdjustmentsAction` reduced the base by the discounts already on the
invoice **for fixed adjustments only**. Percent adjustments each computed
against the full gross, so two approved ones stacked past 100%:

| | Before | After |
|---|---|---|
| Subtotal | 1000.00 | 1000.00 |
| Scholarship 60% | 600.00 | 600.00 |
| Staff-child 60% | 600.00 | 240.00 *(60% of the 400 that is left)* |
| **Total** | **−200.00** | **160.00** |

Neither adjustment is exotic. A school that employs parents issues both.

A negative invoice is not a rounding complaint: it is a bill saying the school
owes the family money, and it feeds arrears and collections totals as a
negative, understating what the class actually owes.

The existing test used one valid percent adjustment and one fixed — the second
percent adjustment in the fixture sat outside its validity window — so the case
was never exercised.

The fix applies the same remaining-base rule to both bases, which is what the
fixed branch already assumed. `$already` counts every discount on the invoice
rather than only those the adjustment's item types would have matched, because
adjustment lines carry no `fee_item_id` and cannot be attributed back to a type;
with mixed scopes that under-discounts rather than over-discounts, which is the
direction to err in, and it is the trade the fixed branch was already making.

Two tests: the stacking arithmetic (840 / 160), and the invariant on its own —
three 90% adjustments still cannot make the total negative.

Walked in Chromium (2026-09-13), `/en/finance/invoices`: Fatima Yoosuf, with
both adjustments, **240.00** against 1500.00 for her classmates. Before the fix
her row read **−300.00**.

### Every term grade was deflated by the part of the year that had not happened — **fixed (2026-09-13)**

**Severity: P1 — wrong data (grades), on report cards parents download.**

S3_SPEC §S3.3: *"exempt excluded from averages, absent counts as 0 unless
setting says exclude."* Excluding something from an average means taking it out
of the **divisor** too. `ComputeTermGradesAction::student()` accumulated
`$usedShare` and then tested it only for zero, so an excluded exam's weight was
scored as nothing — arithmetically identical to scoring zero.

Three consequences, in increasing order of how often they happen:

1. **`is_exempt` did nothing.** A pupil exempted from an 80%-weight final who
   scored full marks on the 20% quiz was given **20%** for the term.
2. **The `exams_exclude_absent` setting did nothing.** With it on or off, an
   absent pupil got the same number.
3. **The ordinary case.** A scheme gives weight to exam types that have not
   happened yet — the default scheme puts 40 on the Final, 30 on the Midterm,
   10 quiz, 10 assignment, 5 practical, 5 oral. Publish the Final and nothing
   else, and every pupil in the class is multiplied by 0.4. **90/100 became
   36% and grade E — a fail.**

The repo's own tests recorded all three as correct, with the grade letter next
to them: `WeightSchemePersistTest` asserted `36.0`, `'E'`, and a report card
containing `>E<` for a child who scored 90.

`student()` now renormalises to the share that actually counted. When nothing is
excluded the factor is 1, which is why no ordinary fully-examined term changes.
Components carry `effective_share` alongside the scheme's `share`, and a test
pins that the breakdown still sums to the term percent — S3.4 calls that json
"per-exam breakdown for transparency", and parts that do not add up to the whole
explain a number the pupil did not get.

Walked in Chromium (2026-09-13), `/en/exams/gradebook` for Grade 5 / Quran
Memorization / Term 1, one published Final out of six weighted types:

| Pupil | Mark | Term % | Grade | Rank |
|---|---|---|---|---|
| Fatima Yoosuf | 90.00 | **90.00** | **A** | 1 |
| Hussain Shareef | 55.00 | 55.00 | C | 2 |
| Aisha Mohamed | 30.00 | 30.00 | E | 3 |

Before the fix those three read 36.00, 22.00 and 12.00 — all grade **E**.

### Two guardian↔student pivots, and the product wrote the wrong one — **fixed**

`guardian_student` is the live pivot: every notification listener (absence SMS,
behaviour SMS, exam results, report cards) and eleven People actions — the
collection policy, financial responsibility, guardian access — read it.
`student_parent` is a second pivot that **nothing in the application wrote**.

`User::schoolChildren()` read the dead one, through
`ParentGuardian::students()`. Its only caller,
`ParentHifzDashboardController`, turns an empty child list into `abort(403)` —
so **every parent the product itself had linked was refused their own child's
Hifz dashboard**. `HifzScopeService::parentChildIds()` had the same bug, so
`canAccessStudent()` refused them a second time.

It looked like it worked because `HifzDemoSeeder` was the single writer of
`student_parent`: the demo parent could open the screen and nobody else could.

Fixed by adding `ParentGuardian::children()` over `guardian_student` and
pointing both readers and the seeder at it. `students()` is marked deprecated
rather than deleted, and the table is left populated — rule 9 does not drop a
populated table in the deploy that stops using it. Removing it is a Deploy-3
cleanup item.

**Found by a positive control, not by the guard.** The cross-role test asserts
that no family sees another's child; that assertion passed while every parent
screen was 403ing, because a page nobody can load leaks nothing. The assertion
that caught it is the one requiring each caller to have seen *their own* child
somewhere — without it the whole sweep was vacuous for parents.

---

### Certificate template bodies were sanitised by something that is not a sanitiser — **fixed (2026-09-14)**

**Severity:** stored XSS with privilege escalation. Found by sweeping every
`{!! !!}` in the Blade views and asking what sanitises each one on the way in.

`SaveCertificateTemplateAction` cleaned the body with
`strip_tags($body, '<p><br><strong><em><h1><h2><h3><span>')`. That removes
disallowed **tags** and keeps every **attribute** on the ones it allows, so
`<p onmouseover="…">` survived into
`documents/course-certificate.blade.php`, which renders it with
`{!! $body_html !!}` as HTML (ADR-012 — HTML is the production output).

`catalog.certificates.*` is open to **`course_creator`**, the lowest
content-authoring role; certificates are opened by admins, students and
families. Script in one runs with the reader's session.

**The same line had already been fixed once**, in
`ValidateContentBlockDataAction` (#280), and that fix left a comment in its own
file explaining exactly this. It did not travel.
`tests/Architecture/StripTagsIsNotASanitiserTest.php` now bans `strip_tags`
with a second argument.

**And a gate for the sink already existed and was green.**
`RawHtmlRendersAreDeclaredTest` declared the certificate view as
*"system-generated: template body and QR svg"* — true of the QR, false of the
body. It was keyed by file, one reason each, and that file has two sinks of
different kinds. The gate now takes one entry per **sink**, keyed by
expression; a reason must **name the write path** rather than assert that the
value is safe; and it sweeps **React as well as Blade** — it had never been
able to see `dangerouslySetInnerHTML`, and the new UI is React. Those four
sites were checked and are sound.

### The return URL could confirm a payment nobody paid for — **fixed (2026-09-14)**

**Severity: P0 — real money.** Found by auditing CLAUDE.md rule 12 clause by
clause: *"Access to paid anything depends on BML **webhook** confirmation,
never the return URL."*

`GET payments/bml/return` carries the middleware `['web']` and nothing else —
no auth, no signature, no ownership check, every value from the query string.
It did not set the payment's status directly, and the controller even said so
(*"Finalize server-side; ignores return URL state entirely"*). But it wrote
`bml_transaction_id` from `?transactionId=`, and `finalizeByReference` then
asked BML about **that** id and confirmed the payment if the answer was
"completed".

`BmlPaymentProvider::queryStatus` returned its own argument back as the
result's `merchantReference`, so the answer always agreed with the question,
and nothing compared the two. The verification was genuinely server-side. It
verified the wrong transaction.

**The attack:**

1. Start a real checkout and abandon it — a pending payment now exists with
   `bml_transaction_id` null.
2. `GET /payments/bml/return?ref=<own ref>&transactionId=<T>`, where `T` is any
   completed BML transaction, **most easily one of the payer's own earlier
   purchases**.
3. The id is stored, BML is asked about it, BML says "completed", the payment
   is confirmed, `PaymentConfirmed` fires, the enrolment activates, a receipt
   is written and the family is notified.

Pay once, then confirm everything afterwards for free.

**Fixed** — `queryStatus` now reads BML's own merchant reference out of the
response (`localId`, exactly as the signed-webhook path already did), and
`PaymentService::finalizeByReference` refuses any result that does not name
this payment. A result naming no payment is refused too: the field used to be
whatever we passed in, so "missing" and "matching" were indistinguishable.
The transaction id from the redirect is kept as an untrusted *hint* about
which question to ask, which is all it ever was. `queryStatus` also
`rawurlencode()`s the reference before interpolating it into the API path.

**A test was encoding the bug.** `PublicPaidCheckoutTest`'s fake provider
answered `merchantReference: $merchantReference` — the question repeated back
as the answer, mirroring the real provider. A fake that always agrees cannot
express the disagreement the bug lived in, so the reconcile test passed
throughout. It now looks up the payment that actually holds the id.

**Operator note.** If BML's get-transaction response does not carry a merchant
reference field, return-URL finalisation will now decline rather than confirm,
and payments will wait for the signed webhook. That is the correct direction
under rule 12 — the webhook is the authority — but it is a behaviour change
worth watching on the first real transaction.

### Any signed-in session could take an account over permanently — **fixed (2026-09-14)**

**Severity: P1 — account takeover.** Found by auditing the
`unguarded_write_routes` baseline's own reasons, entry by entry.

`POST account/set-password` changed the current user's password **without
asking for the old one**, while `ProfileController` requires `current_password`
on the app's other password route. One door locked, the other not.

The dashboard only offers that screen to an account with no usable password.
The **route** offered it to everybody — SPEC §44/§45 again, *"do not rely only
on frontend button hiding"*, the same class as the entry already in this file
about a route that relied on a hidden button.

So session access — a stolen cookie, an unlocked shared device, an XSS
anywhere — became **permanent takeover**: the attacker sets a new password
having never known the old one, and the owner is locked out.

**Fixed** — `current_password` is required unless `force_password_change` is
set, which is the genuine "no usable password" state:
`AccountResolverService` creates OTP-only accounts with a random 40-character
hash nobody holds and sets the flag. Those accounts cannot supply a current
password and are not asked for one. The form renders the field exactly when
the validation will demand it, so the screen never becomes uncompletable.

**And the banner that offers it never rendered.** `$hasPassword` was
`! empty($user->password)`; `users.password` is NOT NULL and OTP accounts
carry that random hash, so it was **always true**. The "Set a password for
easier login" prompt was dead UI — the feature was unreachable through its own
entry point, which is presumably why nobody noticed the route was open. Both
halves came from the same root: `force_password_change` is the flag that
records the state, and neither the banner nor the route consulted it.

### The same phone number was also enough to get signed in as them — **fixed (2026-09-14)**

**Severity: P0 — session takeover.** The second door, found by auditing the
rest of the same controller after the first.

`enroll` and `continueForm` both did `Auth::login()` straight off
`session('pending_user_id')` — which `start` writes when the code is **sent**,
from a phone number in a public request body. The `hasVerifiedContact()` check
came **after** the login and returned a redirect, and **a redirect does not
undo a login**.

Demonstrated: POST `start` with a victim's number, POST `enroll`, and the
session is authenticated as them while the screen says *"Please verify your
contact first."*

Same scope as the first: only accounts whose contact is not yet verified, since
`start` short-circuits a verified one.

**Fixed** — one `verifiedPendingUser()` helper, used by both, which returns the
pending account only if this session entered its code, and **does not sign
anyone in**. Starting a session is left to each caller, after its own checks.
Fixing one door and not the other is how a door stays open, so both went
together.

### `resume` is a 24-hour magic link — **recorded, no change; then closed 2026-10-03 (STATUS §5oa)**

**Closed:** the owner decided OWNER_ACTIONS 14 and C16 slice N5 rebuilt the link — asked for on the continue form, sent to the verified contact, a 40-character token whose hash alone is stored, 24 hours, spent on first use, and it **never signs anyone in**: opening it restores the chosen courses and asks for a fresh code. The three things below that were "worth an owner's eye" are all settled by construction. The record of what it was stays.

`courses/register/resume?flow=<uuid>` calls `Auth::login()` for the flow's
owner, and `RegistrationFlow::findResumable` matches on UUID alone when the
caller is anonymous. So the UUID is a bearer token that grants a full session.

**Not filed as a defect.** It is a random v4 UUID, it expires after 24 hours,
and it is never sent by SMS or email — it lives only in the returning visitor's
own URL. That is an ordinary resume-link design with a shorter life than most.

**Worth an owner's eye anyway**, because it is not written down anywhere: the
link is not single-use, it survives in browser history, and the session it
grants is a full one rather than a restricted "finish your registration" scope.
Narrowing any of those is a product decision, not a defect fix.

### A phone number was enough to claim somebody's account — **fixed (2026-09-14)**

**Severity: P0 — account takeover with no credential at all.** The open
question recorded earlier the same day, now resolved: **the attack works.**

`CourseRegistrationController::setPassword` writes a password, a name, a date
of birth and a national ID onto `session('pending_user_id')`.
`courses/register/start` is a public POST that takes a phone number from the
request body; on the returning-user branch it resolves that number to an
existing account and writes `pending_user_id` **when the code is sent**, before
anybody has entered anything. `setPassword` checked only that the value was
present.

So: POST `start` with a victim's mobile number, skip `verify` entirely, POST
`set-password`. Demonstrated end to end — password overwritten, `name` became
"Attacker X", `national_id` became "A999999". **The code went to the victim's
phone and was never needed.**

**Scope, established by running it:**

- An account whose contact is **already verified** is safe. `start`
  short-circuits it to the checkout login screen without writing the session
  keys. Now pinned by a test, because it is load-bearing.
- An account whose contact is **not yet verified** was fully claimable. That is
  every account `AccountResolverService` creates (`verified_at => null`) before
  its owner first signs in — **at go-live, every bulk-imported parent and
  student**.

**Fixed** — `verify()` records `otp_verified_user_id` for the account whose
code was actually entered, and `setPassword` and the form both refuse without
it. Compared against the user id rather than read as a boolean, so proof for
one account cannot authorise writing to another, and consumed on use so one
verification cannot authorise a second write.

**Three earlier attempts reported this as safe.** The first stored the victim's
contact unnormalised (`9995678` where the app stores `+9609995678`), so the
lookup missed and the funnel created a brand-new user — the attack "failed"
against an account that did not exist. The second could not send an OTP at all
(`LogSmsSender` had no `sendOtp`). The third had both faults at once. What
exposed all three was insisting on a **passing happy path** before believing
any refusal: until a legitimate run works, a refusal proves nothing.

### OTP login could not send a code anywhere except live-SMS production — **fixed (2026-09-14)**

**Severity: P0-class — a login path that does not work.**

`OtpService::dispatchCode` called `$this->smsGateway->sendOtp(...)`.
`SmsSenderInterface` declared only `sendSms`. `SmsGatewayService` happened to
have `sendOtp` as well, so the **live** driver worked — and `LogSmsSender`,
which implemented the interface faithfully and nothing more, did not have it.

`LogSmsSender` is the binding whenever live SMS is off: **local, staging, and
any production without `SMS_LIVE`.** So every mobile OTP threw
`Call to undefined method`, `OtpService::send` caught it, deleted the code it
had just written, and rendered *"Unable to send verification code. Please try
again."*

Verified directly: `app(SmsSenderInterface::class)` resolves to `LogSmsSender`
locally and `method_exists($it, 'sendOtp')` is **false**.

**Fixed** — `sendOtp` is declared on the interface and implemented on
`LogSmsSender`, which routes it through `sendSms` so the code lands in the log
and in `sms_receipts`. That is what a non-production environment needs: whoever
is testing a login reads the code out of the log.
`SmsSenderContractIsCompleteTest` now fails on any method called through the
interface that the interface does not declare.

**Bearing on P0 #1 (staging staff login), stated carefully.** That entry
records *password* login with seed passwords 302ing back, and this defect
breaks *OTP* login. It does not explain the recorded symptom and is **not**
being claimed as its fix. What it does mean is that OTP login on
`test.akuru.edu.mv` could not have worked either, so the next person testing
staging should retest **both** paths rather than assuming the password symptom
is the whole story.

### An exams account could read any generated document by id — **fixed (2026-09-14)**

**Severity: P1 — wrong data / privacy.** Found by asking the question
`PrivateMediaReadersAreScopedTest` asks, on the path that gate cannot see.

`exams.awards.download` bound `{award}` — the award **template** — and then
read `?document_id=` straight from the query string, ignoring the binding:

    $documentId = $request->integer('document_id');
    $file = app(ReadGeneratedDocumentAction::class)->execute($documentId);

`exams.manage` is held by teachers and exam staff. Any of them could pass any
document id and receive its contents: **another class's report cards**, anybody's
certificates, transfer certificates, ID cards — every generated document in the
application. The route parameter made it look scoped and scoped nothing.

This is #336's lesson on a second path. That fix pinned every caller of
`ReadPrivateMediaAction`; documents go through `ReadGeneratedDocumentAction`
and had no equivalent gate, so the same mistake was free to reappear — and had.

**Fixed** — the route binds the issued award (`StudentAward`, which is what
actually carries `certificate_document_id`; the old binding could never have
helped, since an `Award` is a template and holds no document) and the document
is read from that record. Five of the six callers were already doing this.
`PrivateMediaReadersAreScopedTest` now pins the document path too.

**Nothing in the frontend ever linked to this route**, which is presumably why
it lasted: it was reachable only by typing it. That also made the fix safe —
no screen could break.

### A signed-in visitor could repoint somebody else's enrolment at their own payment — **fixed (2026-09-14)**

**Severity: P2 — unauthorised mutation / disruption.** Found by sweeping for
the shape behind most of the day's findings: **an identifier taken from the
request where the owning record was available.**

`CheckoutController::start` binds `{course}` and then takes `enrollment_id`
and `student_id` from the request. `enrollment_id` was checked against the
bound course and **nothing else**, and the transaction does:

    $enrollment->update(['payment_status' => 'pending', 'payment_id' => $payment->id]);

So any signed-in visitor could pass a stranger's enrolment id on the same
course and repoint that enrolment's payment at their own — leaving somebody
else mid-checkout attached to a payment they do not control, and stuck pending
if it was abandoned. Enrolment ids are sequential integers.

`student_id` was validated as `exists:registration_students,id`, which says the
row exists and nothing about whose it is, so an enrolment could also be created
for a stranger.

**Fixed** — both are scoped to the students the payer may act for, which is the
app's own rule rather than a new one: themselves
(`registrationStudentProfile`) and their children (`guardianStudents`).

**Not a disclosure.** Nothing about the other family is returned; the cost is
disruption of their checkout, and a stranger enrolled on a course. Recorded at
P2 for that reason.

## Top five (remaining)

1. ~~**Staging staff login**~~ — **closed 2026-09-23/24 (STATUS §5fz).** The owner reset `admin@`'s password through tinker on the host and ran the (now idempotent) seeders there; all six pilot logins sign in by password on `test.akuru.edu.mv`, and the walks prove it thirty-five times over. OTP login there is still untested.
1b. ~~**Nothing merged since 2026-08 has been walked in a browser**~~ — **closed 2026-09-24 (STATUS §5fz).** Locally since 2026-09-10 (§5bu, §5bv; that walk found #234). On `test.akuru.edu.mv` since 2026-09-24: 35/35 on the sixth staging run, so the deployment question is answered as well as the code one.
2. ~~**AppShell nav IA**~~ — **accepted and implemented 2026-09-24 (STATUS §5ga).** The 109-link wrap is gone: a primary bar per role, every other screen under eleven labelled groups in a *More* menu, and nothing shown that the person could only be refused — visibility read off each route's own guard. `docs/APPSHELL_NAV_IA.md` has the map and where it lives.
3. **Parent notified column shows — on excused rows** — column exists (#86); SMS body is not in the portal.
4. ~~Shared Add-term form on every year card~~ — **fixed** (#13).
5. ~~Exam schedule form defaults wander~~ — **fixed** (#19), along with the
   report-card publish default (#21).

---

## P0 — Harm (real people, real messages, real money)

### 1. Staging staff login does not work with documented seed passwords — **fixed (2026-09-23)**

**Severity:** harm-adjacent / blocked production judgement — the intended pilot host cannot be used; public 200 hides that.

**Evidence:** Round 1 step 0; Round 2 opening; Round 3 ranked #1; archive “Staging credential smoke (2026-08-23)”. `https://test.akuru.edu.mv/en/login` 302s back to login for `admin@akuru.edu.mv` / `password`. This environment cannot SSH (`docs/STAGING.md` webhook only).

**Fixed.** The host's `admin@` had a password that was not the seeded one; the
owner reset it through tinker on 2026-09-23, then ran `UserSeeder` (which
until #441 could not run twice, so the other five pilot logins had never been
made there) and `SmokeMarkerSeeder`. On 2026-09-24 all thirty-five browser
walks passed against the host, signing in as all six logins by password
(STATUS §5fz). OTP login on the host is still untested — owner action 1's
second box. (Former P0 SMS live-bind is **fixed** — see Fixed on main #86.)

---

## P1 — Wrong data (identity, grades, documents)

### 2. Term grades render blank unless a weight scheme is actually saved

**Fixed** — Weights form posts numeric type percents (seeded from `default_weight`, sum 100) and redirects with `academic_year_id` so the year scheme resolves. See **Fixed on main**.

### 3. “Report cards” are HTML with empty grades, not PDF

**Fixed as a renderer decision** — HTML is the supported production output (ADR-012 amended). Empty cells without weights is the Weights issue (P1 #2), not a PDF bug. See **Fixed on main**. **PDF since 2026-09-29** (STATUS §5lr): a download-time PDF where the host sets `DOCUMENTS_CHROME_PATH`.

### 4. Roster picker can still show two rows for the same identity with different numbers

**Fixed** — `identity_key` is name + DOB + national ID. Student number (including blank) and class do not distinguish. Assign still requires an explicit `student_id`. See **Fixed on main**.

### 5. Unification matcher / staging collisions — **closed by archive (2026-09-25)**

**Was:** wrong data if `--backfill` ran on a messy DB. Staging verify last recorded **red** (four collisions, 12/13 guardian users missing after `users:clear-non-admin`).

**Now:** Deploy 3 archived `registration_students` and retired the backfill and its verify command (STATUS §5gh). Nothing can re-run the matcher. The rows it never placed are kept, not guessed: they sit in `archived_registration_students` with an empty `unified_student_id`, and any enrolment that pointed at one keeps `archived_registration_student_id`.

---

## P2 — Blocked task (cannot finish the job in the product)

### 6. People → Students cannot create a child

**Fixed** — create/edit on `people.students.*` via `SaveStudentAction` + `ChangeStudentStatusAction`; guardian pivot; course-only nullables. See **Fixed on main**.

### 7. Class teacher assignment did not stick on Grade 5 B

**Fixed** — existing classes can PUT `class_teacher_id` from the class show page. Create-without-teacher then assign is covered. See **Fixed on main**.

### 8. Report card generate needs a template + queue worker

**Half fixed, half operator.** Generating with no applicable template now raises
a named validation error ("No active report card template applies to this
class.") rather than blowing up — `GenerateReportCardsAction::resolveTemplate`.
The queue half is unchanged and is **operator config**: `QUEUE_CONNECTION=database`
still leaves cards draft without a `queue:listen`/`queue:work` worker running.

### 9. Staging unify-verify / Deploy 3 / Track B

**Severity:** blocked **operator** tasks, not missing code. Do **not** execute Deploy 3 or start Track B from this list. See `STATUS.md` §3–4.

### 10. `/academics/gradebook` is 404

**Fixed** — `GET academics/gradebook` redirects to `exams.gradebook.index` (query string kept). Inertia static hrefs are asserted against registered GET routes. See **Fixed on main**.

---

## P3 — Confusion (easy to think it worked or failed)

### 11. AppShell nav is unusable as navigation — **fixed (2026-09-24)**

**Severity:** confusion / blocked. **109** wrapping links by 2026-09-23 (“50+” when this was written), duplicate “Report cards” / “Awards”, and every link shown to everybody whether or not it would refuse them. Round 3 ranked #2.

**Fixed.** The owner accepted `docs/APPSHELL_NAV_IA.md` as written; the shell now renders a server-built `nav` — a short primary bar per role and a *More* menu of eleven groups, with links the person could only be refused left out (STATUS §5ga). Staff “Report cards” and the family’s are in different groups and shown to different people. Logout unchanged (POST next to the name).

### 12. Seeder still inserts duplicate Extra year names

**Fixed** — year-creating seeders `firstOrCreate` by `name` (same uniqueness the UI already validates). Re-seed cannot insert a second Extra / Pilot / 2024-2025 row. See **Fixed on main**.

### 13. Shared Add-term form on every year card

**Fixed** — each year card owns its own `useForm` via a `YearCard` component, so
typing on one year no longer fills the others and "Add term" is unambiguous
about which year it hits. See **Fixed on main**.

### 14. Weights UI is a JSON blob of type ids → 0

**Fixed** — numeric inputs per exam type, live sum, seeded from `default_weight`. See **Fixed on main**.

### 15. Teacher grid offers `excused` / `left_early`

**`excused` fixed (2026-09-13). `left_early` is not a defect** — see below.

Filed as confusion; it was quiet. S2_SPEC §S2.4 says an excusal comes from
approving a guardian's note, which flips the matching absent rows and **links
`absence_note_id`**. The grid offered `excused` as a fourth button and the write
path took it, note or no note. Three things then followed from one mis-click:

- `RecordClassAttendanceAction::maybeNotify()` notifies on absent (and on late,
  by setting) and stays **quiet on excused** — so the family is never told the
  child is missing;
- since #17's fix the portal reads the same rule and shows such a row as **"Not
  applicable"** — the product telling the parent no message was due;
- `ListClassAttendanceAction::unexcused()` excludes excused rows, so the child
  also drops out of the chronic-absence list.

A missing child, invisible from three directions.

The rule now lives in the **writer**: `RecordClassAttendanceAction` rejects
`Excused` without an `absenceNoteId`. Every route into `class_attendance` goes
through `AttendanceWriterInterface` — `AttendanceWriterTest` pins that — so the
register grid, the daily grid, a CSV import and a future device are all covered
by one check. `AttendanceStatus::teacherSettable()` is what the two grids
render; taking the button away is the cosmetic half, and this repo has already
learned once (SPEC §44/§45) that a route relying on a hidden button is not
guarded.

Walked in Chromium (2026-09-13), logged in as `teacher@akuru.edu.mv`:

- register `/en/academics/registers/1` status options are now
  `present, absent, late, left_early`;
- `PUT` of `status: excused` straight at the route returns **422**: *"An absence
  is excused by approving the guardian's note, not by marking it excused here."*

**`left_early` stays.** It is a status S2_SPEC §S2.4 lists, no rule says it must
come from elsewhere, and a child who left early is a fact only the teacher in
the room knows. Removing it would be a product decision, not a defect fix.

### 16. Taught summary vs plan topic

**Fixed (2026-09-14)** — the second field stopped asking the question the first
one had already answered, and a copy the teacher never wrote stopped appearing
in it.

**Severity:** confusion / twice. Picking “Sun and moon letters” still invited
typing the same title (R1/R2 step 2).

Two fields, one under the other: a **Plan topic** select, and a textarea
labelled **What was taught**. Choosing a topic answers the second question as
well as the first, but the empty box below still read as a question, so it got
the same words typed into it — twice, by people who knew the form.

The form then taught the habit back. When the box was left empty
`SubmitRegisterAction` copied the topic's title into `taught_summary`, so
re-opening the register showed a summary the teacher had never written, sitting
in the box as if that were where titles go.

Both halves are gone:

- The title stays on the topic (rule 11). Nothing reads `taught_summary`
  expecting a copy — no screen displays the column outside this form — so
  dropping the copy changes no reader. Rows written before today keep theirs.
- With a topic picked, the box is labelled **“Anything the topic title leaves
  out (optional)”** and says what the register will read; a summary that only
  repeats the title is dropped rather than stored beside it. Only an exact
  repeat goes — case, spacing and a trailing full stop are forgiven, and
  anything with more in it survives whole.

With no topic picked nothing changes: the label is still *What was taught*, and
one of the two is still required.

Walked in Chromium (2026-09-14) on `/en/academics/registers/1`: picking the
topic relabelled the box and showed *“This register will read “Sun and moon
letters””*; submitting with the title typed in anyway, then reloading, gave an
empty box and the topic marked **(taught)** on the plan.

### 17. Parent notified column shows — on excused rows

**Fixed (2026-09-13)** — the boolean became three states, and reading the
sender turned up a second defect this entry did not know about.

The column rendered `guardian_notified ? 'Yes' : '—'` over
`status === 'absent' && receipt exists`, so one dash stood for four facts:
**present** (nothing is ever sent), **excused** (deliberately not sent — the
guardian excused it themselves, which is the case this entry was filed about),
**late** (sent or not, depending on the school's `notify` setting), and
**absent with no receipt** — a message that should have gone and did not.
Only the last is a problem, and it looked exactly like the other three.

The second defect: `=== 'absent'` means a **late** row whose SMS genuinely was
sent was shown to the parent as **not** sent. The school sent the message and
the portal denied it. `RecordClassAttendanceAction::maybeNotify()` notifies on
`Late` too when the setting is `absent_and_late`.

`ResolveAttendanceNotificationStateAction` now returns `notified` /
`not_sent` / `not_applicable`, and reads the **same setting the sender reads**
so the portal's answer cannot drift from what the school actually does
(rule 11). Only `not_sent` is highlighted; the other two are quiet, because
they are not problems.

Walked in Chrome (2026-09-13), four rows for one child:

| Date | Status | Column |
|---|---|---|
| 2026-09-04 | present | Not applicable |
| 2026-09-03 | excused | Not applicable |
| 2026-09-02 | absent | **Not sent** |
| 2026-09-01 | absent | Sent |

Still true, and unchanged by this: the SMS **body** is not in the portal, and
local/staging sends are log + `sms_receipts` only.

### 18. Vite HMR blank Inertia pages on this VM

**Severity:** confusion for agents. Round 2/3 used `npm run build` + no `public/hot`. Not an app defect for production `public/build`.

### 19. Exam schedule form defaults wander

**Fixed** — the term and class dropdowns are scoped to the form's own selected
year, and the year defaults to the one being viewed, else the active one. The
lists spanned every year, which is why the defaults could land on another
year's term. Changing the year resets a term or class that no longer belongs to
it. See **Fixed on main**.

---

## P4 — Cosmetic / later

### 20. Create-year description in `useForm` but no field; unlabelled date inputs; copyright 2025 on login

**Fixed** — the description field exists (the controller had validated it since
the screen shipped), every date input on the years screen is labelled, and no
`2025` copyright remains in any view. See **Fixed on main**.

### 21. Report-card publish control defaulted to Term 2 while the table is Term 1

**Fixed** — generate and publish default to the term being viewed, else the
**active** term, rather than whichever term sorts first across all years. Same
defect family as #19. See **Fixed on main**.

### 22. Blade counters (28 students / 3 teachers) are not “Grade 5 A”

**Fixed (2026-09-14) — and it was not the cosmetic entry it was filed as.**

**Evidence:** Round 2 step 1. Admin still lands on Blade dashboard (allowed, Round 3).

Filed as a presentation complaint: the supervisor dashboard shows
institute-wide counters where the tester expected class context. Auditing the
screen found the numbers were also **wrong**.

`Student::count()` and `Teacher::count()` count every row. A tile headed
**Students** included pupils who had `graduated`, `transferred` or `withdrawn`,
and applicants who had never started; one headed **Teachers** included staff
whose employment had `terminated`. "28 students" was the number of student
*records*, which is not a fact about the school. `ComposeCatalogReportsAction`
(§33) made the same call under a comment reading *"this is the roll of the
institute"* — the label and the query disagreed **in writing**.

The fix names the distinction rather than filtering everywhere, because there
are genuinely two questions:

| Question | Who asks it |
|---|---|
| `onTheRoll()` / `teaching()` | the supervisor dashboard, the §33 catalog totals |
| `everEnrolled()` / `everEmployed()` | the homepage's *students taught* — a cumulative claim, where today's roll would **undersell** every finished cohort |

The ambiguous `CountStudentsAction::execute()` is gone, so no caller can ask the
vague question by accident. The tiles are now headed **Students on the roll**
and **Teachers on staff**, since "Students" is true of either number.

**Found while auditing the same screen, and fixed with it:** the super-admin
dashboard computed **eleven** values no view reads — verified against the only
view that renders it, which reads twelve `$stats` keys and one `$metrics` key,
with no partial, include or dynamic lookup. One of them was
`getOverallAttendanceRate()`, returning a hardcoded **85.5** with
`// Placeholder` beside it: an invented figure in a variable called
`attendance_rate`, waiting for somebody to wire it up in good faith. It has
never been displayed — luck, not design — and it is now deleted rather than
left lying there. `getStudentGrowthMetrics()` went with it and was wrong in its
own right: `whereMonth` with no `whereYear` compares that month across *every*
year.

Removing them also took four cross-domain `Models\*` imports out of
`Portal\DashboardController` (rule 3): it now asks People's own counting
actions instead. Both architecture baselines shrank accordingly.

**Still an IA decision, and deliberately not taken here:** whether this screen
should be scoped to a class at all. A wrong number is a defect; the choice of
which correct number to show is not.

Walked in Chromium (2026-09-14) as `supervisor@akuru.edu.mv`, against a
database of 15 students and 3 teachers with one graduate and one terminated
teacher planted: the tiles read **14** and **2**. The admin dashboard was
walked too — every remaining tile renders, no console or server error.

### 23. `guardian_student` carries a verification gate that gates nothing

**Severity:** confusion, latent trap. Found by the 2026-09-13 §37 audit.

Migration `2026_08_25_000031_s1a7_guardian_student_policy` added
`verification_status` (default `'unverified'`), `consent_status` (default
`'unknown'`), `verified_at`, `created_by` and `notes` to `guardian_student`.
**Nothing in the codebase reads or writes any of them.** `grep` finds exactly
two hits, both inside that migration.

So every guardian↔student link in the database says `unverified` forever, while
`/portal/children` lists the child regardless. The column looks like an access
control and is not one — which is worse than no column, because a schema reader
concludes guardian links are verified-gated when they are not.

**Why this is recorded rather than fixed.** Enforcing the flag today would hide
**every** child from **every** parent, since nothing can mark a link verified —
a regression, not a fix. Building the verification workflow instead would be
inventing policy: `docs/S1_SPEC.md` defines this pivot as `relationship`,
`is_primary`, `can_pickup`, `financial_responsible` and asks only that
"guardians see their own children only", which `ListGuardianChildrenAction`
already does correctly. No spec asks for verification at all.

**The owner's call, two ways out:** wire the flag up (admin control to verify a
link + the portal filtering on it), or drop the three unread columns in a
cleanup deploy. Either is fine; leaving a control-shaped column that controls
nothing is the thing to avoid.

> **Correction (2026-09-13, same day).** The sentence "No spec asks for
> verification at all" above is **wrong**, and the paragraph it sits in is
> wrong with it. **SPEC §9 "Parent-Child Relationship" asks for every one of
> these fields by name** — "Consent status · Verification status · `verified_at`
> · `created_by` · Notes" — so migration `1A.7` was implementing §9, not adding
> speculative scaffolding. That was found by reading §9 in the §6–§9 sweep,
> one section later. `docs/S1_SPEC.md` is a phase build-spec and does not
> override the product spec; consulting only the former was the mistake.
>
> The **observation** still held: nothing wrote those columns. Two further
> things turned out to be true that this entry did not know, both now fixed:
>
> - `withPivot` declared four of the nine fields, so the other five **never
>   came back through the relation at all**. A write landed in the database and
>   read back as NULL — they were unreadable as well as unwritten.
> - §9 also names **Sponsor** among its relationship types, and the enum had
>   every one but that.
>
> **Fixed** — `RecordGuardianLinkPolicyAction`, the widened `withPivot` on both
> sides, `created_by` written at attach time, and a control on the student's
> Guardians tab. What this entry got right and the fix keeps: **verification is
> a record, not a gate.** `/portal/children` still filters on nothing but the
> guardian's own links. Turning it into an access rule remains the owner's
> call, and still needs a backfill for every link created before this.

---

### 24. Enrollment confirmation is sent by the code that confirms it, which is the one example §41 gives of what not to do

**Severity:** confusion, structural. Found by the 2026-09-13 §41 audit.

SPEC §41 "Domain Boundary Enforcement" does not leave this to interpretation —
it is the worked example the section ends on:

> Cross-domain side effects must use events/listeners.
>
> - Enrollment should dispatch an enrollment-created event.
> - Notifications should listen to that event.
> - **Enrollment code must not directly call notification implementation
>   classes.**

The codebase does this well almost everywhere else. Eight domain events exist
(`PaymentConfirmed`, `PaymentRefunded`, `InvoiceIssued`, `InvoiceReminderDue`,
`StudentMarkedAbsent`, `BehaviorRecordLogged`, `ExamResultsPublished`,
`ReportCardsPublished`) and the Notifications domain listens to five of them
through proper listeners. The pattern is understood and in use.

**Enrollment is the exception, and it is the one §41 names.** There is no
enrollment event of any kind — `EnrollmentCreated`, `EnrollmentConfirmed`,
nothing. Instead:

- `Finance/Services/Payment/PaymentService.php` builds and sends four
  notifications itself: `Mail::to(...)->send(new EnrollmentConfirmedMail(...))`,
  `AdminNewEnrollmentMail`, a confirmation SMS, and an admin notice — reaching
  into `App\Mail\*` and `App\Domains\Identity\Models\User` directly.
- `Admissions/Http/Controllers/CourseRegistrationController.php:1314` queues
  `FreeEnrollmentConfirmedMail` **from a controller**, which is rule 5 as well.

So the first item on §40's list of notifications — "Enrollment confirmation" —
is wired the one way §41 says not to wire it, and the recipient logic (verified
email contact, then unverified, then `user->email`) lives in the payment
service where nobody looking for notification behaviour would find it.

**Why this is recorded rather than fixed.** It is a real refactor with real
behavioural edges, not a tidy-up: `Mail::send` (synchronous) and `Mail::queue`
are both in use and the difference is observable; the sends sit inside payment
confirmation, so moving them changes what happens when a send throws relative
to the payment transaction; and rule 12 puts BML webhook confirmation on this
path. Doing it properly means an `EnrollmentConfirmed` event, listeners in
Notifications, and a decision about queueing and failure handling for each of
the four messages — its own slice, with its own walk.

**Not a safety issue.** The live-SMS kill-switch is unaffected: every SMS on
this path goes through `SmsSenderInterface`, which binds to `LogSmsSender`
unless `APP_ENV=production` and `SMS_LIVE` are both explicitly set.

> **Mostly fixed (2026-09-13, same day) — and it was worse than this entry
> knew.** Reading `RecordManualPaymentAction` turned up a user-visible cost the
> structural complaint above does not mention. Its own docblock promises:
>
> > the payment is created confirmed with provider "manual" and flows through
> > the **SAME PaymentConfirmed listeners** as a webhook confirmation — one
> > money→access path for every kind of money.
>
> Access kept that promise. **Telling the family did not**, because the four
> notices were not listeners at all. So **paying by card got an email and an
> SMS; handing cash over at the office got silence** — the enrollment activated
> either way and nobody told the parent. It landed on exactly the families
> least likely to be watching an account online.
>
> **Fixed** — `Finance\Listeners\SendPaymentConfirmationNotices` now handles
> `PaymentConfirmed`, and `PaymentService` no longer knows any notification
> channel exists (its `SmsSenderInterface` dependency is gone). Three further
> things came with it:
>
> - **The sends are deferred to after commit.** `PaymentConfirmed` fires
>   *inside* the payment transaction so a failed activation rolls back with the
>   money. Notifications must not share that: an SMTP timeout is not a reason
>   to un-confirm a payment, and a mail send inside a transaction held it open
>   for the length of a network call.
> - **A rule 3 violation went with it.** The admin SMS resolved recipients with
>   `Identity\Models\User::role(...)` from inside a Finance service. That is now
>   `Identity\Actions\ListAdminMobileNumbersAction`.
> - **A message defect this made visible was fixed rather than shipped.** The
>   course name came from `$payment->items`, which only legacy consolidated
>   payments have, so engine and manual payments read *"Payment received for
>   Yusuf **– .** Pending admin approval."* Nobody had seen it because those
>   payments sent no SMS at all.
>
> **What is left, and why.** §41 says *Notifications* should own the listener,
> and it still lives in Finance. Two things block the move and neither was
> worth forcing on the way past: `PaymentConfirmed` carries an Eloquent
> `Payment` (the house pattern for cross-domain events is scalars — compare
> `InvoiceIssued`), and both Mailables take a `Payment` and render from it, so a
> Notifications listener would have to import `Finance\Models\Payment` — the
> exact rule 3 violation §41 is about. Reshaping the event would touch three
> existing listeners on the money→access path. **The remaining step is to give
> the Mailables scalars and move the listener across.**
>
> > **Done (2026-09-13), and it uncovered a third defect.** The Mailables now
> > take `Finance\DTOs\PaymentNoticeData`, so
> > `Notifications\Listeners\SendPaymentConfirmationNotices` sends and Finance
> > only describes: `RaisePaymentNoticeReady` builds the DTO and raises
> > `PaymentNoticeReady` after commit. Nothing in Notifications names a Finance
> > model — only its Event and its DTO, both of which rule 3 permits. §41's
> > worked example is now arranged as written, and `PaymentConfirmed` keeps its
> > strict in-transaction money→access semantics untouched.
> >
> > Giving "which courses is this payment for?" a single owner is what exposed
> > the third defect. All three notices asked `$payment->items`, and **only the
> > legacy consolidated payments have item rows.** Engine checkout payments
> > point at the enrollment; manual payments carry `course_id`. So for both, the
> > confirmation email rendered a **Course/Status table with a heading and no
> > rows** under the words "Payment Received", and the admin email's subject read
> > "— Unknown course". That was live for **every engine checkout payer**, not
> > only the manual ones this entry is about — it simply had not been noticed,
> > because the SMS half of it only became visible when manual payments started
> > sending at all. `BuildPaymentNoticeDataAction` resolves items → payable →
> > `course_id`, and the view no longer prints a table when there is nothing to
> > put in it.
> >
> > Two DB queries also came out of a queued Blade template
> > (`admin-new-enrollment` was calling `$user->contacts()->where(...)` while
> > rendering).
> >
> > **Deliberately unchanged:** the admin SMS still fires only for payments with
> > item rows. That restriction was an accident of the old query rather than a
> > decision, but widening it starts sending admins an SMS for every engine
> > checkout, and who gets woken up is the owner's call. `hasItemisedCourses` on
> > the DTO holds the audience where it was and says what it is waiting for.
>
> **Also still open:** the free-enrollment path.
> `CourseRegistrationController:1314` still queues `FreeEnrollmentConfirmedMail`
> from a controller. That one needs the logic lifted out of a 1,300-line
> controller first (rule 5), which is its own job.
>
> > **Closed (2026-09-13).** `AnnounceFreeEnrollmentsAction` now holds the rule
> > and raises `Admissions\Events\FreeEnrollmentConfirmed` after commit;
> > `Notifications\Listeners\SendFreeEnrollmentNotices` sends. Both Mailables
> > take `Admissions\DTOs\FreeEnrollmentNoticeData`, so nothing outside
> > Admissions holds an enrollment or a user model to send a notice.
> >
> > The controller lost 64 lines and now calls one Action. **It names no
> > Mailable anywhere**, and a test asserts that, because "just one more
> > notification where the enrollment is created" is exactly how this comes
> > back.
> >
> > Which enrollments qualify was the part worth moving, not the mail: an
> > enrollment is announced when `payment_status` is `not_required`, and a paid
> > one waits for its webhook (rule 12 — never announce before confirmation).
> > That rule was sitting in a controller as an inline `array_filter`. A test
> > now pins the silence for a paid enrollment, which is the half that would
> > fail quietly.
> >
> > Two more database queries came out of a queued Blade template, the same
> > defect as the paid admin mail, and three `catch (\Throwable) {}` blocks
> > commented "non-critical" became logged warnings — a family that never
> > received their confirmation used to leave no trace at all.
> >
> > **With this, every enrollment notice in the system is a listener.** §41's
> > worked example is closed.

### 27. A halaqa kept generating work for a child who had left

**Fixed (2026-09-14) — found by audit, never filed.** Third pass of the same
sweep, and the third status column that day whose non-default values were
unreachable.

`hifz_enrollments.status` is `active` / `paused` / `completed` / `transferred`
— **no value means "left the school"** — and `HifzEnrollmentController` has
`index`, `create` and `store` and nothing else, with `store` not even accepting
a status. So an enrolment reads `active` for ever.

Withdrawing a pupil left `HifzSessionService` creating a session record for
them **every day a halaqa met**, and the dean's *active students* card counting
them indefinitely.

The school's roll does move (#25), so it is now asked where work is generated
and where people are counted. `Student::scopeOnTheRoll()` is the single
definition of "still a pupil"; `ListStudentIdsOnTheRollAction` is its bulk form;
Hifz asks through People's action rather than importing its model (rule 3).

**Left deliberately:** the enrolment row itself. See the owner item below.
**Closed 2026-10-03 (STATUS §5nz):** the owner chose a fifth value,
`withdrawn`, and the enrolment list ends an enrolment with a date and a note.

See STATUS §5dp.

### 26. Employment could not be ended anywhere in the product

**Fixed (2026-09-14) — found by audit, never filed.** The teacher half of #25,
chased on the same reasoning, and larger than the cascade it was looking for.

`staff_profiles.status` and `teachers.status` are two records of the same fact
and nothing reconciled them — but the real finding is that **no screen changed
either of them.** `teachers.status` is written once at creation, always
`'active'`; and `people.staff.update` exists, is routed and validates a status,
while **no form in the application posted to it**. Found only by trying to end
an employment in a browser and looking for the control.

So every staff status was `active` for ever, which made **four**
`where('status', 'active')` filters inert: `ListActiveTeachersAction`, the
meeting-slot picker, the teacher-contact list, and the staff counter from #22.
Correct code guarding a column that could not move.

**This also corrects #22's own claim** that the Teachers tile "included staff
whose employment had ended" — true of the query, false of the data. The count
is right either way; the justification was overstated, and this is what makes
it true.

Shipped: `SyncTeacherRowStatusAction` (only `ended` deactivates; `on_leave`
deliberately does not, and that is a test); the **missing employment form** on
the staff profile page, which the controller had been feeding
`employmentTypes` and `statuses` for all along; and
`ListClassTeacherOptionsAction` split into `everyone()` for naming and
`assignable($keep)` for choosing, where `$keep` stops a `<select>` that lacks
its own current value from silently clearing an assignment on the next save.

See STATUS §5do.

### 25. A pupil who left the school stayed on the class register

**Fixed (2026-09-14) — found by audit, never filed.** It is numbered here so
the record exists, not because anybody reported it.

`students.status` and `class_student.status` record the same fact and nothing
reconciled them. `PromoteStudentsAction` moves both together at the end of a
year (S1_SPEC §121), but the mid-year path had no equivalent: marking a child
**withdrawn** in the student directory left their roster row `active`, and
`SaveStudentAction` only closes a placement when the *class* changes.

**Severity: harm, not cosmetic.** The register grid defaults every row to
**present**, so a withdrawn pupil left on it is recorded as attending lessons
they were not at. Marking them absent instead sends their guardian an absence
SMS about a school the family has left. Seventeen readers key off
`class_student.status` and none consults the pupil's standing, so the same
child stayed on the homework list, the timetable and the meeting-slot list —
and nobody could see the disagreement, because no screen shows a roster row's
pupil status beside it.

`ChangeStudentStatusAction` now raises `StudentStatusChanged` after its
transaction commits and Academics closes the placement in its own listener —
the roster is Academics' table, so a cascade inside the People action would be
People writing another domain's rows (rule 3).

The three departure statuses (`graduated`, `transferred`, `withdrawn`) are
exactly the three the promotion path already pairs with closing a placement, so
no policy is invented. **`inactive` is deliberately excluded**, and that
exclusion is one of the tests: it records a pupil who has stopped attending
without leaving, which is the case where a school needs them on the register in
order to chase it.

`left_at` takes the effective date the office gave rather than today's, and
rows already closed are not touched. **No backfill** — see STATUS §5dn.

---

### 28. A teacher cannot open the teacher review queue

**Closed 2026-10-03 (STATUS §5ob).** The owner decided item 16 — teachers
mark their own courses — and C16 slice N6 built the assignment it needed:
`instructors.user_id` links a profile to a login, the course form assigns
instructors, `courses.review` opens the queue narrowed to those courses, and
a teacher with no assignment sees an empty queue that says so. The record
of the finding stays below.

**Was: open — needs a decision, see `OWNER_ACTIONS` item 16. Found 2026-09-15
by walking the loop.**

`/catalog/reviews` renders a page titled **"Teacher review"** and answers six of
the thirteen abilities SPEC §36 gives the *Teacher / Instructor / Reviewer*:
view pending submissions, open student submissions, give score, give written
feedback, mark passed/failed, request resubmission. It is gated on
`courses.manage`, and the `teacher` role does not hold it — `admin`,
`headmaster`, `supervisor`, `super_admin` and `course_creator` do.

So a teacher can set written work through a `teacher_marked` activity and has
no screen on which it arrives. The nav shows them the link (it is ungated, see
#11), and it answers 403.

**Why this is not a one-line fix.** `courses.manage` is the *authoring*
permission: courses, lessons, questions, offerings, the glossary. Granting it
to teachers hands over the whole catalog to mark one essay. The narrow
alternative — a `courses.review` permission — runs into the queue being
school-wide with nothing to narrow it by: **`course_instructor` is a table with
no reader and no writer anywhere in the application**, and zero rows, so "the
submissions on my own courses" cannot be expressed today. SPEC §36's first
line, *view assigned offerings*, has the same nothing underneath it.

Either every teacher sees every pupil's work, or course-instructor assignment
gets built first. That is the owner's call and it is a disclosure decision, the
same family as item 12 in `OWNER_ACTIONS`.

The loop itself works, end to end, and is now walked and tested — see STATUS
§5dz. This is the one step of that walk that fails, and it fails on purpose.

---

### 29. An absence the family reported in the morning was still recorded as unexcused

**Fixed (2026-09-15) — found by walking the loop in the ordinary order.**

`ApproveAbsenceNoteAction` excuses the register by flipping rows it finds:
"matching absent rows → excused". That handles one order — the register is
filled, the child is marked absent, the note arrives afterwards — and it is the
order every test used.

**The ordinary order is the other one.** A family tells the school at 7am that
the child is ill, the office approves it at 8, and a teacher fills the 9am
register. The approval ran against **no attendance rows at all**, and the
absent mark written an hour later carried no note.

**Severity: harm, and there was no way back from it.**

- The guardian gets an absence SMS about the absence they had just reported.
  The walk shows it on the family's own screen: the row reads `ABSENT` and the
  notified column reads **Sent**.
- The child joins `unexcused()`, the chronic-absence list.
- **The office cannot correct it.** A teacher marking the row `excused` is
  refused by `RecordClassAttendanceAction::guardExcused` (#15, correctly — an
  excusal must carry its note), and re-approving the note throws *"This note is
  already approved."* There is no third route.

The rule now lives in the writer beside its mirror image, for the reason
`guardExcused` already gives: every route into `class_attendance` — both grids,
a CSV import, a future card reader — passes through that one writer. An absence
marked for a child who has an **approved, excusing** note for that date (and
that period, if the note names one) is recorded as excused with the note
attached. An excusal still comes only from an approved note.

`excusesAttendance()` moved onto `AbsenceNote` in the same slice: two actions
now ask the same question from opposite directions, and two copies of the E10c
type-or-boolean rule would be two answers to "is this absence excused"
(rule 11).

Five boundary tests ship with it, each asserting the SMS **still goes out**: a
note that does not excuse, a note still waiting for approval, yesterday's note,
another child's note, and a child who turned up after all. A rule that excuses
too much is worse than the defect it replaces — an excused row is silent in
three directions at once.

Walked end to end in a browser, three actors and the failing order:
`scripts/smoke/absence.mjs`, 13/13. STATUS §5ea.

---

### 30. A teacher could not see who had booked a meeting with them

**Fixed (2026-09-15) — found by walking the loop with the third actor.**

`meeting_slots.teacher_id` names the teacher, and the family is shown that name
on the slot before they book it. Both ends of a parent-teacher meeting knew
whose meeting it was, and **the teacher had nowhere to see one**:

- `/academics/meetings` — the office's screen, gated on `meetings.manage`,
  which `admin`, `headmaster`, `supervisor` and `super_admin` hold and
  `teacher` does not. **403.**
- `/teach/schedule` — course sessions, from Offerings. Nothing.
- `/portal/teacher` — the E1 teacher portal. Never mentioned meetings.

`/teach/meetings` now lists the signed-in teacher's own published slots and who
booked each one, with a CSV export. Read-only: generating, publishing and
cancelling stay with the office.

**Why this one was fixed and #28 was not.** They are the same shape — a teacher
locked out of their own work — and the difference is whether "mine" can be
expressed. Here it is a populated column on the row, so scoping is a `where`
clause and no permission is widened. For the review queue, `course_instructor`
has no rows and no writer, so somebody has to decide whether every teacher may
read every pupil's submitted work. That is a disclosure decision and it is
still item 16.

Drafts are excluded — a meeting that may never be offered is worse than
silence — and the list starts from **today** rather than now, so an 18:00
meeting is still on screen at 18:05.

Five tests, of which two are a pair: a teacher sees their own booking with the
family's name on it, and a second teacher's list is asserted **empty**, because
a page that leaks one row leaks the name on it. Walked in a browser with three
actors: `scripts/smoke/meetings.mjs`, 11/11. STATUS §5ec.

---

### 31. No learner could ever retake anything

**Fixed (2026-09-15) — found by running a smoke walk twice.**

The retake machinery was complete except for the one person it is about:

- authors set `retakes_allowed` and `retake_limit`; the authoring forms default
  to **3** for an activity and **2** for an assessment;
- `SaveActivityAttemptAction::assertRetakesAvailable` and
  `StartAssessmentAttemptAction::assertRetakesAvailable` enforce the policy;
- `nextNumber()` exists on both to number attempt two, and
  `SubmitActivityAttemptAction` creates it;
- the teacher's revision report says *"Retry the weak item when retakes remain;
  otherwise review with a teacher."*

**And no learner could start a second attempt.** Both players compute
`submitted = attempt && attempt.status !== 'in_progress'` and disable every
input and every button on it, permanently, with no control to begin again. A
pupil told by their teacher to try again had nothing to press.

Same shape as the status columns in STATUS §5dq and the same taxonomy as #25,
#26 and #27: **configured, enforced, reported on, and unreachable.** Nobody had
filed it and no test caught it, because every test asserted the server's
behaviour, which was correct all along.

`ResolveRetakeStateAction` now does the counting and both guards delegate to
it, so the player's "can I try again?" and the server's "may you?" are the same
question — a button offered and then refused is worse than no button. The
difference between the two policies is **preserved rather than unified**:
assessments have never had a `retakes_allowed` switch, and widening that would
change behaviour for existing assessments, which is a decision.

Activities need no new route — submitting already creates the next attempt.
Assessments get `POST learn/assessments/{assessment}/retake`, because an
attempt carries question snapshots that must be built when it starts.

**The browser walk caught a bug seven passing feature tests could not.** After
submitting a retake the button never came back: Inertia re-renders the same
component instance rather than remounting it, so the `retrying` flag survived
the round trip and the second go would have been the last one anybody could
take. Tests assert props; only a walk sees component state. `scripts/smoke/learn.mjs`
now runs three times consecutively without a re-seed, because it uses the fix it
found. STATUS §5ee.

---

### 32. A gate that refused and told nobody

**Fixed (2026-09-15) — found by walking the peer-review refusal.**

L7 (§12.2/§29) will not let an editor publish a **research** item until a peer
reviewer has recommended accept. The gate works: the server refuses, the item
stays `submitted`, and no review row is written.

**And the screen said nothing at all.** The editor clicks *Approve & publish*,
the POST 302s back with the validation error, and the page is unchanged — no
message, no explanation. From the editor's side the button simply does not
work, and nothing on the page suggests a peer reviewer is what is missing.

Same shape as the public layout that carried a flash and never rendered it
(STATUS §5dy): the message was set, carried, and dropped on the floor.

**Why `FormErrors` had not already caught it.** That component was added in
§5cn precisely for this family — *"28 of the 92 Inertia pages that submit a form
never referenced `errors` at all"* — but it takes `form.errors`, so the pages it
reached were the ones using `useForm`. **A bare `router.post` has no form
object**, and four controls on the library admin page use one: deciding a writer
application, deciding a payout, reviewing a submission, and assigning a
reviewer. The reviewer portal and the writer portal's submit-for-review are the
same.

The three Library pages now render `usePage().props.errors`. Assigning a
reviewer by an email nobody has, reviewing an item in the wrong state, or
publishing research with no accept on file all say so now.

**The wider gap is real and not closed here.** Roughly twenty other pages use
`router.post`/`put`/`delete` without referencing `errors` at all. They are
listed by `grep -rln 'router\.post' resources/js/Pages/` minus those mentioning
`errors`. Each needs the same one-line addition, but a refusal that nobody has
demonstrated is a guess, and this slice fixes the one with a proven gate behind
it. STATUS §5ef.

### 33. A refunded family could never enrol again

**Fixed (2026-09-15) — found by walking §1f's price override past a refund.**

`course_enrollments` has carried a unique key on
`(student_id, course_id, IFNULL(term_id, 0))` since the table was made. Both
enrolment Actions decide who is already enrolled by a **different** rule —
`whereNotIn('status', ['rejected', 'cancelled'])` — and insert a new row when
that finds nothing.

The guard's generosity is deliberate and right: somebody refunded, withdrawn or
rejected should be able to come back. The key does not share the opinion —
`cancelled` was not even among the statuses the original migration declared —
and neither does the soft-delete column, which keeps the row and the key with
it (SPEC §29). So the insert that follows that decision hits a duplicate key:

```
SQLSTATE[23000]: Integrity constraint violation: 1062
Duplicate entry '1-12-0' for key 'course_enrollments_student_course_term_unique'
```

**Three ordinary paths reach it**, each a white error screen:

- a family is refunded, the listener cancels the enrolment, they enrol again;
- the office removes a club member and adds them back next term;
- an application is rejected and the student applies again.

**The same shape as #25, #26, #27 and #31** — configured, enforced, reported on,
and unreachable — except that here the two halves are code and schema rather
than screen and server. Each reads as correct alone: the guard as generosity,
the key as hygiene.

`CreateOrReviveEnrollmentAction` now owns identity on the database's own key
(rule 11), and both Actions go through it: no row → create; a rejected,
cancelled or soft-deleted row → revive it; anything else → hand back what is
there untouched. A revived enrolment keeps its `progress_percentage`, because
`student_lesson_progress` is keyed by student and lesson and survives a
cancellation. No migration, so rule 9 is not engaged. ADR-035; STATUS §5ei.

**Why the tests did not have it.** `SelfLearningEnrollmentTest` has enrolled
twice in a row since Phase 4 — it never cancelled in between, because nothing
in a test suite refunds anybody first.

### 34. Nobody could record anything — the site blocked its own microphone

**Fixed (2026-09-15) — found by automating §1d, which had been written off as
needing a person with a mic.**

`SecurityHeaders` sent:

```
Permissions-Policy: geolocation=(), camera=(), microphone=()
```

`()` is an **empty allowlist**, not a default — it denies every origin, this one
included, and no browser setting can override a response header. So
`getUserMedia({audio: true})` threw `NotAllowedError` on `/learn/pronounce` for
**every student, in every browser, on every deployment**.

That is the entire student surface of Arabic B (SPEC §51). The recorder, the
teacher's review queue, the training dataset, the export manifest and the model
shelf all sit downstream of a student recording one sound, and not one of them
could ever have received an attempt.

**And the error told them the wrong thing.** A policy block throws the same
`NotAllowedError` a visitor's own refusal throws, so it was classified as
"denied" and the student read *"Allow microphone access for this site and try
again"* — advice aimed at a setting that was never the problem, and which cannot
work.

**Why it survived.** It arrived with the **E8 student-pick-up slice**, which has
nothing to do with audio; closing camera and microphone reads as plain hygiene
in a diff about collecting children. And **no test named any of the security
headers**, so the value could change without a single failure. The existing
pronunciation feature tests post a file directly and never touch `getUserMedia`,
so they were green throughout.

Fixed to `microphone=(self)` — same-origin may *ask*, the browser still prompts,
the visitor may still refuse. Geolocation and camera stay shut. `recordingSupport()`
now reads `document.permissionsPolicy`/`featurePolicy` and reports a policy block
as its own reason, so the student is told it is the site's configuration and to
tell the school. Headers now have tests. ADR-036; STATUS §5ej.

**The sixth of this shape** — configured, enforced, reported on, and unreachable
(#25, #26, #27, #31, #33). This one is the largest: a whole SPEC section's
student-facing half, switched off by a one-line header in an unrelated slice.

### 35. The family portal scrolled sideways on a phone

**Fixed (2026-09-15) — found by automating §1g at a real phone profile.**

`/portal/home` overflowed its viewport by **123px** at 393px wide, in English
and in Dhivehi, for both the student and the parent account. A `flex` row
holding six portal links and an Export CSV button carried **no `flex-wrap`**,
so it could not break, ran to 492px, and pushed the whole page left-right under
the thumb.

**Why it survived.** The row *outside* it already wrapped, so the markup reads
as responsive at a glance; the unwrappable unit is one level in. And horizontal
overflow is invisible on a desktop — the window is simply wider than the
content, so nothing looks wrong to anyone who is not on a phone.

This is the screen a parent opens most. Fixed with one `flex-wrap`; a sweep of
37 screens across three roles at phone width found no other offender, and
`scripts/smoke/mobile.mjs` now measures twenty family-facing screens every run,
in both directions. STATUS §5em.

### 36. The learner pages' first Dhivehi phrases were pasted placeholders

**Fixed (2026-10-08, slice LT1) — found while scoping C19's CT6b-2.**

The `learn` book's first 26 Dhivehi rows were a few words pasted across rows:
*Open* read "then", *Locked* "exiting", *Course* "electronic education",
*Preview only — enroll to track progress.* "profile", *No published lessons
yet.* a non-word. My learning, the catalog, a course and the lesson player
showed 22 of them. The `common` book's first batch was the same (*Delete* read
"Submit", *Back* "men"), though no screen reads those keys.

**Why it survived.** Every language test asked whether a key existed and
whether it was English; a pasted Thaana word passes both, and so does the
walk's "nothing in English". `PhraseBooksTranslateEachPhraseTest` now asks
two more questions of every book: is a sentence translated by a word, and does
one translation stand for sentences that say different things. The language
walk refuses a Dhivehi label that is nothing but one of the pasted words.
STATUS §5pa.

### 37. A refused enrol or attempt was shown by no page

**Fixed (2026-10-08, slice CT6b-2a) — found while scoping C19's CT6b-2.**

The learner catalog and the course page read no errors at all. A wrong
discount code, a full intake, an unpublished course or a learner without a
student profile was refused by the server, and the page sent back looked as
it had before: the Enroll button simply did nothing. The activity and the
assessment pages read only their own field's error, so an attempt refused
under `attempt` — no retakes left, time up, not started — was silent too.
Every one of those reasons was English besides.

The pages now show what came back (`FormErrors` on the catalog and the course
page; the attempt's reason beside the submit button), in the page's language.
A one-step walk against a build of the old catalog reads nothing where the new
one reads the Dhivehi reason. STATUS §5pb.

### 38. A refused button on the course-building screens was shown by no page

**Fixed (2026-10-08, slice CT6b-2b) — found while building it.**

Most of the course-building buttons post with `router` rather than a form:
the catalog's Submit review, Archive, review decision, unlock rule and Copy;
the outline's module and block order, unlock rule, completion rule, lesson
Publish and Preview; a certificate's Revoke; an assessment's question order;
a deleted course's Restore; a forum's moderation. A refusal of any of them
came back as the page's errors, which no page read — the button did nothing
visible. The outline's one shown refusal (a module's) sat above the list,
off screen under `preserveScroll`. The forms beside them showed a field or
two and dropped the rest: the certificate template and issue forms, the
question bank (a matching question's pairs, `correct_answer`), the lesson,
module and block forms.

The outline also offered a module's Publish to every author, though it
answers to `courses.publish`, which the dean does not hold: pressed, it
opened a bare *Forbidden*. The walk for this slice pressed it.

`useRowRefusals` (in `FormErrors`) has a page remember which row's button
it last pressed and say what came back under that row, in the page's
language; the forms list every refused field; a module's Publish is offered
to those who may press it. A walk against `main`'s build fails the three new
steps. STATUS §5pc.

### 39. The offerings' and the Qur'an teacher's refusals were shown by no page

**Fixed (2026-10-08, slice CT6b-2c) — found while building it.**

The same gap as #38 on the screens around the courses. The offerings form
showed its status and certificate-rule refusals and dropped the rest — a
second intake of the same name collides on the slug its title makes, and
the form said nothing. The recitation review showed its correction audio's
refusal only. Pin now, Sync dual-write, a session's halaqa link, a
milestone's Review, Approve and Reject, and an assignment's Cancel post with
`router`, and none of their refusals was shown. All were English besides.

They now say what came back, in the page's language: on the row the button
was on (`useRowRefusals`), or in the form's list. A walk against `main`'s
build reads nothing where the new one reads the Dhivehi refusal. STATUS §5pd.

### 40. A writer's refused submission and bank details were said at the top of the page, in English

**Fixed (2026-10-08, slice LT2) — found while building it.**

The writer portal had one list of refusals, at the top of the page. A
research draft submitted from its row without its declarations was refused
there, in English, while `preserveScroll` kept the writer at the row. The
bank form showed none of its own refusals. The application dropped every
field's refusal but four. Every refusal and saved message of the writer's
and the reviewer's actions was English, and Laravel's own sentences named
the writer's fields in English (*id front ބޭނުންވޭ.*).

They now say what came back, in the page's language: on the draft's row or
the reviewer's card (`useRowRefusals`), or in the form that was refused. A
walk against `main`'s code says the declarations refusal nowhere, where
`writer-language.mjs` reads it on the row, in Dhivehi, naming both
declarations. STATUS §5pe.

### 41. The Library office's refusals were said at the top of the page, in English

**Fixed (2026-10-08, slice LT3) — found while building it.**

The same gap as #40 on the office's side. Deciding an application or a
payout, reviewing or assigning a submission, featuring or publishing an
item, and reviewing a reading alert all post without a form. Their
refusals landed in one list at the top of `/admin/library`, while
`preserveScroll` kept the office at the row; the reading alerts page showed
none at all. All of them were English, the peer-review gate's included.

They now say what came back on the row the button was on, in the page's
language. A walk against `main`'s code says an unknown reviewer's refusal
nowhere on the row, where `library-office-language.mjs` reads it there, in
Dhivehi. STATUS §5pf.

### 42. An applicant was thanked at `/dv/admissions/thanks?dv`

**Fixed (2026-10-08, slice LT4) — found while building it.**

`AdmissionController::store` redirected with `route('public.admissions.thanks',
app()->getLocale())`, and the 404 and 500 pages built their links the same
way. Those routes take no parameter, so Laravel put the language on the
address as a query string: `/dv/admissions/thanks?dv`, `/ar/contact?ar`. The
pages worked; the addresses were wrong to share. The language is already in
the address `route()` writes. A walk against `main`'s code lands on `?dv`,
where `front-door-language.mjs` lands without it. STATUS §5pg.

---

## Gates that behave well (recorded 2026-09-15)

Walked deliberately, because #32 showed a gate can refuse in total silence and
the only way to know which kind you have is to try it. Three refusals were
exercised in the Library track and **all three tell the person what happened**:

- **Payouts closed.** With `LIBRARY_PAYOUTS_ENABLED` off the writer portal does
  not offer a Request-payout button at all — it explains instead: *"Payouts open
  soon — earnings keep accruing and stay yours."* Told **before** pressing
  something, which is better than `OPERATOR_CHECKLIST` §1c asks for.
- **Empty wallet.** A reader buying a priced item with no balance is refused
  with *"Insufficient wallet balance"* and nothing half-completes.
- **Research without a peer review.** Now refuses *and says so* — that one was
  #32, and it is the reason the other two were checked rather than assumed.

Recorded here so the next person does not re-walk them, and so the contrast
with #32 is on the record: same codebase, same week, gates that explain and a
gate that did not.

---

## Explicitly not defects

- **Payroll off** — `PAYROLL_ENABLED=false` and settings `payroll.enabled` — by design (S5.6).
- ~~**Hifz frozen**~~ — the rule 7 freeze **ended with F5** (ADR-029, 2026-09-12): §2b is complete, the Qur'an dataset belongs to `Courses\Components\Quran`, and the four Blade controllers that read it are deleted. What remains of the Blade app (hub, five dashboards, programmes, enrolments, milestones, reports) touches no dataset model and is ordinary code again.
- **Qur’an dual-write off** — `QURAN_HALAQA_DUAL_WRITE` default false; A.4 is dual-write only.
- **BML Pay now untested** — sandbox, not a product lie by itself; Rule 12 still requires webhook confirmation.
- **UNVERIFIED slices** (S2.1 rooms, S2.4–S2.5, S2.9–S2.10, S3.5, S3.7, S4.4–S4.5, S5.*, 1A.2–2.5, Arabic A, Qur’an A) — absence of a walk is not a recorded functional bug.
- **SMS log-bind outside production** — intended (#86). Live HTTP only if `APP_ENV=production` **and** `SMS_LIVE` is explicit true.
- **`cursor/pilot-rewalk-063c`** — not merged; superseded by #79–#84 on `main` plus Round 3 notes **#93**. No open PR. Product overlap of picker / logout / seed contacts / class-teacher / periods / generate-today.

---

## Fixed on main (2026-08-26, PRs #86–#92, plus later)

These were open at the status audit (`c21630a`) and in Round 1/2 ranked lists. Round 3 re-walked them on a local merge; they are now on `main`. Kept here so the audit does not silently drop the record.

| Was | Fix | Evidence |
|---|---|---|
| People → Students search/CSV only; no create | **#95** `SaveStudentAction` + status via `ChangeStudentStatusAction`; guardian pivot; course-only nullables | `StudentDirectoryCrudTest`; browser: add child → roster picker |
| Term % blank; Weights JSON blob of zeros did not persist a scheme | **#96** numeric type percents from `default_weight`; redirect keeps `academic_year_id` | `GradingFoundationsTest` HTTP store; `WeightSchemePersistTest`; browser: Fatima 28.00 / E / rank 15 on HTML report card |
| Report cards HTML not PDF; ADR-012 still named Browsershot | **#97** ADR-012: HTML is the supported production output; PDF is a future binding swap | `ReportCardsTest`; report-cards page cites ADR-012 |
| SMS live Dhiraagu/HTTP in every environment | **#86** `LogSmsSender` unless `LiveSms::allowed()` | `NotificationsServiceProvider`; `SmsSafetyTest`; Round 3 Parent notified column |
| `DatabaseSeeder` not a school (0 students / 0 `teachers` / 0 years) | **#87** `PilotRehearsalSeeder` + `EnsureTeacherRowAction` | `SeededSchoolTest`; Round 3 `migrate:fresh --seed` |
| Teacher/parent Blade landing hid the loop (parent **Admin Dashboard**) | **#88** teacher → Today; parent **Parent Dashboard** | `RoleLandingTest`; Round 3 steps 2–3 |
| Term grades silent blank / UI called HTML a PDF | **#89** missing-weights banner; Download HTML | `TermGradesTest`; Round 3 step 5 |
| Fill grid names only (wrong-child) | **#90** Number + DOB; picker `identity_key` omits class | `ClassRegisterTest`, `ClassRosterPickerTest`; Round 3 step 2 |
| Roster picker two rows when numbers differ (PIL-01 vs blank) | **#99** `identity_key` omits student number; blank is not distinguishing; admin must choose explicitly | `ClassRosterPickerTest`; browser: Grade 5 A search Fatima, amber banner |
| Generate “Created 0”; duplicate year/class 500; invoice drafts-only + hardcoded dates | **#91** flash copy; unique year/class + form `errors.name`; list all statuses; term period action | `YearClassUniquenessTest`, `InvoiceGenerationTest`; Round 3 steps 1 and 6 |
| DoD = tests only | **#92** “walked in a browser” in `CLAUDE.md` / `.cursorrules` | docs |
| `/academics/gradebook` 404 | **#100** redirect to `exams.gradebook.index`; Inertia static GET href scan | `HardcodedInertiaPathsTest`; browser: `/en/academics/gradebook` lands on Gradebook |
| Grade 5 B class teacher stayed None; no update path | **#101** `AssignClassTeacherAction` + PUT on class show | `ClassTeacherAssignmentTest`; browser: Grade 5 B save teacher, reload |
| Seeder duplicate Extra year names | **#101** `firstOrCreate` by year name in seeders | `AcademicYearSeederIdempotencyTest` |
| 1A glossary tables missing | **#102** term bank + lesson attach + player definitions | `GlossaryTest`; browser: fatha on catalog, outline attach, player click |
| Event/elective registration unused | **#103** `EnforceSeatLimitAction` shared with 1B.2; waitlist / parent confirm / second round | `EventRegistrationTest`; browser walk on `/academics/events` and `/portal/events` |
| Class quizzes/assignments unused by engine | **#104** `assessments:verify-legacy-migration`; attach to class XOR course | `LegacyAssessmentMigrationTest`; class show Engine assessments + CSV |
| School exams and engine assessments in separate views | **#105** `GradeItemContract` + tagged providers; gradebook CSV includes item scores | `UnifiedGradebookTest`; browser: Grade 5 A exam + Letters Quiz + Recitation homework |
| Course certificates missing | **#106** templates, issue, public ULID verify (face only, no auth) | `CourseCertificateTest`; browser: AKU-2026-C9CAKP Fatima Yoosuf |
| Completion/performance reports missing | **#107** staff completions + portal performance CSV | `CourseCompletionReportTest`; browser: Unification representative course roster |

Round 1 vs Round 2 “still on the list after Round 2” for SMS, seeder, landings, fill-grid, generate/year/class/invoices is **obsolete** for those items. Round 3 remaining ranked list (`docs/PILOT_REHEARSAL.md`) is the current teacher-blocking set, minus uniqueness-as-500 (fixed) plus the form-visibility/seeder-dupe nuance.

### 43. A signed-in person can restart anyone's course payment by its reference — **fixed 2026-12-04**

**Severity:** low; found 2026-12-03 moving `CourseRegistrationController::retryPayment`
into Finance's `RetryCoursePaymentAction` (NEXT_WORK_PLAN H6a, STATUS §5wk), not
changed there (rule 1: H slices change no behaviour).

`/courses/register/retry-payment?ref=<merchant reference>` finds the payment by
its reference (or local id) and asks the bank to start it again for whoever is
signed in. It does not check that the payment is theirs. Nothing is paid or
granted on their behalf (access still waits for the webhook, rule 12), but a
person who learns another's reference gets that payment's bank page and puts
it in their own session as `pending_payment_ref`. The flow-uuid path is
scoped to the user; the reference path is not.

**Fixed 2026-12-04 (STATUS §5wu):** `RetryCoursePaymentAction` restarts a
payment found by reference only for its payer (`user_id`), or in the session
that started it (`pending_payment_ref`); anyone else is told no payment was
found, the same answer as for a reference that names nothing. A malformed
`ref` (an array) is treated as none. `RetryPaymentIsThePayersTest` (4).

