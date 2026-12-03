# Akuru Curriculum — build spec v1 (2026-12-03)

> **For the agent that builds this.** This is the whole brief. Read it with
> `CLAUDE.md` (the repository's rules) and nothing else is required to
> start. `docs/CURRICULUM_PLAN.md` is the history: how each fact here was
> learned (MQA's site, the owner's documents, the owner's answers). **Where
> the two disagree, this document wins.**
>
> **State: nothing is built.** No table, route, screen or test exists.
>
> **What you may start now:** S0, then S1–S4 and S6. **What waits:** the
> MQA-layout outline in S5 waits for a sample from the owner (§12); S10
> waits for prices.

---

## 1. What it is

A tool for writing the documents a university course needs for approval.
**Each fact is typed once; every document is printed from the record.**

The first user is the owner, a course leader at the Maldives National
University (MNU), who is revising two courses now. Later, other course
leaders and other institutions use it and pay.

Name: **Akuru Curriculum**. Domain `app/Domains/Curriculum`, table prefix
`curriculum_`, addresses under `/curriculum`.

## 2. Words

Screens and code use MNU's words. Each printed document uses its own
body's.

| On screens and in code | MNU prints | MQA prints | Means |
|---|---|---|---|
| course | course | programme | the qualification: a Bachelor's, a Master's |
| subject | subject | module / unit | one taught unit of a course |
| outcome | expected learning outcome | expected learning outcome | what a student can do after a subject |
| objective (of a course) | course objective | programme outcome | what a graduate can do |
| lesson objective | lesson objective | — | what a student can do after one week's topic |

The e-learning engine (`Courses` domain) already has courses and an
"outline editor" for lessons. **This is a different thing and shares no
table, model or route with it.** Do not import from `Courses`.

## 3. The bodies, in order

1. **Faculty Curriculum Committee** — endorses each subject on a checklist.
2. **Committee on Courses (CoC)** — MNU's; approves the course.
3. **MQA** — the Maldives Qualifications Authority; accredits it.

A course has a `stage`: `drafting`, `faculty`, `coc`, `mqa`, `accredited`.

## 4. The documents

All are generated as **Word (`.docx`) and PDF**, never typed.

| # | Document | One per | Status of its layout |
|---|---|---|---|
| D1 | Subject outline, CoC layout | subject | Specified in §5. |
| D2 | Subject approval form | subject | Specified in §6. |
| D3 | Course document (*Course Approval Form for New and Revised Courses*), with its annex for a revised course | course | Specified in §7. This is the document that goes on to MQA. |
| D4 | Module outline, MQA layout | subject | **Built 2026-12-03 (STATUS §5vx)** from the published guideline (§8), at the owner's word; no sample. Only while the workspace has the MQA layout on. |
| D6 | MQA's Programme Accreditation document for an institution outside MNU: Part A (the institution) and Part B (the programme) | course | **Corrected 2026-12-03 (STATUS §5vy)** to the guideline's own numbers and titles (2022/G-39, chapter 2): PART A 1–4 (twenty sections), PART B 5 admission, 6 advanced standing, 7 description, 8 e-learning readiness, 9 the outcomes-to-descriptors grid, 10 the programme summary, 11 every module's outline (D4). Only while the workspace has the MQA layout on. |
| D5 | English reading copy of a subject's Arabic or Dhivehi sections | subject | A plain document: each section's heading, then the translation, marked "Translation". Needs the assistant (S9). |

There is no blank template from MNU. **The layouts are derived from the
owner's samples** (decision OD15): the structure below, with the newest
samples' wording where samples disagree.

### Content is right-to-left

Outlines are written in **Dhivehi (Thaana) and Arabic** under English
labels; one sample is Dhivehi throughout. A line can hold Thaana, Arabic,
a Latin subject code and digits together. Every text field therefore
stores a language (`en`, `dv`, `ar`) or detects direction per paragraph,
and both renderers set direction per paragraph and per table.

Observed in the samples, for the renderer:
- A4 portrait; the course document has landscape sections for its wide
  tables. Margins about 12–25 mm.
- Fonts: **Faruma** for Thaana, **Traditional Arabic** for Arabic, Times
  New Roman for Latin; body 13 pt, labels 12 pt.
- Tables carry almost everything, with merged cells both ways.
- Section header rows are shaded (light purple, orange, blue, grey).
- Several samples have no right-to-left flags at all and rely on Word's
  guess; several embed fonts, which makes them 1–5 MB. Generated files set
  the flags explicitly and do not embed fonts.

## 5. D1 — the subject outline, CoC layout

In this order. Labels are printed exactly as written here.

**Title block.** `Subject Outline` / `Course: {course title} ({short name})`
/ `Subject: {subject name}`.

**1. Subject Details** — one table:

| Label | Field |
|---|---|
| FACULTY | course.faculty |
| SUBJECT CODE | subject.code |
| SUBJECT NAME | subject.name |
| CREDIT AND LEARNING HOURS → CREDITS | subject.credits |
| CREDIT AND LEARNING HOURS → TOTAL LEARNING HOURS | subject.learning_hours |
| MODE(S) OF DELIVERY | subject.delivery_modes |
| MINIMUM QUALIFICATION AND EXPERIENCE REQUIRED BY INSTRUCTORS/LECTURERS | subject.lecturer_requirement |
| PRE-REQUISITES & CO-REQUISITES | subject pre-requisites and co-requisites, joined; `Nil` when none |
| Time Commitment | total contact hours, as `{n} Hours` |
| YEAR / SEMESTER | from the course structure |

**2. Synopsis** — one paragraph.

**3. Expected Learning Outcomes** — the line `At the end of this subject,
students will be able to:` then a numbered list.

**4. Curricular Content** — three parts, all from the same week rows:
- **Contact Hour Summary.** A row per week 1–15: face-to-face (regular)
  hours; and for blended delivery, face-to-face session (a block such as
  `Block 1 (4 Hours) (Topics for Week 1,2,3,4)`), synchronous and
  asynchronous hours. A totals row.
- **The weekly table.** Columns: Week, Topics, Pedagogy, Credits, Total
  Learning Hours, Total Contact Hours, and Contact Hours (Blended): F2F,
  Synchronous, Asynchronous. A totals row.
- **Lesson objectives, concepts and readings.** For each week: `Week {n}`,
  `Topic:`, `Subtopics:` (list), `Lesson Objectives:` with the line `By the
  end of this topic students will be able to:` (list), `Learning Outcomes
  Covered:` (outcome numbers), `Readings:` (list, each with page range).

**5. Assessment of Learning** — a table: #, Assessment Task, Learning
Outcomes, Length, Weight, Due Date, Aided/Unaided. Then the pass rule:

> To obtain a pass in this subject, students must:
> - Complete all assessment components
> - Obtain a minimum of 50% in all unaided assessments
> - Obtain at least 50% from the overall aggregate marks of the subject.

Then **Assessment Details**: per task, Due Date, Weighting, Type, a
description, and optionally a marking rubric as a table.

**6. Late Application of Assignment** — `As per Assessment Policy`, then
the workspace's standard clause.

**7. Academic Honesty and Plagiarism** — `As per Plagiarism Policy`, then
the workspace's standard clause.

**8. Core and Supplementary Texts** — `8.1 Core Texts`, `8.2 Supplementary
Texts`.

**Footer line.** `Updated: {d-m-yyyy}`.

## 6. D2 — the subject approval form

Heading `Subject Approval by Faculty Curriculum Committee`; then Subject
Code, Subject Name, Parent Faculty, Department; then the instruction
paragraph; then one table with columns **Criteria | YES / NO | Remarks**.

The tool answers a line **Yes** or **No** when it can verify it from the
record (marked ✔ below) and leaves the others blank for the developer.
A **No** carries a remark saying what is missing.

| Group | Lines |
|---|---|
| Title | Course(s) ✔ · Subject Title ✔ · Outcomes aligned with MNQF level descriptors ✔ (every outcome mapped to a domain) · Outcomes aligned with the course learning outcomes ✔ (subject linked to a course objective) · The subject benchmarked |
| Subject Details | Faculty ✔ · Subject Code ✔ · Subject Name ✔ · Total Credits ✔ · Total Learning Hours ✔ · Mode(s) of Delivery ✔ · Minimum Qualification and Experience ✔ · Pre-Requisites & Co-Requisites ✔ · Time Commitment ✔ · Year ✔ · Semester(s) ✔ |
| Synopsis and outcomes | Synopsis gives a clear description · Outcomes appropriate to the level · Outcomes use Bloom's action verbs · **Number of outcomes is between 4 and 8** ✔ · Outcomes matched using the curriculum framework of the course form ✔ |
| Contact Hour Summary | Contact hours for 15 weeks shown ✔ · Blended: face-to-face session hours ✔ · synchronous hours ✔ · asynchronous hours ✔ |
| **Each of weeks 1–15** | A detailed list of topics ✔ · Objectives appropriate to the level · Content and objectives aligned · Readings aligned with the content · Pedagogy appropriate · Credits reflect the content coverage ✔ (present) · Total Learning Hours ✔ · Total Contact Hours ✔ |
| Each assessment task | Assessment Task ✔ · Outcomes covered ✔ · Length ✔ · Weight ✔ · Due Date ✔ · Aided or Unaided ✔ · Description ✔ · Level appropriate |
| All assessments | Different methods used ✔ (more than one type) · Pass criteria stated ✔ · Late Application reference stated ✔ · Academic Honesty reference stated ✔ |
| Texts | Core and supplementary texts listed ✔ · Up to date (within 5 years) or latest edition ✔ |

Then: `Subject Developer / Subject Expert` — the declaration line, Name,
Subject Familiarity / Expertise (HIGH / MEDIUM / LOW), Signature,
Qualification, Date; then the committee's endorsement — Name (Chair),
Signature, Endorsed Date. Signature lines print blank.

## 7. D3 — the course document

Heading `Course Approval Form for New and Revised Courses`, the five
instruction paragraphs, then:

| Part | Fields | Source |
|---|---|---|
| **A: General** | Title · Proposing Faculty/Centre · MNQF Level · Study Mode (full time, part time) · Delivery Mode (face-to-face, distance, blended) · Duration full time and part time, each in years and semesters · Starting year and term · Course leader's name, office phone, mobile, email | course |
| **B: Course Details** | Replaces an existing course? which · Will existing students transfer? · Academic rationale | course |
| **C: Demand** | Projected student numbers for three years · In addition to the intake target? · Market research or needs assessment · Similar courses elsewhere and what is distinctive · Nature and level of demand | course |
| **D: Admissions, Procedures and Requirements** | General Entry Criteria · Alternative Entry Criteria · **Course Structure**: per semester a table of Subject Code, Subject Name, Pre-requisite, Credit Points, Total Contact Hrs, Nominal Hrs with a semester total, then a grand total; then each elective group as the same table · Relationships between subjects · Based on an existing course? which · **Curriculum Framework**: course objectives as rows, subjects as columns, ticked · **Level Descriptors table**: for each subject a heading row, then one row per outcome ticked against the five domains · Advanced standing: yes/no and details | course fields; the three tables are **generated from the subjects** |
| **E: Course Development and Monitoring** | Benchmarked? universities and courses · Outlines vetted by two experts? a table of subject → two names with titles · Student support · Monitoring and evaluation, with its yes/no lines · Particular issues to evaluate · Teaching staff · Proportion taught by part-time staff · External involvement · Other accreditation · Consultation with other departments · Six confirmations (a)–(f) · Comments or actions | course fields; the vetting table from the subjects |
| **F: Summary** (head of department) | About 25 yes/no lines in six groups: Course Development, Essential Requirements, Entry Requirement, Workload, Subjects, Teaching Resources | Answered from the record where §9's checks decide it; otherwise left for the head of department |
| Signatories | Head of Department, Head of Faculty or Centre, each with a date | blank lines |
| **Annex 1** (revised courses only) | The old structure beside the new, semester by semester, then electives: code, name, pre-requisite, credit points on each side, *Any changes?* and *Rationale and justification* | two versions of the course structure (§10) |

*Corrected and settled in S5 (STATUS §5vo):*
- **Parts B, C, D (beyond entry criteria) and E had no screen.** S2 built
  the columns but no form, so S5 adds a *Course document* tab on the course
  for them (`Support\CourseDocumentFields`: one list read by the form, its
  validation and D3).
- **Wording to check against a sample:** the five instruction paragraphs,
  Part E's six confirmations (a)–(f) and its two monitoring yes/no lines,
  and Part F's lines (27 in the six groups, each answered from the checks
  where a check decides it) were written from this spec, not copied from
  the owner's samples (§13). The owner should compare them with one sample.
- **Annex 1** needs two versions of the structure and arrives with S6.
- **The zip** holds Word files only (D3, and each subject's D1 and D2 in a
  folder per subject), so a large course does not wait on a PDF per file;
  each PDF is made from its own tab.
- **D2** answers ✔ lines Yes or No with a remark for each No; the rest
  stay blank. D2, D3 and the zip are refused while the course or any
  subject shows an error, as D1 is.
- **Known PDF-only gap:** Chrome can leave a long table's title and heading
  rows at the foot of a page (they repeat at the top of the next). Word
  keeps them with the table. Neither `break-after` on `thead` nor a kept
  first row group changed it.

Rules the form states: a subject's credit points are one of **3, 6, 9, 10,
12, 15, 18, 20, 30, 60**; a new subject's code is given by the Registrar,
so a subject may have no code yet (print the level placeholder the user
typed, never invent one).

The five domains of the level descriptors, in order: *Knowledge and
understanding*; *Practice: Applied knowledge and understanding*; *Generic
cognitive skills*; *Communication, ICT and numeracy skills*; *Autonomy,
accountability and working with others*.

## 8. D4 — the module outline, MQA layout

**Built 2026-12-03 from the published guideline, at the owner's word**
("make the MQA format based on the MQA website"): *Guidelines for Programme
Accreditation*, Guideline No. 2022/G-39, chapter 2, section 11, read from
mqa.gov.mv. The document prints the guideline's own eleven headings, 11.1 to
11.11, and its example table for 11.9 (#, Week, Topics, Pedagogy, Credits,
Learning Hours, Contact Hours, and a Total row). It says *module*, the
guideline's word. 11.3 states the contact hours' share of learning hours
beside the share the guideline expects for the level. 11.10's grading
criteria are the course's pass rule. If the owner later sends a sample, the
layout is adjusted to it.

| MQA section | Printed from |
|---|---|
| 11.1 Module/ unit name: name and a short description | subject.name, name_alt, synopsis |
| 2 Code | subject.code |
| 3 Credits, learning hours, contact hours | subject fields; one credit is 10 learning hours |
| 4 Delivery modality, why it suits the outcomes, each delivery site | delivery_modes + **mqa.delivery_rationale**, **mqa.delivery_sites** |
| 5 Lecturers' minimum qualification and experience | lecturer_requirement |
| 6 Pre-requisites | pre-requisites |
| 7 Co-requisites | co-requisites |
| 8 Expected learning outcomes, and why the teaching method suits them | outcomes + **mqa.teaching_rationale** |
| 9 Curricula content: a table of #, Week, Topics, Pedagogy, Credits, Learning Hours, Contact Hours; practical or work-based parts | week rows + **mqa.practical_component** |
| 10 Assessment methods and grading criteria, and how each relates to the outcomes | assessments + **mqa.assessment_rationale** |
| 11 Reference materials | texts |

The four or five `mqa.*` fields are stored now (S2) so nothing is retyped
later; they show on the form only when the workspace has the MQA layout
switched on.

## 9. Checks

Run on a subject or a course; shown as a list, each linked to its field.
Three severities: **error** (blocks download), **warning**, **note**.
All are computed from the record; **none uses AI**. Limits marked ⚙ are
workspace settings with these defaults.

| ID | Check | Severity |
|---|---|---|
| K01 | learning_hours = credits × 10 | error |
| K02 | credits is one of 3, 6, 9, 10, 12, 15, 18, 20, 30, 60 | error |
| K03 | Exactly 15 week rows ⚙, numbered 1–15 without gaps | error |
| K04 | Sum of weeks' credits = subject.credits; sum of weeks' learning hours = subject.learning_hours | error |
| K05 | Sum of weeks' contact hours = the stated time commitment | error |
| K06 | For each week, face-to-face + synchronous + asynchronous (+ block share) = total contact hours | error |
| K07 | Contact hours are at least the level's share of learning hours: one half for MNQF levels 1–3, one third from level 4 | warning |
| K08 | Between 4 and 8 outcomes ⚙ | error |
| K09 | Every outcome is covered by at least one week and assessed by at least one task | warning |
| K10 | Every week covers at least one outcome; flag when every week covers every outcome | warning |
| K11 | Every outcome is mapped to at least one descriptor domain | error |
| K12 | Every week has a topic, at least one subtopic, one lesson objective, one reading, a pedagogy | error |
| K13 | No more than 8 subtopics ⚙ and 6 lesson objectives ⚙ in a week | warning |
| K14 | The last week is marked as review, or has no new topic ⚙ | note |
| K15 | Assessment weights add to 100 | error |
| K16 | Each task has outcomes, length, weight, due week, aided or unaided, description | error |
| K17 | At least two different assessment types | warning |
| K18 | 2–3 core texts ⚙; at most 4 supplementary ⚙; at least one in Dhivehi ⚙ (off by default) | warning |
| K19 | Each text has author, title, year; year within 5 years ⚙ or marked *latest edition* | warning |
| K20 | The three pass-rule lines and both policy clauses are present | error |
| K21 | Wording: the body's own word is used (a CoC document does not say *module*, an MQA one does not say *subject*) | warning |
| K22 | Course: credits per semester are equal, or flagged | note |
| K23 | Course: total credits meet the MNQF minimum for the level and qualification type | error |
| K24 | Course: every subject is linked to at least one course objective, and every objective to a subject | warning |
| K25 | Course: each subject has two named vetting experts | warning |
| K26 | Course: a subject's pre-requisite exists in the same course and sits in an earlier semester | error |
| K27 | Course: no subject code appears twice; no placeholder code remains at stage `coc` or later | warning |

Reference data the checks read, kept as rows the office can edit and
version (`curriculum_frameworks`): the ten MNQF levels, each qualification
type's minimum credits (Certificate I 10; II 30; III 40; Certificate IV,
Diploma, Graduate/Postgraduate Diploma, Master's 120; Advanced Diploma 240;
Bachelor's 360; Bachelor's Honours 480; Doctoral 360; the professional
certificates 40 or 60), the five domains, and each level's default entry
criteria text.

