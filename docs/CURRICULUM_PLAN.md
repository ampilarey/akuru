# Akuru Curriculum — plan v1.1 (2026-12-02)

> **To build this, read `docs/CURRICULUM_BUILD_SPEC.md`, not this file.**
> This plan is the history — how each fact was learned, in the order it
> was learned, corrections included — and several of its early sections
> are superseded. The build spec is the clean brief, and it wins wherever
> the two disagree.

> The owner's brief (2026-11-28): a tool that makes course outlines. Akuru
> Institute uses it; other people use it after paying. There is a standard
> format for the Committee on Courses (CoC) and one for MQA. Mostly the same
> information is on both; the layout and some fields differ. Information
> repeats inside one outline (topics and subtopics appear in more than one
> place) and across the outlines of one course. Course documents can be
> added. Every document is filled automatically and downloaded in the
> required format. Claude or Gemini can be connected to make the writing
> easier and to check it. Old outlines can be uploaded so the tool fills the
> parts and sets the format, because many outlines and course documents are
> out of date.
>
> **Nothing here is built.** The owner asked for a plan only. This is v0: it
> was written **before any sample was seen**, so every field name in §4 is a
> working guess. Slice OM0 replaces the guesses with what the samples say,
> and the plan is revised before OM1 starts.

> **v0.1 (2026-12-02):** the owner asked that MQA's website be read. §3a
> records what MQA's own published documents say; it replaced several
> guesses and added a level the first draft missed (facts about the
> institution). The CoC format is still unseen.
>
> **v0.2 (2026-12-02):** the owner said what the two are. **CoC is the
> Committee on Courses of the Maldives National University (MNU)**, whose
> format is needed *before* a course goes to MQA. **"Course document" means
> the MQA document** (§3a). §3b records this and what follows from it.
>
> **v0.3 (2026-12-02):** the owner shared a folder of real samples: 35
> files of CoC-format subject outlines for two courses, with the faculty
> committee's checklists. Nine were read in full. §3c records the CoC
> subject outline's real structure, which replaces the guesses for that
> document. The samples hold no MQA document and no course-level CoC form.
>
> **v0.4 (2026-12-02):** a second folder: a whole Master's course as it
> went to CoC — the **Course Approval Form**, the committee's **comments**
> on it, the subject approval forms, the subject outlines and English
> translations of their Arabic sections. §3d. The CoC side is now seen end
> to end; only an MQA document is still unseen.
>
> **v1 (2026-12-02):** the owner's three answers (§3e): the course document
> in the second folder **is** what goes to MQA; there is no blank template,
> so the templates are made from the files given; submissions are Word and
> PDF. Every sample the plan was waiting for is in hand, the slices are
> reordered for MNU's documents first, and OM0 has one thing left: the
> proof that Word comes out right in Thaana and Arabic.
>
> **v1.1 (2026-12-02):** the owner corrected §3e: **the subject outline for
> CoC and the one for MQA are different layouts of almost the same
> information.** Every outline in the two folders is the CoC layout, so the
> MQA layout is unseen. §3f; the MQA outline moves up to OM5.

