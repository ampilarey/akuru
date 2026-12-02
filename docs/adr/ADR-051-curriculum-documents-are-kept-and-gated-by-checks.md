# ADR-051: Curriculum documents are made only when the checks pass, and kept

- **Status:** accepted, 2026-12-03 (Akuru Curriculum S4, STATUS §5vn)
- **Context:** CURRICULUM_BUILD_SPEC §4 makes every document from the record, as Word and PDF, and §9 says an error blocks download. S10 will charge per course per year to download, so later slices need to know what was made, when, and from what state.

## Decision

1. **A document is made only when the subject's checks show no error.** `SubjectDocumentAction::make` runs `RunChecksAction` first and refuses with the count. The tab shows why and links to the Checks tab instead of offering the buttons.
2. **Word and PDF come from one tree.** `SubjectOutline::build` turns the presented record into a `Tree`; `Contracts\WordWriter` (bound to `DocxWriter`) and `HtmlWriter` → `PdfConverterInterface` (Chrome) both write it. A test compares the two texts paragraph by paragraph.
3. **Every document made is kept** as a `curriculum_documents` row with its file on the private disk (`local`), its type (D1…D5), format, size and a snapshot of the checks' counts. The file is read back only through the workspace's scope (`SubjectDocumentAction::file`), so a document id from another workspace is a 404. It does not go through `ReadGeneratedDocumentAction` (report cards and certificates). Reviewers download; owners and editors make.
4. **Punctuation follows the words.** Each writer appends an invisible direction mark (LRM or RLM) to a paragraph whose last word is in the other direction (`Script::settle`). Word and Chrome then both keep the full stop with the words it closes.

## Consequences

- S10 can count downloads and gate them per course and year from these rows, without making the files again.
- Files accumulate. A retention rule (keep the latest of each type and format per subject) can be added when the office asks; nothing depends on old files.