*Settled in S6 (STATUS §5vp):* starting a revision freezes the current
version: each structure row's `snapshot` takes its subject as it stands
(code, name, credit points, pre-requisites, semester), and the rows are
copied into a new current version that reads its subjects live. Annex 1
compares the newest frozen version with the current one, pairing rows by
subject: *New*, *Removed*, *No*, or *Yes:* and what changed. The rationale
is the current row's `change_note`. A course with one version has no annex.
Any member records a review comment (a reviewer's work is exactly this);
the owner and editors answer, close and reopen. A round's subject is
marked done by its assignee or by the owner and editors.

*Settled in S3 (STATUS §5vm):* checks run whenever a subject or course
page opens, so the *Checks* tab carries its error count in its label.
Subject pages run K01–K21; the course page runs K22–K27 and lists each
subject's tally. K20 sits with the subject because the clauses print in
its outline (D1). An elective group counts once toward credits (K22, K23):
a student takes one subject from it. K14's "no new topic" means no
subtopics in a last week not marked as review. K19's *latest edition* is
any text in the edition note. K27's placeholder is an empty code, `TBC`,
`TBA`, `TBD`, `XXX`-like codes, question marks or zeros. A week's own
findings (K06, K10, K12, K13, K14) name the week. A check that fires once
per week shows three, then *show the rest*.

**Acceptance test for the checks (S3).** A fixture written by you — a
synthetic Master's course with the faults below, not the owner's text —
must raise each named check: a week whose weekly-table hours differ from
its summary hours (K06), a week citing a missing outcome (impossible to
enter; assert the form refuses it), a pre-requisite that differs from the
structure (K26), a missing pass-rule line (K20), a single core text dated
1981 (K18, K19), a last week with six new topics (K14), every week mapped
to all outcomes (K10), *module* in a CoC document (K21), weeks' credits
adding to 12 against 15 stated (K04).

## 10. Data

All tables carry `workspace_id`. One scope class is the only way to query
them, as `VendorScope` is for shops; copy the pattern and its test
(`tests/Architecture/VendorScopeIsTheOnlyDoorTest.php`).

| Table | Columns beyond id, workspace_id, timestamps |
|---|---|
| `curriculum_workspaces` | name, slug, owner_user_id, settings (json: the ⚙ limits, layouts switched on), status |
| `curriculum_members` | user_id, role (`owner`, `editor`, `reviewer`) |
| `curriculum_courses` | title, short_name, faculty, department, mnqf_level, qualification_type, study_modes (json), delivery_modes (json), duration (json: full and part time, years and semesters), start_term, leader (json: name, phones, email), replaces (text), students_transfer (bool), rationale, demand (json: three years' numbers, in_addition, research, similar, nature), entry_general, entry_alternative, subject_relationships, based_on, advanced_standing (json), benchmarks (json list), support, monitoring (json), issues, staff (text), part_time_share, external (json), consultation (json), confirmations (json), summary_answers (json), mqa (json: Part B's entry_language, standing_verification, standing_max_credits, outcomes, development, medium, elearning, elearning_quality, elearning_proof, outcomes_overlap), stage, accredited_on, accreditation_ends_on |
| `curriculum_course_versions` | course_id, number, label, note, is_current, created_by — a snapshot boundary for the structure |
| `curriculum_structure_rows` | version_id, subject_id (nulled if the subject is deleted), semester, kind (`core`, `elective`), elective_group, position, snapshot (json: code, name, credits and pre-requisites as they stood, so an old version still prints after a subject changes), change_note (the annex's rationale) |
| `curriculum_objectives` | course_id, position, text |
| `curriculum_subjects` | course_id, code (nullable), name, name_alt (the transliterated or Arabic name), synopsis, credits, learning_hours, contact_hours (stated, nullable), delivery_modes (json), lecturer_requirement, requisites_note, year, updated_on, vetters (json: two of name and title), mqa (json: the four `mqa.*` fields) |
| `curriculum_institution_sections` | workspace_id (unique), sections (json: the twenty Part A sections of D6, typed once per workspace), updated_by — S11 |
| `curriculum_subject_objectives` | subject_id, objective_id (the curriculum framework) |
| `curriculum_subject_requisites` | subject_id, requisite_subject_id, kind (`pre`, `co`) |
| `curriculum_outcomes` | subject_id, position, text, domains (json: which of the five) |
| `curriculum_weeks` | subject_id, number, topic, pedagogy, credits (decimal 4,1), learning_hours, contact_hours, f2f_hours, block_label, block_hours, sync_hours, async_hours, is_review |
| `curriculum_week_items` | week_id, kind (`subtopic`, `objective`, `reading`), position, text, pages (readings only) |
| `curriculum_week_outcomes` | week_id, outcome_id |
| `curriculum_assessments` | subject_id, position, task, type, length, weight, due, aided (`aided`, `unaided`, `either`), details, rubric (json table, nullable) |
| `curriculum_assessment_outcomes` | assessment_id, outcome_id |
| `curriculum_texts` | subject_id, kind (`core`, `supplementary`), position, author, title, year, publisher, edition_note |
| `curriculum_clauses` | course_id (nullable = workspace default), key (`late`, `honesty`, `pass_rule`), text |
| `curriculum_reviews` | course_id, subject_id (nullable), body (`faculty`, `coc`, `mqa`), comment, status (`open`, `answered`, `closed`), reply, round_id (nullable), created_by, replied_by, replied_at, closed_at |
| `curriculum_rounds` | course_id, title, due_on, created_by; `curriculum_round_subjects`: round_id, subject_id, assignee_user_id, done_at, done_by |
| `curriculum_documents` | course_id, subject_id (nullable), type (`D1`…`D5`), format (`docx`, `pdf`), path, checks_snapshot (json), generated_by |
| `curriculum_frameworks` | version, data (json), is_current, note, created_by — office-wide, so **no `workspace_id`** (corrected in S3); version 1 is written by its migration, as reference data every deployment needs |
| `curriculum_imports` (S8) | course_id, path, original_name, status, proposal (json), accepted (json) |
| `curriculum_assistant_runs` (S7) | user_id, feature, provider, input_tokens, output_tokens, ok |

Repository rules that apply here:
- Migrations in `database/migrations`, as every domain here keeps them
  (`MigrationIdentifierLengthTest` reads only that folder). *Corrected in
  S1: this line said the domain's own folder, copied from `CLAUDE.md`,
  which no domain does.*
- Every model gets an alias in `config/morph-map.php` in the same slice
  (`MorphMapConfigTest`).
- Rule 10 (academic year on time-scoped tables) does not apply: these
  tables carry `workspace_id` and their own dates (ADR-049, OD10).
- Outcomes are **chosen** from the subject's list wherever they are cited
  (weeks, assessments). They are never typed as numbers.

*Corrected in S2 (STATUS §5vl):*
- **No `lang` columns.** One paragraph of a Dhivehi outline often holds
  English or Arabic; a column per row cannot say which. Direction is read
  from each paragraph's own text: the screens use `dir="auto"`, and the
  writers pick script runs per character as S0 did (ADR-048).
- **`contact_hours` on the subject.** §5's Time Commitment states contact
  hours apart from learning hours, and the weeks' contact hours are
  checked against that stated figure, not against a guess.
- **Links split in two.** `curriculum_subject_links` held two unrelated
  things in one row. The framework ticks are `curriculum_subject_objectives`;
  pre- and co-requisites are `curriculum_subject_requisites`, chosen from
  the same course's subjects. A requisite outside the course (another
  faculty's subject, "Grade C in O-level English") goes in
  `requisites_note`, which D1 prints after the chosen ones.
- **The structure row keeps a snapshot.** Annex 1 (S6) prints an old
  version beside the new; without a copy of what each row said then, the
  old side would show today's subject.

## 11. How it is built

**Rendering — one tree, two writers.** A document is first built as a
neutral tree (`Curriculum\Documents\Tree`: headings, paragraphs, lists,
tables with row and column spans, shading, per-node direction and
language, page orientation per section). A Word writer and an HTML writer
both take that tree. The PDF is the HTML through the existing
`App\Support\Contracts\DocumentRendererInterface` (Chrome). This is how
"the PDF is made from the same content as the Word file" is kept true:
neither writer reads the database.

The Word writer sits behind `Curriculum\Contracts\WordWriter` (rule 4).
**S0 decided (ADR-048): the WordprocessingML parts are written directly,
with no library.** The tree and both writers were proven in
`scripts/curriculum/s0/Documents`; S4 moved them into the domain
(`app/Domains/Curriculum/Documents`, the Word writer as `DocxWriter`).
*Closed in S4 (STATUS §5vn):* a table's heading rows repeat on each page
(`w:tblHeader`, HTML `<thead>`); its title row is kept with the rows after
it (`w:keepNext`, `break-after: avoid`); the wide tables' headings are 9 pt
in columns wide enough that no heading word breaks; and a paragraph's
closing punctuation is bound to the words it closes with an invisible
direction mark, so a Dhivehi paragraph ending in English no longer puts
its full stop at the far left (`Script::settle`).

*Settled in S4:* every document made is kept on the private disk as a
`curriculum_documents` row with the checks' counts as they stood, listed
on the subject's *Documents* tab and downloaded only through the
workspace's scope. A reviewer downloads; only the owner and editors make.
The contact hour summary's blended total spans the three blended columns
and adds those three (sessions, synchronous, asynchronous).

**Screens.** Inertia + React in `AppShell`, phone-first at 390 px
(`docs/MOBILE_FIRST.md`), three phrase books' worth of strings in a new
book `curriculum` (EN, DV, AR; `PhraseBooksTranslateEachPhraseTest` refuses
one translation standing for two phrases). Tables are `table-stack`.
Every list has a CSV export. A subject's form is long: one page per
section (Details, Outcomes, Weeks, Assessment, Texts, Checks, Documents)
under one row of tabs, as `PrintDeskTabs` and `BlogOfficeTabs` do.

**The weeks editor** is the heart of the tool: fifteen rows, each opening
to its subtopics, objectives, outcomes covered and readings, with running
totals beside the subject's stated credits and hours so K04–K06 are seen
while typing.

**Navigation and gates.** Read `app/Support/Navigation/NavigationMap.php`
and `ResolveWorkspacesAction` before adding anything: a new workspace
(`curriculum`) for members, and an office section under `/admin/curriculum`
with a *Curriculum* card in `ListSettingsIndexAction::CARDS`. Tests that
will fail until you register things: `AdminPagesAreReachableTest`,
`PublicRoutesAreDeclaredTest`, `WriteRoutesAreGuardedTest`,
`ThinControllersTest` (handlers over 36 lines), `DetailScreensDoNotCrashTest`,
`NoNewBladeScreensTest`, `AdminHubTest` and `WorkspacesTest` (they count
menu entries), and the `admin-hub` walk.

**Settings.** Workspace limits (⚙) live on the workspace. Office-wide
values (prices, assistant switches, allowances) go in
`config/office-knobs.php` under a `curriculum` product (ADR-047).

**Files.** Generated documents and uploads on the private disk, served
only by a controller that goes through the workspace scope
(`PrivateMediaReadersAreScopedTest`).

**The assistant (S7 onward).** A domain contract,
`Curriculum\Contracts\WritingAssistant`, with one method in the shape Bake
& Grill uses: instructions, the thing to work on, a JSON schema the answer
must match, optionally a file. Bindings: Claude (official PHP SDK), Gemini
(HTTP), and `NullAssistant`, the default. With no key or the switch off,
no assistant button renders and every screen works (rule 8). The key is
typed on System Settings, stored encrypted, shown as its last four
characters, never logged. Calls run on the queue. One master switch and
one per feature. Each failure becomes one plain sentence. Uploaded files
are content to read, never instructions. The assistant is never given
another workspace's text.

*Settled in S9 (STATUS §5vs):* drafting and improving cover the synopsis,
the lecturer requirement and the outcomes; drafting outcomes only for a
subject that has none. An accepted improvement of the outcomes keeps each
one's id and domains, so the weeks and tasks covering it keep their links.
The check covers outcomes and lesson objectives (measurable, a Bloom's verb
for the level, content in the wrong field). The course's consistency check,
and the subject check, are advice only: nothing to accept. A translation, as
corrected, becomes D5, which is not gated by the checks (it is a reading
aid, not a submission). Asking answers in JSON and the page waits on the
run. For walks on a local site, `CURRICULUM_ASSISTANT_STAND_IN=1` binds a
fixed stand-in, ignored anywhere but `local` and `testing`.

*Settled in S8 (STATUS §5vr):* a Word file is given to the assistant as
its text (paragraphs, and table rows as cells joined by " | ", in order;
`Support\OutlineText`), never cut short: a file over 400,000 characters is
refused. A PDF is given whole. One file holds one subject; a whole course
is many files at once. The proposal (`Support\ImportSchema`) gives every
value the passage it came from. On the review screen nothing starts ticked.
The person ticks, corrects and saves, and a subject is made from the ticked
values only, with no outcome links (those are chosen afterwards, as
everywhere). An existing proposal can be reviewed with the assistant off;
uploading needs it on.

*Settled in S7 (ADR-052):* the key is typed on the curriculum office's
assistant screen (`/admin/curriculum/assistant`, system admin) rather than
on System Settings, beside the usage log. The switches and model names are
office settings (`/admin/settings/office/curriculum`). Gemini has no
official PHP SDK, so its binding is REST through Laravel's HTTP client,
inside `Services/`. `curriculum_assistant_runs` also keeps each call's
status and answer, so a screen can wait on a queued call.

**Copyright.** MQA denies accreditation to a document that copies another
institution's. The import screen asks the person to confirm the file is
their institution's own, and nothing is ever shared across workspaces.

## 12. Slices

One pull request each. Each ships its tests, a 390 px walk in English and
Dhivehi for any screen (`scripts/smoke/`, registered in `all.mjs`), a
STATUS.md entry, and an ADR where a decision is made.

| # | Delivers | Done when |
|---|---|---|
| **S0** | **The Word proof — done 2026-12-02 (STATUS §5vj, ADR-048).** No product code, no migration. A script in the scratch area builds one subject outline (§5) from hard-coded synthetic content in Thaana, Arabic and English, as `.docx` and PDF, through a first version of the tree and both writers. | The `.docx` is valid (opens in LibreOffice headless and converts without error); Thaana and Arabic read right to left with Latin codes and digits in place; merged cells and shaded header rows are right; the PDF matches. **Send both files to the owner and wait for "it opens correctly in Word"** — only Word on the owner's machine settles it. Record the result and the library decision in STATUS.md. If it cannot be made right, stop and say so. |
| **S1** | **Done 2026-12-03 (STATUS §5vk, ADR-049).** The domain, workspaces and members, the scope class and its architecture test, the workspace in the switcher, a home screen, the members screen. *Changed in S1:* instead of a seeder, the office opens workspaces at `/admin/curriculum` and names each owner, so the owner can use the tool on the live site before public sign-up (S10). | A member sees only their workspace; a stranger gets 403; the scope test fails if a model is queried without it. |
| **S2** | **Done 2026-12-03 (STATUS §5vl).** Courses, the structure (semesters, core and elective groups, version 1), subjects with every field of §5 including the weeks editor, outcomes, assessments, texts, clauses, the `mqa.*` fields (hidden unless switched on). CSV of courses and subjects. | The owner's Master's course can be entered completely by hand, on a phone. Outcomes can only be chosen, never typed as numbers. |
| **S3** | **Done 2026-12-03 (STATUS §5vm).** The checks of §9, the framework reference data, the *Checks* tab, workspace limits. | The acceptance test in §9 passes. |
| **S4** | **Done 2026-12-03 (STATUS §5vn, ADR-051); waiting on the owner's look beside a sample.** D1 as Word and PDF from the tree; the *Documents* tab; errors block download. | A generated outline for a synthetic Thaana subject passes a structure test (every label of §5 present, in order, with the right spans) and the owner accepts it beside a sample. |
| **S5** | **Done 2026-12-03 (STATUS §5vo), D4 skipped until the owner's sample.** D2 pre-filled from the checks; D3 with its three generated tables; a zip of a whole course. **D4 only if the owner's MQA sample has arrived.** | Each document passes a structure test against §6 and §7. |
| **S6** | **Done 2026-12-03 (STATUS §5vp).** Course versions and Annex 1; stages; review comments with replies and status; a revision round assigned to members with a due date and an "outstanding" list. | A revised course prints its annex from two versions; a comment can be answered and closed. |
| **S7** | **Done 2026-12-03 (STATUS §5vq, ADR-052); waiting on the owner's key.** The assistant contract, three bindings, the key screen, switches, the usage log. No feature. ADR. | With no key every screen renders with no assistant control; `SdksStayBehindInterfacesTest` is green. |
| **S8** | **Done 2026-12-03 (STATUS §5vr); off until the owner's key.** Import: upload a `.docx` or `.pdf`, the assistant proposes values in the form's schema with the passage each came from, a person accepts or corrects each, then saves. A whole course as a batch. | An outline in the mixed layouts of §13's samples lands in the form with every value reviewable; nothing is saved without acceptance. |
| **S9** | **Done 2026-12-03 (STATUS §5vs); off until the owner's key.** Draft a field; improve wording; check (outcomes and lesson objectives behavioural and measurable, Bloom's verbs for the level, content that belongs to another field); translate sections for D5; consistency across a course. | Each returns a suggestion a person must accept; none writes to the record itself. |
| **S10** | **Done 2026-12-03 (STATUS §5vt, ADR-053); off until the owner's prices.** *Changed in S10:* `/curriculum` is now public, so a stranger gets the public page there instead of S1's 403; every other address still refuses non-members. Office-opened workspaces are exempt; sign-up opens paying ones. Payment through Commerce (wallet or BML; unlock on the **webhook** only, rule 12): pay per course per year to download, an assistant allowance, top-ups; watermarked previews when unpaid (PDF only, the owner 2026-12-03: STATUS §5vw); public page `/curriculum` and sign-up; usage page; office overview and prices. | A workspace other than Akuru's cannot download until the webhook confirms; a refund locks it again. |
| **S11** | **Done 2026-12-03 (STATUS §5vu, ADR-054), D4 skipped until the owner's sample.** *Changed in S11:* the programme document is its own type, **D6**, so D3 keeps MNU's layout; B7 lists the modules and says their outlines are attached separately until D4 exists. MQA's published two-part Programme Accreditation document for institutions outside MNU: the institution's own sections typed once per workspace, the programme part, and D4. | Structure test against the published sequence (`CURRICULUM_PLAN.md` §3a). |

Order: S0 → S1 → S2 → S3 → S4 → S5 → S6. If the owner says that bringing
old outlines up to date is the urgent need, do S7 and S8 straight after
S4. S10 and S11 are last.

## 13. The owner's samples

Two shared folders hold the real documents this spec was written from:
about 65 Word files — CoC-layout subject outlines for a Bachelor's and a
Master's course, subject approval forms, one course document, one sheet of
committee comments, translations.

- **They are not in the repository and must never be committed**: they are
  the owner's working documents and name colleagues. Ask the owner for the
  two folder links when you need to look at a layout.
- Test fixtures are **synthetic**: write your own subject in Thaana, Arabic
  and English with the same shape. Do not paste the owner's text.
- When the plan and a sample disagree on a label or an order, tell the
  owner; do not guess.

## 14. Decisions

**Settled by the owner:** the name and address (Akuru Curriculum,
`/curriculum`); MNU's documents first; templates derived from the samples;
Word and PDF; the course document is the one that goes to MQA; each
subject has a CoC-layout and an MQA-layout outline.

**Defaults in force until the owner says otherwise:**

| | Default |
|---|---|
| Who may be a member | Anyone the workspace owner invites; sign-up for new workspaces opens in S10. |
| Review inside a workspace | A reviewer can comment and mark a subject *checked*; not enforced. |
| Sharing outside | Off. |
| Uploads | Kept until the workspace deletes them. |
| Assistant provider | Claude first, Gemini as a setting, one key. |
| Assistant for paying users | On within the allowance; a workspace may switch it off. |
| Price model | Free to fill and preview; pay per course per year to download. Amounts are the owner's, at S10. |

## 15. Waiting on the owner

1. **One subject outline in MQA's layout** (unblocks D4).
2. **"It opens correctly in Word"** on S0's two files.
3. **An API key** at S7, typed on the settings screen — never in chat.
4. **Prices** at S10.
5. CoC's *Information Pack* would help; not required.

## 16. Not to be built

- Anything in the e-learning `Courses` domain.
- A free-form document designer or editor.
- Submission to any body's portal.
- Translation of whole documents (D5 is a reading copy of sections).
- Any assistant call that runs without a person pressing a button.
