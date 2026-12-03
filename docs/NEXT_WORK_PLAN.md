# What is left to build — the brief to build from (v1, 2026-12-03)

**Read `CLAUDE.md` first.** This is the list of work that is really left on
the platform after Akuru Curriculum, written so one session can build it and
another can verify it. Each slice says what to do, what "done" means, and
how the verifier checks it.

## 1. What the audit found (2026-12-03)

Every plan in `docs/` and every row of `BACKLOG.md` and `KNOWN_ISSUES.md`
was read against the code on `main`.

**The feature backlog is empty.** These were thought open and are built:

| Area | Recorded as | Checked how |
|---|---|---|
| Blogs (BL1–BL7) | all built 2026-10-18 | plan's status lines |
| Name tags (NT0–NT7), print products (PP1–PP7) | all built 2026-10-21 | plan's status lines |
| Commerce parity (P1–P8) | all shipped 2026-10-01 | each slice's heading |
| Sign-in and workspaces (ID1–ID5) | all shipped 2026-09-28 | each slice's heading |
| Research and articles (R1–R5) | all shipped | each slice's heading |
| Bookstore (B0–B11), used books and lending (U1, L1–L5) | all built | slice table |
| Phone-first (MF1–MF7) | done; `tables_not_stacked_on_phones` baseline is empty | baseline file |
| Three languages | `untranslated_ui_strings` baseline is empty | baseline file |
| KNOWN_ISSUES 1–42 | every one fixed or closed; #23's flag is now read by five classes | grep |
| Library B1–B14 | built, or dropped by the owner (B7 highlights), or "not MVP" (B13) | BACKLOG |

**What is left is of three kinds:** small follow-ups to Curriculum (§2),
engineering debt the architecture tests already count (§3), and things only
the owner can unblock (§4). §5 lists what is deliberately not planned.

## 2. Curriculum follow-ups (C)

Found by the second reading (STATUS §5vv) and while building D4 and D6.
One slice per PR, in this order.

