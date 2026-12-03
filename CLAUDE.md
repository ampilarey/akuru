# Akuru Platform — Working Rules (read first, every session)

This file governs every AI-assisted coding session in this repo. It encodes the §57 Build Strategy discipline and the architecture rules. If an instruction conflicts with this file, stop and ask.

## Document map (read before coding)

| Doc | Use |
|---|---|
| `docs/ROADMAP.md` | architecture, domain map, phase order, all decisions |
| `docs/SPEC.md` | course engine requirements (Phases 1A–5, §51 Arabic, §52 Quran, §57 build strategy) |
| `docs/LIBRARY_PLAN.md` | Akuru Digital Library (L-track, formerly Knowledge Library) requirements |
| `docs/EDUPAGE_FEATURES_PLAN.md` | EduPage parity track (E1–E22). **Verify every row against the code before starting a slice** — it has been wrong 16 times across two audits, always recording as missing work that already shipped. Its own correction section says how to audit it. |
| `docs/KNOWN_ISSUES.md` | open defects by severity, and what is operator-blocked rather than unbuilt |
| `docs/MOBILE_FIRST.md` | the phone-first rule (seven points), how CI and `phone-first.mjs` hold it, the 2026-10-20 audit and slices MF1–MF7 — **read before building or changing any screen** |
| `docs/OWNER_TODO.md` | the owner's own checklist, in order (server, `.env`, screens, pages, switches, decisions) — update it when an item is done or added |
| `docs/BACKLOG.md` | parked items and ideas kept for later, with why — update it in the PR that parks or builds one |
| `docs/BOOKSHOP_PLAN.md` | Akuru Bookstore (named 2026-09-26; multi-vendor books and educational items) plan: slices B0–B9, the owner's decisions (all made 2026-09-25) and the audit |
| `docs/ADMIN_PANEL.md` | the admin panel (`/admin/*`): inventory of every group with its gate, screens, CSV, tests and walk; the 2026-09-26 audit's findings and what the owner still owns |
| `docs/SIGN_IN_PLAN.md` | sign-in and workspaces as the EduPage account model: the 2026-09-28 audit (twelve findings with their code), the target, seven decisions with defaults, slices ID1–ID5 |
| `docs/RESEARCH_ARTICLES_PLAN.md` | research and articles move into the Digital Library, peer review becomes mandatory, a news editor: the 2026-09-29 audit (F1–F12 with their code), the owner's three decisions, slices R1–R5 |
| `docs/COMMERCE_PARITY_PLAN.md` | customers, sellers and fulfilment the Bake & Grill way: the 2026-09-30 audit (F1–F13 with their code), the owner's seven decisions, slices P1–P8 (phone sign-in, seller and learner ID cards, listing approval, purchase notices, Akuru fulfilment and drivers, complaints and campaigns) |
| `docs/NAME_TAGS_PLAN.md` | name tags and print products in the Bookstore: the owner's eight decisions (2026-10-12), the design model, the render path (HTML → Chrome PDF and watermarked proof), data, risks, slices NT0–NT7 |
| `docs/PRINT_PRODUCTS_PLAN.md` | print products beyond name tags: the desk's A4 and name-tag assumptions audited (F1–F9 with their code), eleven decisions with defaults (2026-10-20), slices PP1–PP7 (sheet sizes, products, cards, stickers, photo prints, for a class and quotes, other vendors) |
| `docs/BLOG_PLAN.md` | blogs in the Digital Library for students and full writers: the owner's decisions (2026-10-17), student vs writer rules, page customisation, checking before publishing, minors' consent and money, slices BL1–BL7 |
| `docs/CURRICULUM_BUILD_SPEC.md` | **Akuru Curriculum — the brief to build from** (v1, 2026-12-03): the five documents with their exact sections and labels, 27 checks, the tables, how rendering works (one tree, a Word writer and a PDF writer), slices S0–S11 with what "done" means for each, what waits on the owner. **Nothing is built; S0 (prove Word output in Thaana and Arabic) comes first.** It wins over the plan below. |
| `docs/NEXT_WORK_PLAN.md` | **What is left to build** (v1, 2026-12-03), audited against the code: the feature backlog is empty; five Curriculum follow-ups (C1–C5), engineering-debt slices that shrink the architecture baselines (H1–H7), what waits on the owner (G1–G7), and how a second session verifies each slice. |
| `docs/CURRICULUM_PLAN.md` | Akuru Curriculum — the history behind the build spec: MQA's published guidelines (§3a), the owner's real documents and a committee's comments (§3c, §3d), the owner's answers and corrections (§3e, §3f). Early sections are superseded; read it for *why*, not for *what to build*. |
| `docs/PHASE_0_CHECKLIST.md`, `docs/S1_SPEC.md`, `docs/S2_SPEC.md`, `docs/S3_SPEC.md`, `docs/W1_SPEC.md` | per-phase build specs |
| `STATUS.md` | what is done, in progress, next — UPDATE AFTER EVERY SLICE |
| `docs/adr/` | architecture decision records |

## The 12 rules

