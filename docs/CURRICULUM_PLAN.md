# Akuru Curriculum — plan v0.3 (2026-12-02)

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

## 4. The data (CoC subject outline from the samples; the rest provisional)

All additive. One table per kind of fact, plus one open table for the fields
only one format asks for, so a new format field never needs a migration.

| Table | Holds |
|---|---|
| `curriculum_workspaces`, `curriculum_members` | The institution, its people and their role (owner, editor, reviewer). |
| `curriculum_institution_sections` | The institution's own facts and policies (MQA's Part A): typed once per workspace, used in every programme document. |
| `curriculum_frameworks` | Reference data the office maintains, versioned: the levels, minimum credits, descriptor domains and default entry criteria. |
| `curriculum_courses` | The programme: title, level, credits, duration, mode of study, delivery modality, medium of instruction, entry and alternative entry, advanced standing, goals, how it was developed, accreditation date and expiry, status. |
| `curriculum_modules` | The subject: code, name, synopsis, credits, total learning hours, time commitment (contact hours), year, semester, mode(s) of delivery and sites, lecturers' minimum qualification and experience, pre- and co-requisites, date updated. |
| `curriculum_weeks` | One row per teaching week: pedagogy, credits, learning hours, contact hours and their blended split (face-to-face, block session, synchronous, asynchronous), readings with page ranges. |
| `curriculum_clauses` | Standard text typed once for a workspace or a course and printed in every subject: late work, academic honesty, the pass rule. |
| `curriculum_rounds` | A revision round: which subjects, assigned to whom, due when, what is outstanding. |
| `curriculum_outcomes` | Learning outcomes, ordered, for a course or a module. |
| `curriculum_topics` | A week's topic, its subtopics and its lesson objectives, as a tree. |
| `curriculum_assessments` | Task, learning outcomes assessed, length, weight, due week, aided or unaided, details, and a marking rubric where there is one. |
| `curriculum_links` | Which outcome each topic and each assessment serves, and which level descriptor domains each outcome meets (MQA's mapping grid). |
| `curriculum_references` | Reading list entries, structured (author, year, title, publisher). |
| `curriculum_staff` | People named on documents, with qualifications. |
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
| Check | Reads a module and lists concerns: an outcome that cannot be assessed, a verb too weak for the level, a topic no outcome covers, a reference older than a set age. | Deciding which matter. |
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
| OD2 | Formats at launch | MNU's CoC and MQA only. Others are added as templates later. |
| OD3 | Output | Word and PDF for every document. |
| OD4 | How outside users pay | Free to fill and preview; pay per course per year to download; assistant top-ups. |
| OD5 | Who may sign up | Anyone with a verified phone or email; the office can suspend a workspace. |
| OD6 | Assistant provider | Claude first; Gemini available as a setting. One key, typed on System Settings. |
| OD7 | Assistant for outside users | On, within the purchased allowance. Off for a workspace that chooses so. |
| OD8 | Review step | Optional per workspace: a module can be marked *checked* by a reviewer before download. Not enforced. |
| OD9 | Language of documents | Whatever is typed. No automatic translation at launch. |
| OD10 | Academic year on revisions | An effective date and a free-text intake, not Akuru's academic year table. Needs an ADR. |
| OD11 | Sharing outside the workspace | A read-only link to a generated document, switched on per document, off by default. |
| OD12 | Keeping uploads | Kept until the workspace deletes them; deleted with the workspace. |
| OD13 | Who it is sold to first | MNU's own course leaders (CoC and MQA formats); other institutions (MQA only) after. |
| OD14 | Words on the screens | MNU's: *course* and *subject*. Each document prints its own body's words. |

## 13. Slices (one PR each; tests and a 390 px walk in English and Dhivehi with each)

| Slice | Delivers | Depends on |
|---|---|---|
| **OM0** | **Read the samples.** Begun 2026-12-02: the CoC subject outline and its checklist are mapped (§3c). Left: the MQA document and the CoC course-level form mapped beside it; **a proof that a subject outline in Thaana comes out of the tool as a correct Word file**; this plan revised to v1. No product code. | An MQA document and the CoC course form from the owner. |
| OM1 | Workspaces, members, roles, the scope class and its architecture test. Akuru's workspace seeded. | OM0 |
| OM2 | Courses and modules: the forms for shared facts (outcomes, topics tree, assessments, links, references, staff), with revisions. CSV export of each list. | OM1 |
| OM3 | Formats and document types as data; the format-specific fields; the no-AI checks. | OM2 |
| OM4 | Word output for the module outline in both formats; download; template versions. | OM3 |
| OM5 | PDF output; the course documents; zip of a course. | OM4 |
| OM6 | The assistant contract, the two adapters, the null default, the key screen, switches, usage log. No feature yet. ADR. | OM1 |
| OM7 | Import an old outline: upload, propose, review, accept; batch for a course. | OM3, OM6 |
| OM8 | Draft, improve wording, check, consistency across a course. | OM6 |
| OM9 | Payment: the product, the unlock on the webhook, watermark on unpaid previews, allowances and top-ups, the office's price settings. | OM5 |
| OM10 | Public sign-up page, the workspace owner's usage and billing page, the office's overview. | OM9 |

OM1–OM5 give Akuru a working tool with no AI and no payment. OM6–OM8 add
the assistant. OM9–OM10 open it to others. The order can change after OM0:
if updating old outlines is the urgent need, OM6 and OM7 move ahead of OM5.

## 14. What the owner provides

1. ~~CoC subject outlines~~ **Received** (§3c).
2. **Still needed:**
   - **An MQA document** for one of these courses: the programme
     accreditation document as it was (or will be) submitted. Without one,
     the MQA side rests on the published guideline alone.
   - **The CoC's course-level form** — the *Course Approval Form for New and
     Revised Courses* the checklist cites — and the course specification,
     curriculum map and financial plan if they are separate files.
   - **A blank copy of the current CoC subject outline template**, if MNU
     issues one, so the output matches the official layout and not a
     lecturer's copy of it.
   - **How each is submitted** in practice: email, a portal, on paper; Word
     or PDF.
3. **Answers to §12**, or silence, which takes the defaults.
4. **An API key** from Anthropic or Google when OM6 is reached, typed on the
   settings screen. Never sent in chat.
5. **Prices** when OM9 is reached.

## 15. Not in this plan

- Submitting to a regulator's portal.
- Automatic translation of document content.
- Linking a module here to a course in the e-learning engine (possible
  later through a contract; the engine stays subject-ignorant, rule 6).
- A free-form document designer.