| Slice | Build | Done means | Verifier checks |
|---|---|---|---|
| **C1** ✅ done 2026-12-03 (STATUS §5wa) | **The PREVIEW mark on every page of a preview PDF.** Today `Preview::stamp` puts one line at the top and one at the end. Add a repeated mark in `HtmlWriter` (a fixed-position element Chrome prints on each page) when the tree is a preview. | A three-page preview shows the mark on each page; a final document shows none. | Make a preview of a long subject; open pages 2 and 3. `CurriculumBillingTest` asserts the mark's element is in the HTML only for previews. |
| **C2** ✅ done 2026-12-03 (STATUS §5wb) | **The course zip carries the MQA documents** when the workspace has the MQA layout on: `D6-programme-accreditation.docx` at the root and `D4-module-outline.docx` in each subject's folder. | Zip of a clean course with the layout on holds them; with it off, the zip is as before. | Test lists the zip's entries both ways. |
| **C3** ✅ done 2026-12-03 (STATUS §5wc) | **One pending card purchase per course.** Pressing *Pay by card* twice opens two payments. Reuse a `pending` entitlement younger than 30 minutes for the same course (return its payment's address) instead of opening another. | Two presses, one `curriculum_entitlements` row and one Finance payment. | Test with the fake bank; row counts. |
| **C4** ✅ done 2026-12-03 (STATUS §5wd) | **Refunding a wallet purchase.** A card purchase locks again on Finance's refund; a wallet purchase has no way back. Add an office action on `/admin/curriculum/billing`: refund to the wallet through Commerce's credit action (a reversal entry, rule 12), mark the entitlement `refunded`. | The wallet is credited once, the course locks again, a second press is refused. | Test: balance before and after; the ledger gained a row and lost none. |
| **C5** ✅ done 2026-12-03 (STATUS §5we) | **Old assistant files are cleaned up.** `curriculum:prune` daily: delete import files of imports saved or failed more than 30 days ago, and document files of documents older than a workspace setting (default: keep). | Command removes only what the rule says; scheduled; has a `--dry-run`. | Test with `Storage::fake` and travelled time. |

## 3. Engineering debt (H)

The architecture tests keep "may only shrink" lists in
`tests/Architecture/Baselines/`. Each slice below empties or shrinks one.
**No behaviour changes**: these are moves, not rewrites (rule 1). Every
slice's "done" is the baseline's count reaching the target with the full
suite green, and the named walks still passing.

Counts are as of 2026-12-03; **recount before starting a slice**.

| Slice | Baseline file | Now | Target | Build |
|---|---|---|---|---|
| **H1** ✅ 2026-12-03 (STATUS §5wf) | `unregistered_route_names.php` | 2 | 0 | `public.events.qr` and `media-galleries.show` are called by code nothing reaches. Delete the dead accessors, or register the route if a screen should use it. Say which and why in STATUS. |
| **H2** ✅ 2026-12-03 (STATUS §5wg) | `controllers_using_db_facade.php` | 2 | 0 | Move the `DB::` work in `Admissions\CheckoutController` and `Portal\DashboardController` into Actions (rule 5). |
| **H3** ✅ 2026-12-03 (STATUS §5wh; through a new relay service, not `SmsGatewayService`, which reshapes replies) | `sdk_calls_outside_wrappers.php` | 2 | 1 | `Notifications\SmsApiController` calls `Http::` itself; send through `SmsGatewayService` behind the existing interface without changing the API's responses (pin them with a test first). `TestBmlCommand` stays: probing BML is its job. |
| **H4** ✅ 2026-12-03 (STATUS §5wi) | `desktop_first_media_queries.php` | 12 rules in 6 files (miscounted as 6) | 3, kept on purpose (see STATUS) | Rewrite the six `@media (max-width)` rules phone-first. Walk the public header, footer and one page at 390 px and 1280 px, English and Dhivehi. |
| **H5** ✅ 2026-12-03 (STATUS §5wj) | `hifz_referenced_outside_hifz.php` | 3 | 0 | `People\Student`, `People\Teacher` and `Portal\DashboardController` reach into Hifz. Replace with a Hifz contract (rule 3). |
| **H6a–d** ✅ 2026-12-03 | `long_controller_methods.php` | 38 | 0 | Move business logic into Actions. Four PRs by domain: **a** Admissions (11) — ✅ 2026-12-03 (STATUS §5wk), **b** Website (10) — ✅ 2026-12-03 (STATUS §5wl), **c** Courses and Academics (8) — ✅ 2026-12-03 (STATUS §5wm), **d** the rest (9) — ✅ 2026-12-03 (STATUS §5wn); the baseline is empty. Each method keeps its route, validation and response. |
| **H7a–f** ✅ 2026-12-03 | `cross_domain_models.php` and `cross_domain_non_contract.php` | 62 files, 135 references | as low as honest | A domain importing another's `Models\*` (rule 3). Six PRs: **a** `Academics/Legacy` (5 files): first prove each file is reachable; delete what is dead; — ✅ 2026-12-03 (STATUS §5wo); **b** Hifz (16) — ✅ 2026-12-03, 16 → 11 with reasons (STATUS §5wp); **c** Website (9, in fact 8) — ✅ 2026-12-03, 8 → 4 with reasons (STATUS §5wq); **d** Academics (8) — ✅ 2026-12-03, 8 → 6 with reasons (STATUS §5wr); **e** Admissions (7) — ✅ 2026-12-03, references 22 → 20, files kept with reasons (STATUS §5ws); **f** Settings, People, Notifications, Finance and the singles (17) — ✅ 2026-12-03 (STATUS §5wt). **H7 done: 62 → 44 files, 135 → 90 references; every remaining entry has its reason beside it.** Replace each import with the owning domain's Contract, DTO or Action. Where a clean contract would be a large new API, leave the entry and write why beside it. |

**Not debt, do not "fix":** `blade_screens.php` (189: the public website is
server-rendered on purpose, plus small legacy screens),
`unguarded_write_routes.php` (108, each with its reason),
`raw_html_renders.php` (20, each naming its sanitiser),
`session_creations.php`, `raw_reads_ignoring_soft_deletes.php`,
`tables_without_academic_backbone.php`, `forms_before_lists.php`,
`public_routes.php`. These are registers of decisions, not backlogs.

## 4. Waiting on the owner (G)

Build nothing here until the owner says the condition is met.

| # | Item | What unblocks it |
|---|---|---|
| G1 | Qur'an: switch offering-session reads to `offering_halaqa_session_links` (BACKLOG C3) | `QURAN_HALAQA_DUAL_WRITE=true` on production for an agreed period, then the owner's word. |
| G2 | Drop the archived legacy student tables (`docs/migrations/s11-deploy-3-cleanup-proposal.md`) | The owner's yes or no on the proposal. |
| G3 | Library OCR switched on (built, off) | Tesseract on the host and `LIBRARY_OCR_ENABLED=true`. |
| G4 | `/en/catalog/courses` answered 404 once on production | Seen again, with the time, so the host's log can be read. |
| G5 | Curriculum D3's wording (instructions, Part E, Part F) | The owner confirms or corrects it. |
| G6 | Curriculum Word files beside real samples (D1, D4, D6) | The owner's look in Word; fix what is reported before other Curriculum work. |
| G7 | The owner's own list | `docs/OWNER_TODO.md`: BML webhook secret, the super-admin password, branch protection, policy pages, OTP on staging, payouts, native review of Dhivehi and Arabic, E18 hardware, E19 policy. |

## 5. Not planned

Recorded so nobody builds them unasked: DOI, journal issues, subscriptions,
offline reading, a native app, DRM, AI plagiarism checks, audiobooks,
multi-institution licensing, loyalty points, wallet-to-wallet transfer
(BACKLOG B13); SCORM/H5P, badges, peer assessment, Moodle import (C18);
private highlights in the reader (dropped by the owner, B7).

## 6. Order

C1 → C5, then H1 → H5 (each small), then H6a–d, then H7a–f. One slice per
PR. A G item jumps the queue the day the owner unblocks it.

## 7. Rules for the builder

1. `CLAUDE.md`'s twelve rules and definition of done apply to every slice.
2. **Verify before building.** These lists have been wrong before, always by
   listing built work as missing. Before each slice, recount its baseline or
   reproduce its defect; if it is already done, say so in STATUS and move on.
3. H slices change no behaviour. If a move reveals a bug, record it in
   `KNOWN_ISSUES.md` and fix it in its own PR.
4. A baseline entry is removed only when its violation is gone. Never edit a
   baseline to make a test pass.
5. For every slice: tests, `pint --test`, the full suite, a STATUS entry;
   a 390 px walk in English and Dhivehi for any screen touched (H4, C4).
6. Merge only after CI's `quality` check reads success on the PR head.

## 8. How the verifier checks a slice

For each merged slice, on `main`:

1. **The count.** Run the slice's architecture test and read the baseline
   file: it holds the target number, and no entry was reworded to hide one.
2. **The diff.** For H slices, the diff moves code and adds contracts; it
   deletes no test and weakens no assertion. `git diff --stat` on `tests/`
   shows additions, not removals.
3. **Behaviour.** Full suite green. For H3, the API's pinned responses are
   unchanged. For H4 and C4, run the named walk.
4. **The record.** STATUS has the entry; this file's table has the slice
   marked done with its STATUS section.
5. **Sample one by hand.** Pick one moved method or replaced import per PR
   and read it end to end: same query, same authorisation, same response.