1. **One slice at a time.** Work only on the current slice from the current phase spec. No future-phase implementation "while you're there." If a slice reveals a needed change elsewhere, note it in STATUS.md and stop.
2. **Tests ship with the slice.** A slice without its tests is not done. Architecture tests must stay green at every commit.
3. **Domain boundaries are law.** A domain never imports another domain's `Models\*`. Cross-domain = that domain's `Contracts`/`DTOs`/`Events`/`Actions` only. Components under `Courses/Components/*` never import each other and never import engine models directly.
4. **No SDKs in domain logic.** Payments, SMS, storage, video, AI — always behind a domain-owned interface with a container binding.
5. **Thin controllers.** authorize → validate into DTO → call Action → return response. Business logic lives in Actions/Services.
6. **The engine core stays subject-ignorant.** Never add `if (course_type === ...)` or any Hifz/Arabic/subject-specific branch inside Courses/Offerings/Progress core. Subject behavior = registered component or strategy.
7. **Hifz is frozen** until its §2b migration phase: namespace/route changes only; no behavior change, no refactor, no dashboard redesign. Freeze is **scope discipline** (do not refactor while moving), not production-safety — no live Hifz users yet (ADR-021). **This rule's own condition is met: §2b completed 2026-09-12 (F5, ADR-029), so the freeze has expired by its own terms.** What survives of the Blade app — hub, five dashboards, programmes, enrolments, milestones, reports — is ordinary code again. Retiring those screens is still a separate IA decision with its own parity work, not something to do "while you're there" (rule 1).
8. **No AI code in Phases 0–1B.** Pronunciation AI only via `Domains/Pronunciation` contracts, feature-flagged, and only in its designated phases. Everything must work with AI off.
9. **Live-data safety: 3 deploys.** Additive migration + backfill → switch reads → cleanup. Never drop/rename a populated column in the deploy that stops using it. Verification scripts are gates, not suggestions. **Until first real use** (first real student, payment, or Hifz user on any deployment — none exist as of 2026-08-25; `test.akuru.edu.mv` is synthetic-only) dual-write windows and “≥2 weeks stable” waits are optional. Additive migrations remain good practice. Rule 9 reactivates in full at that trigger (ADR-021). The unification gate until then is the seeded representative dataset, not a production dump.
10. **Time-scoped data carries the backbone.** Any new table recording something that happens in time (attendance, marks, invoices, sessions) carries `academic_year_id` (and `term_id` where relevant).
11. **Single sources of truth.** One student record (People). One Quran dataset (existing `surahs`/`quran_*` tables — never create parallel ones). One wallet/gift-card/discount system (Commerce). One document renderer interface. One gradebook contract.
12. **Money rules.** Access to paid anything depends on BML **webhook** confirmation, never the return URL. Wallet/ledger tables are append-only (reversals, not deletes/updates). Gift cards = payment method; discounts = price reduction; discounts never apply to gift-card purchases.

## Conventions

- New UI = Inertia + React. No new Blade screens (existing Blade keeps running until replaced). All screens trilingual-ready (EN/DV/AR) and RTL-safe; every listing gets CSV export.
- **Phone-first** (`docs/MOBILE_FIRST.md`): design every screen at 390 px first and widen it with `sm:`/`md:`/`lg:` — no `@media (max-width)` or `max-*:` patches. What the page is for starts on the first phone screen (mark it `data-phone-main`); filters fold under *Filter and sort*; records come before the *New …* form; every table is `table-stack` with `data-label` cells. `PhoneFirstStylesTest` (CI) and `phone-first.mjs` hold it.
- Pest for new tests; `tests/Architecture/` is CI-blocking.
- Enums: string-backed PHP enums. Money: integer laari or decimal(10,2) consistently per ADR. Dates: app timezone Indian/Maldives.
- Migrations live in the owning domain's `Database/migrations`.
- Commit per slice-step; conventional commit messages; CI (pint + pest + arch) must pass before merge.
- **Merge gates (per ROADMAP §4):** one slice per PR; a required CI check reporting `success` on the PR head before merge; no direct pushes to `main`; a spec-mandated verification script's captured output must be in STATUS.md **before** the deploy it gates. A gate whose evidence isn't recorded has not run. **These are currently discipline, not mechanism.** This line used to say "`main` is branch-protected"; it is not, and never has been — checked 2026-09-15, `"protected": false` on the branches API, and a PR's `mergeable_state` reading `unstable` rather than `blocked` with CI still running (STATUS §5ep, `docs/BRANCH_PROTECTION.md`). So nothing stops a direct push, a force push, or a merge over red CI except whoever is at the keyboard. Follow the gates anyway — and treat ADR-027's *read the conclusion back, never assume it* as load-bearing rather than belt-and-braces, because it is the only check there is. Restoring the mechanism needs a repo admin; until then, do not relax the rule on the grounds that nothing is enforcing it.
- **Merging (ADR-027):** an agent may merge its own PR once the required CI check has **reported `success` on the PR head** — read the conclusion back, never assume it. Merging with CI queued, running, or failed is prohibited, as is weakening branch protection to get a merge through. Do not ask permission for a green single-slice PR; do stop if the owner says to hold one.
- **Every new polymorphic or pseudo-polymorphic column** registers its aliases in `config/morph-map.php` in the same slice (ADR-005); FQCNs never enter the database.

## Definition of done (every slice)

code + tests green + arch tests green + **walked in a browser** (a user
can complete the task in a browser, not only when tests pass) + **walked
on a 390 px phone, in English and Dhivehi**, for any screen added or
changed (`docs/MOBILE_FIRST.md`) +
STATUS.md updated + (if a decision was made) ADR written + no
out-of-scope files touched.

This is the lesson of pilot rehearsal rounds 1 and 2: CI-green slices
still left empty grids, live SMS, and Blade landings that hid the work.
