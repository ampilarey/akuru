# ADR-053: Curriculum billing unlocks on the webhook only, is off until prices, and exempts Akuru's workspaces

- **Status:** accepted, 2026-12-03 (Akuru Curriculum S10, STATUS §5vt)
- **Context:** CURRICULUM_BUILD_SPEC §12 S10 wants other institutions to pay per course per year to download final documents, with an assistant allowance and top-ups, and watermarked previews while unpaid. The owner has not set prices. Rule 12: paid access depends on the BML webhook, never the return address; the wallet is append-only and lives in Commerce.

## Decision

1. **Prices are office settings** (`config/office-knobs.php`, product `curriculum`, groups *Prices* and *Sign-up*): a master switch, the course-year price, the tokens it brings, the top-up price and tokens, and public sign-up. All empty and off. Charging is in force only with the switch on **and** a course-year price above zero; until then nothing is charged and nothing is locked.
2. **Who pays:** each workspace carries `settings.billing`. Workspaces the office opens are `exempt` (Akuru's own; the default when unset). Workspaces opened by public sign-up are `paying`. The office can switch either way on its list.
3. **What a purchase is:** a `curriculum_entitlements` row (`course_year` for one course, or `topup`). A course-year runs one year from the day it is paid. Top-up tokens do not expire. Each paid grant is its own allowance: use is drawn, call by call, from what was held at that moment (the grant ending soonest first), so a renewed year starts whole and use beyond what was held is not carried as a debt. *(Amended 2026-12-03, STATUS §5vv: the first rule — unexpired grants less all use ever — charged a past year's use to the renewal.)* At zero, `AssistantAction::offered` returns nothing.
4. **How it is paid:** the wallet debits at once through Commerce's `DebitWalletAction` in one transaction with the grant. A card opens a Finance payment (`InitiatePayablePaymentAction`, payable alias `curriculum_entitlement` in the morph map). The grant happens only in a listener on Finance's `PaymentConfirmed`, which fires from the verified webhook. A full `PaymentRefunded` marks the entitlement refunded, and its course locks again. Only the workspace owner buys.
5. **Unpaid means preview, not refusal:** subject outlines, the course document and the reading copy still come out, stamped *PREVIEW — not for submission* (banner and footer) and recorded with `preview: true`. The zip of final documents is refused until paid. Checks still gate every document (ADR-051). *(Amended 2026-12-03, STATUS §5vw, the owner's decision: a preview is a PDF only, because the mark in a Word file can be deleted by hand; Word is refused until the course is paid for.)*
6. **`/curriculum` is public:** a member gets their home; anyone else gets a page that says what the tool is, the price while charging is on, and the sign-up form while sign-up is on. A user may own at most three workspaces opened this way.

## Consequences

- Nothing changes for Akuru's own workspaces, or for anyone, until the owner types prices and turns charging on.
- A stranger at `/curriculum` now sees the public page rather than 403; every other curriculum address still refuses non-members.
- `CurriculumBillingTest` and the `curriculum-billing` walk hold the unlock-on-webhook, the refund lock, the exemption and the off state.
