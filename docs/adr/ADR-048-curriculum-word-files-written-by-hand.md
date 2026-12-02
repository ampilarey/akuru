# ADR-048: Akuru Curriculum writes Word files by hand, from one document tree

## Context

Akuru Curriculum (`docs/CURRICULUM_BUILD_SPEC.md`) must produce subject
outlines and course documents as Word files and as PDFs. The owner submits
both. The content is mostly Dhivehi (Thaana) and Arabic under English
labels, often in one line with Latin subject codes and digits, in tables
whose cells are merged across and down.

The spec named PhpWord as the candidate library and left the choice to
slice S0, a proof on synthetic content.

## Decision

- **One neutral tree, two writers.** A document is first built as a tree
  (`Curriculum\Documents`: headings, paragraphs of runs, lists, tables with
  column and row spans and shading, sections with an orientation). A Word
  writer and an HTML writer both read only that tree. The PDF is the HTML
  printed by the existing `PdfConverterInterface` (headless Chrome). The
  Word file and the PDF therefore cannot say different things.
- **The Word writer writes WordprocessingML itself** — the handful of XML
  parts a `.docx` holds — with no library. It cuts every run of text by
  script (Thaana, Arabic, Latin) and gives each its complex-script font
  (Faruma, Traditional Arabic), its direction (`w:rtl`) and its language;
  gives each paragraph `w:bidi` when it reads right to left; writes merges
  as `gridSpan` and `vMerge`; and keeps the schema's element order, which
  Word enforces.
- Right-to-left paragraphs are aligned to their own side by writing no
  `w:jc` at all, which avoids the ambiguity of `left` and `right` in a
  right-to-left paragraph.
- Fonts are named, not embedded. The PDF embeds Faruma and Amiri from the
  app's own print fonts.

PhpWord was not tried. The hand-written writer is about 300 lines, needs no
new dependency, and S0 showed it working on every point that matters.

## Evidence (S0, 2026-12-02)

`scripts/curriculum/s0-word-proof.php` builds one subject outline in the
CoC layout from synthetic content. Its `.docx` has nine well-formed parts;
LibreOffice opens and converts it without error to the same 11 pages as the
Chrome PDF; in both, Thaana and Arabic read right to left with codes and
digits in place, merges across and down are right, and shaded header rows
show. **Word itself was not available here**; the files were sent to the
owner to open in Word, and any problem found is fixed before S4.

## Consequences

- Any feature the documents need is a few lines in one writer — but every
  one must be written. Known for S4: repeating a table's header rows on
  each page and keeping a table's title row with its first rows; numbered
  lists are plain-text markers, not Word numbering.
- A paragraph that reads right to left and ends in an English sentence
  shows that sentence's final full stop at the left, as Word itself does.
  Authors keep a sentence in one language, or the tree may add a
  direction mark later.
- A future need for embedded images, comments or tracked changes would be
  written by hand too, or would reopen this decision.
