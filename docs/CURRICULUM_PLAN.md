# Akuru Curriculum — plan v0 (2026-11-28)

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

## 4. The data (provisional until OM0)

All additive. One table per kind of fact, plus one open table for the fields
only one format asks for, so a new format field never needs a migration.

| Table | Holds |
|---|---|
| `curriculum_workspaces`, `curriculum_members` | The institution, its people and their role (owner, editor, reviewer). |
| `curriculum_courses` | Title, awarding body, level, credits, duration, mode of delivery, entry requirements, language of instruction, status. |
| `curriculum_modules` | Code, title, credits, contact and self-study hours, semester, prerequisites, aim, teaching methods. |
| `curriculum_outcomes` | Learning outcomes, ordered, for a course or a module. |
| `curriculum_topics` | Topics and subtopics as a tree, with week and hours. |
| `curriculum_assessments` | Type, weight, week, description. |
| `curriculum_links` | Which outcome each topic and each assessment serves (the mapping tables most formats repeat). |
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
  list, each linked to the field: assessment weights add to 100; hours add
  to the credit value; weeks are continuous; every outcome is assessed;
  every topic serves an outcome; required fields are filled. These are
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
| OD1 | What "course" and "outline" mean | A course (the approved programme) has modules; each module has an outline. |
| OD2 | Formats at launch | CoC and MQA only. Others are added as templates later. |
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

## 13. Slices (one PR each; tests and a 390 px walk in English and Dhivehi with each)

| Slice | Delivers | Depends on |
|---|---|---|
| **OM0** | **Read the samples.** A field map of CoC and MQA side by side; the list of course documents; a proof that the real Word files can be filled. This plan revised to v1. No product code. | The owner's samples. |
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

1. **Samples**, as Word files where they exist: the blank CoC format, the
   blank MQA format, one or two filled examples of each, and each course
   document meant by "course documents". Sent as files, not pasted.
2. **Which output each regulator accepts** (Word, PDF, or a portal).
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
