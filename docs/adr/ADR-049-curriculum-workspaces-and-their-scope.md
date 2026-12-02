# ADR-049: Curriculum workspaces, their one door, and no academic year

## Context

Akuru Curriculum (`docs/CURRICULUM_BUILD_SPEC.md`) holds each institution's
own course documents: Akuru's first, other institutions' once they pay.
MQA denies accreditation to a programme document found to copy another
institution's, so one workspace seeing another's rows is the failure that
matters most.

Rule 10 says a table recording something that happens in time carries
`academic_year_id`. The academic years are Akuru's school's; a paying
institution has none of them, and a course outline is not a school event.

## Decision

1. **A workspace and its members.** `curriculum_workspaces` and
   `curriculum_members` (owner, editor, reviewer). Every later curriculum
   table carries `workspace_id`.
2. **One door.** `CurriculumScope` (workspace, person, role) comes only
   from `ResolveCurriculumScopeAction`, which reads the person's membership
   row in an active workspace. Every workspace Action takes it first and
   filters by its workspace id; member-side controllers import no model
   and open every method with `authorizeCurriculum()`. This is the shop
   pattern (`VendorScope`), and `CurriculumScopeIsTheOnlyDoorTest` holds it
   the same way.
3. **Membership, not a role, opens the workspace.** *Curriculum* is in a
   person's switcher when they belong to an active workspace, as an
   enrolment puts *My learning* there. No role is created; a system admin
   who is not a member is refused like anyone else.
4. **The office opens workspaces** (`/admin/curriculum`, `role:super_admin`)
   and names each owner; the owner adds the rest by an existing account's
   email, verified mobile or ID card. Public sign-up comes with payment
   (S10). The office sees each workspace's size, never its courses.
5. **No academic year (OD10).** Curriculum tables carry `workspace_id` and
   their own dates — an outline's *Updated*, a course's start term as text,
   accreditation dates — not `academic_year_id`. Rule 10 is about the
   school's time-scoped records; it does not apply here.

## Consequences

- A person in several workspaces works in one at a time, chosen on the
  workspace home and remembered in the session.
- A workspace's owner cannot be changed or removed from the members screen;
  a change of owner is an office job, not built yet.
- Suspending a workspace closes it to its members at once and keeps its
  rows.
