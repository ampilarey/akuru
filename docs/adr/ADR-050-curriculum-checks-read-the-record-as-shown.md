# ADR-050: Curriculum checks read the record as the screens show it; the framework is office-wide

- **Status:** accepted, 2026-12-03 (Akuru Curriculum S3, STATUS §5vm)
- **Context:** CURRICULUM_BUILD_SPEC §9 lists 27 checks, which must not use
  AI. An error blocks download (S4). The checks need reference data (MNQF
  levels, each qualification's fewest credits) that the office edits and
  versions, and limits that each workspace sets.

## Decision

1. **The checks take the record as the subject and course screens present
   it** (`SubjectRecordsAction::present`, `CourseRecordsAction::present`),
   not from their own queries. What a person sees and what the checks read
   cannot drift apart, and the checks stay inside the workspace scope
   (ADR-049) with no door of their own.
2. **Checks run whenever the page opens**, so the Checks tab can carry its
   error count. A subject is a few dozen rows. S4 runs the same checks
   again before a download; nothing is cached that could go stale.
3. **`curriculum_frameworks` is office-wide, with no `workspace_id`.** Every
   workspace reads the same national framework. Each save is a new version
   made current, so a later record can say which minimums it was checked
   against. Version 1 is written by the migration: it is reference data
   every deployment needs, not demo content. No seeder is run on production.
4. **Workspace limits live in `curriculum_workspaces.settings.limits`**,
   with defaults in code (`WorkspaceLimits::DEFAULTS`). The owner sets
   them; a floor above its ceiling is raised to meet it.

## Consequences

- The spec's rule "every table carries `workspace_id`" now has one stated
  exception (§10).
- A later check is one more method in `RunChecksAction`, reading the same
  presented arrays.
