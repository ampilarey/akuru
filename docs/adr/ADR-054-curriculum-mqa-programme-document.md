# ADR-054: MQA's programme document is its own type (D6), with Part A once per workspace

- **Status:** accepted, 2026-12-03 (Akuru Curriculum S11, STATUS §5vu)
- **Context:** CURRICULUM_BUILD_SPEC §12 S11 wants MQA's published two-part Programme Accreditation document for institutions outside MNU: the institution's sections typed once per workspace, the programme part, and D4. MQA publishes the sequence but no Word template (CURRICULUM_PLAN §3a). The owner said not to build D4, the module outline in MQA's layout, from the published description alone.

## Decision

1. **A new document type, D6**, not a variant of D3. D3 is MNU's course approval form and keeps its own layout; D6 follows MQA's sequence. Both come from the same course record, and the same checks gate both.
2. **Part A lives once per workspace** in `curriculum_institution_sections`: eighteen sections in the guideline's four groups (capacity and management; coordinator and teaching staff; assessment policies; withdrawal and refund). It has its own page, `/curriculum/institution`. Every programme document in the workspace prints it. Empty sections print blank, and the course's MQA tab counts them.
3. **Part B is built from the record wherever the record holds the answer:** entry criteria, advanced standing, objectives as goals, study and delivery modes, each outcome's descriptor domains for the grid (B5), and the subjects for the summary (B6). The five fields the record lacks (language requirement, programme outcomes, how it was developed, medium of instruction, e-learning readiness) sit in a `mqa` json column on the course.
4. **Shown only with the workspace's MQA layout on** (the existing Limits switch). Off, the page and its writes return 404 and D6 is refused.
5. **D4 waits.** B7 lists the modules and says their outlines are attached separately. When the owner's sample arrives, D4 is built as its own slice, and B7 can then bind the outlines in. *(Superseded 2026-12-03, STATUS §5vx: the owner said to build D4 from the published guideline; it is built, and D6's section 11 binds the outlines in.)*

## Consequences

- Institutions outside MNU can produce MQA's document without retyping what MNU's D3 already holds.
- `CurriculumMqaTest` holds the published sequence, the grid ticks, the totals, the landscape section and the off state. The `curriculum-mqa` walk holds the screens.

## Amendment, 2026-12-03 (STATUS §5vx, §5vy)

The guideline itself was read (Guideline No. 2022/G-39, chapter 2). D6 now prints its numbers and titles: PART A 1–4 in twenty sections (not eighteen), PART B 5–11. Part B gained fields for 6.2, 6.3, 8.2, 8.3 and the overlap note of 9. Section 11 carries each module's outline (D4), built from the guideline at the owner's word.