Written against `main` at `f88b5c9` (#854). Names of existing code were read
from the tree. The Bake & Grill notes in §6 were read from
`ampilarey/Bakeandgrill` (read-only) the same day.

---

## 1. Shape of the thing

One sentence: **enter each fact once; every document is a view of it.**

- A **workspace** belongs to one institution. Akuru Institute has one and
  pays nothing. Anyone else gets one by signing up and pays to download.
- A workspace holds **courses** (what MQA approves: a certificate, a
  diploma). A course holds **modules** (subjects). *This reading of "the
  same information on more than one outline in the same course" is an
  assumption: one course, several module outlines that all repeat the
  course's own facts. OM0 confirms it.*
- Facts live at the level they belong to. The course's name, level, credits,
  entry requirements and duration are typed once on the course and appear in
  every module outline. A module's outcomes, topics, subtopics, weekly plan,
  assessments and references are typed once on the module and appear in
  every place a format repeats them.
- A **format** is a regulator's standard: CoC, MQA. A format has one or more
  **document types**: the module outline, and each course document.
- A **document** is one document type filled for one course or module. It is
  generated, never typed. Changing a fact and pressing *Generate* gives the
  new file.
- **Import** reads an old outline and proposes values for the form. A person
  confirms them.
- **The assistant** drafts and checks wording. It is optional and can be
  switched off; nothing depends on it.

**Name: Akuru Curriculum** (the owner, 2026-11-28: "its not only for
outlines" — it holds the course documents too). One word everywhere: the
domain `Curriculum`, the table prefix `curriculum_`, the address
`/curriculum`. The e-learning engine already calls a course's lesson
structure an "outline" (`Courses`, the outline editor), which is a second
reason not to name this after outlines.

### Where it lives

Inside the Akuru app, as its own section — not a separate app or server.
- **Code:** a domain of its own, `app/Domains/Curriculum`, beside the other
  24. It shares sign-in, Commerce and the document renderer through their
  contracts and reads no other domain's models.
- **Public page:** `/curriculum` — what it is, the price, sign-up.
- **The tool:** `/curriculum/…` after sign-in, as its own workspace in the
  switcher beside Institute, School and Bookstore. Someone who holds only
  this workspace sees only it.
- **The office:** `/admin/curriculum` (formats, templates, usage) and a
  *Curriculum* card on `/admin/settings`.
- **One login.** Akuru staff use the account they have; an outside lecturer
  signs up with a phone or email as a Bookstore customer does.
- **Its own address later, if wanted:** `curriculum.akuru.edu.mv` on the
  same app, the way the Bookstore's shop host works. Not at launch.

## 2. Who uses it

| Who | Does what |
|---|---|
| A lecturer or coordinator | Fills the course and module forms, imports old outlines, generates documents. |
| A reviewer in the same workspace (head of department, academic board) | Reads, comments, marks a module *checked*. |
| The workspace's owner | Invites members, pays, sees usage. |
| Akuru's office | Maintains the formats and templates, sets prices, switches the assistant on or off, sees all workspaces' usage (not their content). |

## 3. How it fits what exists

| Need | What Akuru already has | What this adds |
|---|---|---|
| A home | 24 domains under `app/Domains`; Inertia + React `AppShell`; phone-first rules | A new domain, `Curriculum`. It imports no other domain's models (rule 3). |
| PDF | `DocumentRendererInterface` (HTML → Chrome PDF), used for report cards and print proofs; Thaana and Arabic already render | Templates for each document type. |
| Word files | Nothing writes `.docx` today | A second renderer behind the same kind of contract (§7). One new dependency. |
| Payment | Commerce: wallet, BML card, webhook confirmation (rule 12) | A product to buy: download rights and assistant credits (§9). |
| Settings on a screen | `config/office-knobs.php` and `/admin/settings` (ADR-047) | A *Curriculum* card: prices, limits, assistant switches. |
| An AI seam | `Pronunciation` keeps its model behind a domain contract, flagged off by default (rule 8) | A general assistant contract, modelled on Bake & Grill's (§6). |
| Three languages | Phrase books in EN, DV, AR | The tool's screens in all three. Document *content* is in whatever language the lecturer types; see OD9. |

Rules that shape the design: no SDK in domain logic (rule 4); thin
controllers (rule 5); AI only behind a contract, flagged, and everything
works with it off (rule 8); access to anything paid depends on the BML
webhook, never the return page (rule 12); every pseudo-polymorphic column
registers its alias (ADR-005).

## 3a. What MQA publishes (read 2026-12-02 from mqa.gov.mv)

Read: the site's pages, and three documents in full text — *Guidelines for
Programme Accreditation* (Guideline No. 2022/G-39, 17 October 2022), *The
Maldives National Qualifications Framework* (V2.2, effective 1 January
2017) and *Entry Criteria for MNQF Qualifications*. Not yet read: the
Regulation for Programme Accreditation (R-77/2022), the application form,
the Policy for Student Enrolment and Teaching (G-6/2022) and the e-learning
guidelines. OM0 reads those.

**MQA's words for things.** What Akuru calls a course, MQA calls a
**programme**; approval is **Programme Accreditation** (the name changed
from *Programme Approval* on 16 May 2022). The thing submitted is the
**Programme Accreditation document**, with an application form. A programme
is made of **modules or units**, each with a **module outline**. So the
plan's reading (OD1) holds: one programme, several module outlines.

**The document's structure is published**, in Chapter 2 of the guidelines.
It has two parts, and applicants are asked to "follow the sequence":
- **Part A — the institution:** capacity and management (introduction,
  organisation, facilities, internal quality assurance); the programme
  coordinator and teaching staff (minimum number, minimum qualifications,
  the ratio of PhDs and Master's, workload, appraisal, student evaluation);
  general assessment policies (processes, proctoring, reporting progress,
  graduation requirements, academic misconduct); student withdrawal and
  refund policies.
- **Part B — the programme:** admission (general and alternative entry,
  language); advanced standing; programme description (goals, outcomes, how
  it was developed, mode of study, delivery modality, medium of
  instruction); e-learning readiness where it applies; a mapping grid of
  every module's learning outcomes to the framework's level descriptors; a
  programme summary table; the module outlines.

**A module outline has eleven sections** (11.1–11.11): name and short
description; code; credits, learning hours and contact hours; delivery
modality (with why, and each delivery site); minimum qualification and
experience of lecturers; pre-requisites; co-requisites; expected learning
outcomes (with why the teaching method suits them); curricula content as a
weekly table (week, topics, pedagogy, credits, learning hours, contact
hours); assessment methods and grading criteria (with why each suits the
outcomes); reference materials.

**Rules that can be checked by the tool without AI:**
- One credit is 10 learning hours.
- Contact hours are expected to be half of learning hours for Certificate 1
  to 3, and a third for Certificate 4 and above.
- A semester is at least 15 weeks.
- Each level has minimum credits (MNQF §5.4): Certificate I 10, II 30,
  III 40; Certificate IV and Diploma 120 with 90 at the level; Advanced
  Diploma 240; Bachelor's 360; and so on up the ten levels.
- The level descriptors have five domains (knowledge and understanding;
  practice; generic cognitive skills; communication, ICT and numeracy;
  autonomy, accountability and working with others). The mapping grid marks
  each outcome against them.
- Entry criteria per level are published and can be offered as the default
  text for a programme at that level.
- Accreditation lasts five years; renewal is applied for at least six
  months before it ends.

**What this changes in the plan:**
1. **A third level of facts: the institution.** Part A is the same in every
   programme document an institution submits. It is typed once per
   workspace and reused. §4 gains `curriculum_institution_sections`.
2. **MQA does not publish a Word template.** Only PDFs are offered; the
   guidelines describe the sequence and give three table layouts. So for
   MQA the tool builds the document from the published structure. The
   "fill the regulator's own Word file" approach in §7 applies only where a
   regulator supplies one — which may be the case for CoC.
3. **The checks in §5 become specific** (the list above), and the framework
   itself — levels, minimum credits, descriptor domains, entry criteria —
   is reference data the office maintains, with a version.
4. **Renewal dates.** A programme records when it was accredited; the tool
   reminds the workspace before the six-month point.
5. **Copyright is an accreditation criterion.** The guidelines say the
   document "must be an authentic work done by the applicant" and that one
   infringing another institution's work is denied. So: an import is only
   of the workspace's own documents (the upload screen says so and asks for
   confirmation); no content ever crosses workspaces; the assistant is
   never shown another workspace's text; and its drafts are suggestions a
   person rewrites and owns.
6. **How a submission is made is not stated** on the site ("via the set
   arrangements"); no portal or file format was found. The owner knows
   this from practice (§14).
7. **Akuru's own field has its own standard:** *Minimum Standards in
   Educational Programs of Qur'anic Knowledge* (version 15.06.2025). OM0
   reads it, since Akuru's programmes fall under it.

## 3b. The two formats, and the order they come in (the owner, 2026-12-02)

| | For | Its format |
|---|---|---|
| **1. CoC** | MNU's Committee on Courses, a subcommittee of its Academic Senate that approves new courses and changes to existing ones. A course goes to MQA only after CoC approves it. | MNU's own. **Not yet seen.** Public descriptions of MNU's process name four things a course leader prepares: a course specification, a curriculum map, the subject outlines and a financial plan; MNU's curriculum development and approval manual is said to carry the templates and checklists. That is a pointer to what to ask for, not a specification: OM0 works from the files the owner sends. |
| **2. MQA** | The Maldives Qualifications Authority. | The Programme Accreditation document (§3a) — what the owner calls the **course document**. Its structure is published. |

**What follows:**
- **Two vocabularies for the same things.** MNU says *course* and
  *subject*; MQA says *programme* and *module or unit*. The owner's brief
  used MNU's words. The record is one; each format prints its own words.
  The tool's screens use the owner's: **course** and **subject**.
- **An order, not only two layouts.** A course has a stage: drafting, with
  CoC, approved by CoC, with MQA, accredited. The MQA document is generated
  from the same record once CoC has approved, so nothing is typed twice.
  Comments from CoC are kept against the course.
- **The CoC pack has parts MQA does not ask for** — a financial plan, at
  least — and MQA's Part A (the institution) is not a CoC matter. These are
  the "some other information" the brief mentioned; `extra_values` and
  format-specific document types carry them.
- **Who the outside users are** changes with this. The CoC format matters
  only to MNU's faculties, schools and centres. An institution outside MNU
  needs only the MQA format. So a workspace chooses its formats, and the
  price may differ (OD4, OD13).

## 3c. What the owner's samples show (read 2026-12-02)

The folder: subject outlines "in CoC format" for a Bachelor's course and a
second course, under revision for September 2026, with a *Module Approval
Checklist for Faculty Curriculum Committee* per subject and the
department's own note asking lecturers to revise them. Nine of the 35 files
were read in full, chosen to cover the oldest and newest layouts, the
smallest and largest files and each sub-folder. The samples are the
owner's working documents: nothing from them is copied into this
repository, and no person in them is named here.

**The CoC subject outline, as it really is.** A title block (*Subject
Outline*, the course, the subject), then eight numbered sections:

| # | Section | Holds |
|---|---|---|
| 1 | Subject Details | A table: faculty, subject code, subject name, credits, total learning hours, mode(s) of delivery, minimum qualification and experience of lecturers, pre- and co-requisites, time commitment (total contact hours), year, semester. |
| 2 | Synopsis | One paragraph. |
| 3 | Expected Learning Outcomes | A numbered list. |
| 4 | Curricular Content | **Three views of the same fifteen weeks.** (a) A *Contact Hour Summary*: per week, face-to-face hours, and for blended delivery the face-to-face block sessions, synchronous and asynchronous hours, with totals. (b) A weekly table: week, topics, pedagogy, credits, total learning hours, total contact hours, and the blended split again. (c) *Lesson objectives, concepts and readings*: for each week the topic, its subtopics, lesson objectives, which learning outcomes it covers, and readings with page ranges. |
| 5 | Assessment of Learning | A table: task, learning outcomes assessed, length, weight, due week, aided or unaided. Then the rule for passing, then details of each task; some subjects add marking rubrics as tables. |
| 6 | Late Application of Assignment | Standard policy text. |
| 7 | Academic Honesty and Plagiarism | Standard policy text. |
| 8 | Core and Supplementary Texts | Two lists. |

Then an *Updated* date.

**The repetition the owner described is exactly here:**
- A week's topic is typed in the weekly table and again in the week's
  detail; its contact hours in the summary, the weekly table and (as a
  total) in Subject Details.
- Learning outcomes are numbered once and cited by number in every week
  and every assessment.
- The subject's code and name are in the title, in Subject Details and in
  the checklist.
- Sections 6 and 7, the lecturer requirement and much of the assessment
  pattern are the same text in every subject of the course.

**A third body, before CoC.** The *Faculty Curriculum Committee* endorses
each subject first, on a checklist the subject's developer fills: about
150 yes/no lines — the title, each Subject Details field, the outcomes,
the contact hour summary, **eight criteria for each of the fifteen weeks**,
each assessment, the texts — with remarks, a declaration and signatures.
So the order is: faculty committee → CoC → MQA.

**Rules the checklist and the department's note state**, all checkable:
- Between 4 and 8 expected learning outcomes, using Bloom's action verbs,
  aligned to the MNQF level descriptors and to the course's outcomes.
- Contact hours shown for all 15 weeks; for blended delivery, the three
  kinds of hours given.
- Each week: topics, objectives aligned to content, readings, pedagogy,
  credits, learning hours, contact hours.
- Each assessment: task, outcomes, length, weight, due date, aided or
  unaided, description; the pass rule, late and plagiarism references
  stated.
- Texts within the last five years, or the latest edition.
- The department's own: two or three core texts and at most four
  supplementary, all obtainable, one in Dhivehi; the same assessment
  pattern across the course's subjects; not too many lesson objectives.

**What the samples get wrong — which is the case for the tool.** Across
nine files of one format: the section is *Subject Details* in most and
*Unit Details* in one; *Credit and Learning Hours* or *Credit Points*;
"4." is on the Curricular Content heading in some and missing in others;
the assessment table has different columns in different files; the
course's name is spelled two ways; several subjects still carry a
placeholder code; week details are paragraphs in some files and tables in
others. And one outline states 15 credits and 150 learning hours while its
own weekly table adds to 12 and 120. Every one of these is prevented when
the document is generated from one record, or caught by a check.

**Language.** The outlines are written in Dhivehi and Arabic under English
labels, and one is Dhivehi throughout, labels' values included. Documents
are right-to-left with Thaana and Arabic in the same line as Latin codes
and numbers. **Word output in Thaana is therefore the first thing to
prove** (fonts, direction, tables), ahead of any other part of OM4.

**What this changes in the plan:**
1. The CoC subject outline is no longer a guess: §4's tables are revised to
   it (weeks carry subtopics, objectives, outcomes covered, readings and a
   blended split; assessments carry outcomes, length, due week, aided or
   unaided, details and a rubric).
2. **Standard clauses** (late work, plagiarism, the pass rule, the
   lecturer requirement) are typed once per course or workspace and
   printed in every subject.
3. **The checklist is a generated document too.** The tool fills the lines
   it can verify from the record and leaves the judgement lines to the
   developer. Its 120 per-week lines are the clearest saving in the
   samples.
4. **Stages gain one:** drafting → faculty committee → CoC → MQA.
5. **House rules** — a workspace's own limits (text counts, outcome
   counts) — are settings the checks read, beside the regulators' rules.
6. **Import has real material**: these files are what OM7 must read, mixed
   layouts and all. They become its test set, kept outside the repository.
7. **A revision round is a first-class job**: the department's note is a
   work order — these subjects, these people, this deadline, this
   checklist. The tool can assign subjects to lecturers and show what is
   outstanding.

**Not in the samples:** any MQA document; the CoC's course-level form (the
checklist cites a *Course Approval Form for New and Revised Courses*, with
a curriculum framework at its clause 20); a course specification,
curriculum map or financial plan.

## 3d. A whole course as it went to CoC (second folder, read 2026-12-02)

Thirty files for one Master's course. Read in full: the course form, the
committee's comments, three subject approval forms, three subject outlines
and one translation file. As before, nothing from them is committed and
nobody in them is named.

**The Course Approval Form for New and Revised Courses** is the CoC's
course-level document. Six parts and an annex:

| Part | Holds | Comes from |
|---|---|---|
| A. General | Title, proposing faculty, MNQF level, study mode, delivery mode, duration full- and part-time, starting year and term, course leader and contact. | The course record. |
| B. Course details | Whether it replaces a course; the academic rationale. | Typed once. |
| C. Demand | Projected student numbers for three years; market research or needs assessment; similar courses elsewhere and what is distinctive; the students it is aimed at. | Typed once. |
| D. Admissions and structure | General and alternative entry criteria. **The course structure**: per semester, each subject's code, name, pre-requisite, credit points, contact hours and nominal hours, with semester and grand totals; the electives list. **The curriculum framework**: course objectives down, subjects across, ticked. **The level descriptors table**: every subject's every learning outcome against the five MNQF domains. Advanced standing. | **Almost entirely the subject records**: three large tables that restate what the outlines already say. |
| E. Development and monitoring | Benchmarked universities; the two experts who vetted each subject; student support; monitoring and evaluation; teaching staff; share taught part-time; external involvement; consultation with other departments; six confirmations. | Typed once, plus the vetting table from the subjects. |
| F. Summary | The head of department's checklist — about 25 yes/no lines on development, MNQF duration and credits, entry, workload balance, subjects, resources — and signatures. | Most lines answerable from the record. |
| Annex 1 (revised courses) | The old structure beside the new, semester by semester and for electives, each change with its rationale. | Two versions of the course record. |

The form says it "should be accompanied by all documents necessary for
Maldives Qualification Authority", so the MQA document travels with it,
and that proposals go in at least two months before a course is announced.
It fixes the credit values a subject may carry: 3, 6, 9, 10, 12, 15, 18,
20, 30 or 60.

**So the repetition is larger than one outline.** A subject's code, name,
credits, hours and pre-requisite are typed in its outline, its approval
form, the structure table, the electives table and the annex; its learning
outcomes in its outline and again, one row each, in the level descriptors
table. In the form read, the same subject carries different codes in
different tables, and an outline's pre-requisite differs from the
structure's.

**The committee's comments are a list of checks.** Its review of this
course, subject by subject, is the best specification of what the tool
must catch before a human committee has to:

| The committee wrote | The tool's answer |
|---|---|
| Weeks show one number of contact hours in the weekly table and another in the summary. | Cannot happen: both print from one row. |
| Weeks cite a learning outcome number that does not exist. | Cannot happen: outcomes are chosen, not typed. |
| Topics in the weekly table differ from the weekly details. | Cannot happen. |
| The outline's pre-requisite differs from the course structure. | Cannot happen. |
| The line *Complete all assessment components* is missing from the pass rule. | A standard clause, printed in every subject. |
| The outline's format is wrong. | Cannot happen. |
| *Module* is used where *subject* is meant. | A wording check per format. |
| The single core text is a 1981 edition; a text has no author. | A check: edition age, required fields of a reference. |
| Week 15 introduces new topics; it should be a review week. | A house rule. |
| Every week is mapped to all the outcomes. | A check that flags it for a look. |
| Several weeks are combined in one row; tasks are written where topics belong. | The form has one row per week. |
| Subtopic lists are very long. | A house limit. |
| Learning outcomes and weekly objectives are not behavioural or measurable. | The assistant's *Check* (§6), against Bloom's verbs for the level. |
| Content and rubrics were adapted from another field's subject. | The assistant's *Check*. |

Ten of the fourteen need no AI.

**Translation is part of the job.** The outlines are written in Arabic;
the committee reads English, and asked whether subject names need Arabic.
The folder has a file per subject holding English translations of the
Arabic sections. So OD9 changes: the assistant translates a subject's
sections for the committee's reading copy, marked as a translation and
checked by the lecturer.

**Other things learned:**
- The faculty committee's checklist is called the **Subject Approval Form**
  here. Same content as §3c's.
- The same outline template is headed *Module Details*, *Module Name* in
  this course and *Subject Details* in the other folder: label variants of
  one template, which the format's field list must carry.
- Contact hours for a 15-credit Master's subject are 54, against 40 to 56
  in the Bachelor's samples. The tool shows MQA's expected share and lets
  the course set its own figure.
- **The course leader on the form is the owner.** The first user of this
  tool is its commissioner, doing this work now.

**What this changes in the plan:**
1. **The Course Approval Form is a generated document**, most of part D and
   much of E and F filled from records. `curriculum_courses` gains the
   demand, rationale, benchmarking, support, monitoring and consultation
   fields; a course has **objectives** as well as each subject's outcomes,
   linked subject by subject (the curriculum framework).
2. **A course has versions.** Annex 1 is the difference between two of
   them, each change with a rationale. `curriculum_revisions` becomes a
   real version of the structure, not only a log.
3. **Electives and semesters** are part of the structure: a subject is
   core or one of an elective group, in a semester, full- and part-time.
4. **Each subject records who vetted it** (two experts).
5. **Review comments are kept against the course and each subject**, with
   a status, so a second submission answers the first one's comments.
6. **§5's checks are now a concrete list** — the table above — and the
   committee's comment sheet is the acceptance test for OM3: run the tool
   over this course and it must raise every line it claims to.
7. **Translation joins the assistant's features** (§6), with its own
   switch.

## 3e. The owner's answers (2026-12-02), and what they settle

1. **"The course document in the MNU folder is the MQA document."** The
   file read in §3d — headed *Course Approval Form for New and Revised
   Courses* — is the document that goes on to MQA for an MNU course. So for
   MNU there is **one course document**, seen first by the faculty
   committee, then CoC, then MQA. *(v1.0 also said "one set of subject
   outlines"; the owner corrected that the same day — §3f.)*

   This differs from MQA's published guideline (§3a), which describes a
   two-part Programme Accreditation document with the institution's own
   policies in Part A. The plan takes the owner's word for MNU's practice
   and keeps §3a's structure as **a second format, for institutions outside
   MNU**, built later (OM11). The facts §3a established still apply to
   every course: the credit and hour rules, minimum credits per level, the
   five descriptor domains, the entry criteria, the five-year cycle.
2. **"I don't have a blank template. You can make the template from the
   files I gave."** The tool's templates are derived from the samples: one
   clean layout per document, taking the most complete and most recent
   sample as the pattern and settling each place the samples disagree
   (§3c). Where they disagree on a label, the newest files' wording is
   used. The owner sees each generated document beside a sample before it
   is accepted (OM4).
3. **"I submit Word and PDF."** OD3 is settled: every document downloads as
   both, and the PDF is made from the same content as the Word file so the
   two cannot differ.

**The documents the tool makes for an MNU course** (all seen in the
samples):

| Document | One per | Mostly filled from |
|---|---|---|
| Subject outline, CoC layout | subject | The subject's record. |
| Subject outline, MQA layout (§3f) | subject | The same record, plus four or five fields of its own. |
| Subject approval form (the faculty committee's checklist) | subject | The tool's own checks; judgement lines left to the developer. |
| Course document (the Course Approval Form, with its annex for a revised course) | course | The course record, the subjects, two versions of the structure. |
| English reading copy of Arabic or Dhivehi sections | subject | The assistant, checked by the lecturer. |
| Reply to a body's comments | course | The review comments and what was changed. |

## 3f. Two layouts of the subject outline (the owner, 2026-12-02)

"Course outline for CoC and MQA are different, but almost the same
information." This is the brief's first sentence, now pinned to a document:
**each subject has two outlines, one in CoC's layout and one in MQA's.**
The file names in the first folder said as much ("CoC format").

**What is in hand.** All twenty-odd outlines read or listed in the two
folders are the CoC layout (§3c): the Master's ten were checked heading by
heading and are the same eight sections. **No outline in MQA's layout has
been seen.** What is known of it is MQA's published description: eleven
sections per module (§3a).

**The two side by side, from §3a and §3c:**

| MQA's section | In the CoC outline | To print the MQA outline, the tool |
|---|---|---|
| 11.1 Name and short description | Title, Subject Details, Synopsis | reuses them. |
| 11.2 Code | Subject Details | reuses it. |
| 11.3 Credits, learning hours, contact hours | Subject Details (credits, total learning hours, time commitment) | reuses them, and states the contact share against MQA's half or third. |
| 11.4 Delivery modality; **why it suits the outcomes; every delivery site** | Mode(s) of delivery only | reuses the mode; **needs two fields the CoC outline does not have.** |
| 11.5 Lecturers' minimum qualification and experience | Subject Details | reuses it. |
| 11.6 Pre-requisites | Combined in one field | splits the field. |
| 11.7 Co-requisites | Combined in one field | splits the field. |
| 11.8 Expected learning outcomes; **why the teaching method suits them** | Outcomes only | reuses the outcomes; **needs one field.** |
| 11.9 Curricula content: week, topics, pedagogy, credits, learning hours, contact hours; practical or work-based parts | The weekly table, with the same columns plus the blended split | reuses the table; a field for practical parts where there are any. |
| 11.10 Assessment methods and grading criteria; **how each relates to the outcomes** | The assessment table (with outcomes per task), the pass rule, details, rubrics | reuses them; **needs one field**, or builds the sentence from the outcomes per task. |
| 11.11 Reference materials | Core and supplementary texts | reuses them. |

Only in the CoC outline, and left out of MQA's: the contact hour summary,
the week-by-week subtopics, lesson objectives and readings, the late-work
and academic honesty clauses, year and semester, the *Updated* date.

So the owner's description holds exactly: one record prints both, and the
MQA layout costs **four or five extra fields per subject**, each a short
explanation. Those are natural first drafts for the assistant.

**What this changes:**
1. Each subject has two generated outlines. The form marks which fields
   are for CoC only, MQA only, or both, so a lecturer sees why a field is
   there.
2. The MQA outline moves from the end of the plan to **OM5**, beside the
   course document.
3. **A sample of the MQA-layout outline is the one thing still needed**
   (§14). Without it the layout is built from MQA's published description
   and the owner corrects it against what MQA actually accepts.

## 4. The data (MNU's documents from the samples)

All additive. One table per kind of fact, plus one open table for the fields
only one format asks for, so a new format field never needs a migration.

| Table | Holds |
|---|---|
| `curriculum_workspaces`, `curriculum_members` | The institution, its people and their role (owner, editor, reviewer). |
| `curriculum_institution_sections` | The institution's own facts and policies (MQA's Part A): typed once per workspace, used in every programme document. |
| `curriculum_frameworks` | Reference data the office maintains, versioned: the levels, minimum credits, descriptor domains and default entry criteria. |
| `curriculum_courses` | The course: title, faculty, MNQF level, credits, study and delivery modes, duration full- and part-time, start term, course leader, medium of instruction, entry and alternative entry, advanced standing, rationale, demand and projected numbers, benchmarks, student support, monitoring, staffing, external involvement, consultation, accreditation date and expiry, stage. |
| `curriculum_course_versions` | A version of a course's structure: its semesters, core subjects and elective groups. Annex 1 is two versions side by side, each change with its rationale. |
| `curriculum_reviews` | A body's comments on a course or a subject, each with a status and the reply. |
| `curriculum_modules` | The subject: code, name, synopsis, credits, total learning hours, time commitment (contact hours), year, semester, mode(s) of delivery and sites, lecturers' minimum qualification and experience, pre- and co-requisites, date updated. |
| `curriculum_weeks` | One row per teaching week: pedagogy, credits, learning hours, contact hours and their blended split (face-to-face, block session, synchronous, asynchronous), readings with page ranges. |
| `curriculum_clauses` | Standard text typed once for a workspace or a course and printed in every subject: late work, academic honesty, the pass rule. |
| `curriculum_rounds` | A revision round: which subjects, assigned to whom, due when, what is outstanding. |
| `curriculum_outcomes` | A course's objectives and each subject's learning outcomes, ordered. |
| `curriculum_topics` | A week's topic, its subtopics and its lesson objectives, as a tree. |
| `curriculum_assessments` | Task, learning outcomes assessed, length, weight, due week, aided or unaided, details, and a marking rubric where there is one. |
| `curriculum_links` | Which outcome each topic and each assessment serves, and which level descriptor domains each outcome meets (MQA's mapping grid). |
| `curriculum_references` | Reading list entries, structured (author, year, title, publisher). |
| `curriculum_staff` | People named on documents, with qualifications; and the two experts who vetted each subject. |
| `curriculum_extra_values` | A value for a field one format needs and the tables above do not carry, by field key. |
| `curriculum_formats`, `curriculum_document_types` | CoC, MQA; each document type with its template file, its version and its field list. |
| `curriculum_documents` | A generated file: which type, which course or module, which template version, when, by whom, a snapshot of the data used. |
| `curriculum_imports` | An uploaded old outline, the proposed values, what was accepted. |
| `curriculum_revisions` | What changed on a course or module, by whom, when. |
| `curriculum_assistant_runs` | Each assistant call: who, which feature, tokens, cost. No document text. |

Every row carries `workspace_id`, and one scope class is the only door to
it, as `VendorScope` is for shops (`VendorScopeIsTheOnlyDoorTest` is the
model for the test).

Rule 10 (time-scoped data carries the academic backbone) does not fit as
written: a paying workspace has no Akuru academic year. A revision carries
the date it takes effect and a free-text intake or year. OD10 records this.

## 5. Formats and templates

- **The field list** for a document type is data: which shared facts it
  uses, which extra fields it adds, which are required, and the order. The
  form a lecturer sees is built from it, so a field only MQA asks for
  appears only when MQA is among the workspace's chosen formats.
- **A template has a version.** When a regulator revises its form, the
  office uploads the new template as a new version. Old documents keep the
  version they were made with; new ones use the latest.
- **Checks that need no AI** run before every download and are shown as a
  list, each linked to the field: MQA's own rules from §3a (ten learning
  hours a credit, the contact-hour share for the level, fifteen-week
  semesters, the level's minimum credits, module credits adding to the
  programme's); assessment weights add to 100; weeks are continuous; every
  outcome is assessed and mapped to a descriptor domain; every topic serves
  an outcome; required fields are filled. These are
  cheap, exact and catch most of what makes a regulator send a form back.

## 6. The assistant (Claude or Gemini)

**What Bake & Grill does, and what is taken from it.** One class
(`App\Domains\Ai\Assistant`) is the only place that asks a model for
anything. Its one method takes the instructions, the thing to work on, a
JSON schema the answer must match, and optionally a picture or PDF. Claude
is called through the official PHP SDK (`anthropic-ai/sdk`) with a
schema-constrained answer; Gemini through plain HTTP with a response schema.
The provider, key and model are picked on an admin screen
(`BillReaderSettings`): a typed key is stored encrypted, never sent back to
a screen (only its last four characters), and a key in `.env` is the
fallback. `AiFeatures` holds a master switch and one switch per feature;
a feature asks `on()` before it calls. Every failure becomes one plain
sentence (`AssistantUnavailable`): key refused, busy, unknown model, no
answer. Tests bind a stand-in.

**What changes for Akuru.**

- The contract is domain-owned: `Curriculum\Contracts\WritingAssistant`,
  with a Claude adapter and a Gemini adapter bound in the container. No SDK
  class appears in an Action (rule 4, `SdksStayBehindInterfacesTest`).
- A third binding, `NullAssistant`, is the default. With no key or with the
  switch off, every assistant button is absent and every screen still works
  (rule 8).
- The key is typed on System Settings, stored encrypted, shown as its last
  four characters. It never goes in chat, the repository or a log.
- Calls run on the queue with a visible "working" state: a long import must
  not hold a web request open.
- The model is a setting; the default is the provider's current recommended
  model, changed on the screen without a deploy.

**Features, each with its own switch.**

| Feature | What it does | Stays the person's |
|---|---|---|
| Read an old outline | Proposes values for the form from an uploaded file (§8). | Accepting each value. |
| Draft | Writes a first version of one field (an aim, an outcome, a topic description) from the fields around it. | Editing and saving. Nothing is saved by the assistant. |
| Improve wording | Rewrites the selected text more clearly, same meaning. Shown beside the original. | Choosing which to keep. |
| Check | Reads a subject and lists concerns: an outcome or weekly objective that is not behavioural or measurable, a verb too weak for the level, content that belongs to another field. (What can be checked exactly is checked without it: §3d.) | Deciding which matter. |
| Translate | Puts a subject's Arabic or Dhivehi sections into English for the committee's reading copy, marked as a translation. | Checking the translation. |
| Consistency across a course | Lists contradictions between modules of one course. | Fixing them. |

**Guard rails.** A workspace's content is sent only when one of its members
presses a button. Uploaded files are treated as content to read, never as
instructions to follow. The assistant's output is always labelled as a
suggestion until a person saves it. Usage is counted per workspace and
capped (§9).

## 7. Getting documents out

Two outputs, because regulators differ on which they accept (OD3):

- **Word (`.docx`).** The regulator's own Word file is the template: the
  office marks where each field goes, and the tool fills those marks,
  repeating table rows for topics, outcomes and assessments. This keeps the
  regulator's exact layout without rebuilding it. It needs one new library
  (PhpWord's template processor is the candidate), kept behind
  `Curriculum\Contracts\WordRenderer`. **OM0 must prove this on the real
  CoC and MQA files before anything else is built**, because nested tables
  and merged cells are where template filling fails.
- **PDF.** Through the existing `DocumentRendererInterface`. Either a
  designed HTML template per document type, or the filled Word file
  converted. OM0 decides which, by looking at what the regulators expect.

A course's documents download one at a time or together as a zip.

## 8. Bringing old outlines in

1. Upload a `.docx` or `.pdf` (size and type checked; stored privately).
2. The text is extracted. A Word file is read directly. A text PDF is read
   directly; a scanned one goes to the assistant as a document. **Without
   the assistant, import is unavailable** and the form is filled by hand;
   the screen says so.
3. The assistant returns values in the form's own schema, each with the
   passage it came from.
4. The person sees the form with proposed values beside the source text,
   accepts or corrects each, and saves. Fields the file did not cover are
   listed as *still to fill*. Fields the current format requires but the old
   outline never had are the "out of date" list.
5. The upload is kept with what was accepted, so an import can be audited.

A whole course can be imported as a batch: several files, one review queue.

## 9. Money

- Akuru's own workspace is free and uncapped.
- For everyone else the default (OD4) is: **free to sign up, fill and
  preview; pay to download.** A purchase unlocks one course's documents in
  all formats for a year, with regenerations included, and comes with an
  allowance of assistant use. More assistant use is bought as a top-up.
- Paid through Commerce: wallet or BML card. The unlock is granted on the
  webhook only (rule 12). A refund takes it back.
- Previews of unpaid documents are watermarked, as print proofs are.
- Prices and allowances are office settings, not code.

## 10. Privacy and safety

- One workspace never sees another's courses, files or usage. Akuru's office
  sees usage numbers, not content, unless the workspace's owner asks for
  help and grants access.
- Uploaded files and generated documents are on the private disk, served
  only through a scoped controller (`PrivateMediaReadersAreScopedTest`).
- Nothing personal is required in an outline beyond staff names and
  qualifications. The plan asks for no ID numbers.
- Sending a file to Claude or Gemini sends it to that company. The sign-up
  page and the upload screen say so, and a workspace can leave the
  assistant off.

## 11. Risks

| Risk | What the plan does about it |
|---|---|
| A paying workspace uploads another institution's document | MQA denies accreditation for copied work (§3a). The upload asks the person to confirm the document is their institution's own; nothing crosses workspaces. |
| The formats differ more than "mostly the same" | OM0 maps both field by field before any table is made. The open `extra_values` table absorbs the differences. |
| A regulator's Word layout cannot be filled reliably | OM0 proves it on the real files. The fallback is a rebuilt layout, shown to the owner beside the original before it is accepted. |
| Import puts a wrong value in a regulator's document | Nothing is saved without a person accepting it; each value shows its source passage. |
| Assistant cost runs away | Per-workspace caps, a usage page, a master switch, queue limits. |
| The assistant writes something untrue (a reference that does not exist) | Drafted references are marked unverified until a person confirms them; the check feature never invents sources. |
| A format changes after documents were made | Templates are versioned; a document records its version; the course page says which documents are on an old version. |
| Scope creep into a general document editor | The tool fills fixed formats. It is not a word processor; free layout is out of scope. |

## 12. Decisions for the owner (defaults apply unless changed)

| # | Decision | Default |
|---|---|---|
| OD1 | What "course" and "outline" mean | A course (MQA's *programme*) has subjects (MQA's *modules*); each subject has an outline. Settled by §3a and §3b. |
| OD2 | Formats at launch | MNU's set (§3e). MQA's published two-part document for other institutions comes after (OM11). |
| OD3 | Output | **Settled by the owner:** Word and PDF for every document. |
| OD4 | How outside users pay | Free to fill and preview; pay per course per year to download; assistant top-ups. |
| OD5 | Who may sign up | Anyone with a verified phone or email; the office can suspend a workspace. |
| OD6 | Assistant provider | Claude first; Gemini available as a setting. One key, typed on System Settings. |
| OD7 | Assistant for outside users | On, within the purchased allowance. Off for a workspace that chooses so. |
| OD8 | Review step | Optional per workspace: a module can be marked *checked* by a reviewer before download. Not enforced. |
| OD9 | Language of documents | Whatever is typed. The assistant can produce an English reading copy of Arabic or Dhivehi sections, checked by the lecturer (§3d). |
| OD10 | Academic year on revisions | An effective date and a free-text intake, not Akuru's academic year table. Needs an ADR. |
| OD11 | Sharing outside the workspace | A read-only link to a generated document, switched on per document, off by default. |
| OD12 | Keeping uploads | Kept until the workspace deletes them; deleted with the workspace. |
| OD13 | Who it is sold to first | MNU's own course leaders; other institutions, on MQA's published format, after. |
| OD15 | Templates | **Settled by the owner:** made from the samples; the newest files' wording where they disagree. |
| OD14 | Words on the screens | MNU's: *course* and *subject*. Each document prints its own body's words. |

## 13. Slices (one PR each; tests and a 390 px walk in English and Dhivehi with each)

| Slice | Delivers | Depends on |
|---|---|---|
| **OM0** | **Read the samples — done (§3a–§3e).** One thing left, and it is a proof, not product code: a subject outline with Thaana and Arabic content written out as a Word file and as a PDF, opened in Word, compared with a sample. If Word output cannot be made right, the plan changes before anything is built on it. | — |
| OM1 | Workspaces, members, roles, the scope class and its architecture test. Akuru's workspace seeded. | OM0 |
| OM2 | Courses and subjects: the course record, the structure by semester with electives, and for each subject its details, outcomes, fifteen weeks (topics, subtopics, objectives, hours and their blended split, readings), assessments, texts and standard clauses. CSV export of each list. | OM1 |
| OM3 | The checks, with no AI: the regulators' rules (§3a), the checklist's and the department's (§3c), and the committee's (§3d). **Acceptance test: the Master's course of §3d entered as it was submitted raises every comment the tool claims to catch.** | OM2 |
| OM4 | The subject outline in CoC's layout as Word and PDF, from the template derived from the samples; the owner compares it with a sample. | OM3 |
| OM5 | **The subject outline in MQA's layout** (§3f), from the same record. The subject approval form, pre-filled from the checks. The course document, with its three generated tables. Zip of a course. | OM4 |
| OM6 | Course versions and the annex for a revised course; stages (faculty committee, CoC, MQA); review comments kept with their replies; a revision round assigned to lecturers with a deadline. | OM5 |
| OM7 | The assistant contract, the two adapters, the null default, the key screen, switches, usage log. No feature yet. ADR. | OM1 |
| OM8 | Import an old outline: upload, propose, review, accept; a whole course as a batch. Test set: the owner's two folders. | OM3, OM7 |
| OM9 | Draft, improve wording, check (behavioural outcomes, Bloom's verbs for the level), translate for the reading copy, consistency across a course. | OM7 |
| OM10 | Payment: the product, the unlock on the webhook, watermark on unpaid previews, allowances and top-ups, the office's price settings. Public sign-up, the workspace owner's usage and billing page, the office's overview. | OM6 |
| OM11 | MQA's published two-part Programme Accreditation document (§3a) — the institution's own facts typed once, the programme part, and the MQA-layout outlines from OM5 — for institutions outside MNU. | OM6 |

OM1–OM6 give the owner a working tool for MNU's documents with no AI and
no payment. OM7–OM9 add the assistant. OM10 opens it to others; OM11 adds
their format. **If bringing the old outlines up to date is the urgent
need — the two folders suggest it is — OM7 and OM8 move ahead of OM5.**

## 14. What the owner provides

1. ~~Samples~~ **All received** (§3c, §3d): subject outlines, approval
   forms, the course document that goes to MQA, a committee's comments.
   ~~Blank templates~~ none exist; derived from the samples (§3e).
   ~~How documents are submitted~~ Word and PDF (§3e).
2. **Still needed: one subject outline in MQA's layout** — any subject,
   as it was sent to or accepted by MQA (§3f). Every outline in the two
   folders is the CoC layout.
   **Would also help, not required:** the CoC's *Information Pack*, which
   the course form says to read first.
3. **Answers to §12**, or silence, which takes the defaults.
4. **An API key** from Anthropic or Google when OM6 is reached, typed on the
   settings screen. Never sent in chat.
5. **Prices** when OM9 is reached.

## 15. Not in this plan

- Submitting to a regulator's portal.
- Translating whole documents. (An English reading copy of a subject's sections is in: §3d.)
- Linking a module here to a course in the e-learning engine (possible
  later through a contract; the engine stays subject-ignorant, rule 6).
- A free-form document designer.
