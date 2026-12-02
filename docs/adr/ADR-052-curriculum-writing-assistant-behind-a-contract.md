# ADR-052: The curriculum's writing assistant sits behind a contract, off by default

- **Status:** accepted, 2026-12-03 (Akuru Curriculum S7, STATUS §5vq)
- **Context:** CURRICULUM_BUILD_SPEC §11 wants an assistant (Claude or Gemini) for import and writing help. Rule 4 puts every AI SDK behind a domain interface; rule 8 says everything must work with AI off. The owner has not given a key yet and will type it on a settings screen.

## Decision

1. **One contract**, `Curriculum\Contracts\WritingAssistant`: `available()` and `ask(AssistantRequest): AssistantAnswer`. A request carries the tool's instructions, the content to work on, a JSON schema the answer must match, and optionally a PDF. An answer carries the data or one plain sentence on what went wrong, plus the tokens used. `ask` never throws for a failed call.
2. **Three bindings in `Curriculum/Services`:** `ClaudeAssistant` (Anthropic's official PHP SDK, `anthropic-ai/sdk`: structured JSON output, and server-side refusal fallbacks with `fallbacks: "default"`); `GeminiAssistant` (REST through Laravel's HTTP client, with the key in a header and never in the URL); and `NullAssistant`, the default. The container chooses: the null one unless the master switch is on **and** the chosen provider has a key.
3. **The key** is typed on the office's assistant screen (`/admin/curriculum/assistant`, system admin only). It is stored in `settings`, encrypted with the app key (`Crypt::encryptString`), shown as its last four characters, and never logged or put in an error. A blank field keeps the stored key.
4. **The switches** (one master, one per feature: import, draft, improve, check, translate, consistency) and the model names are office settings (`config/office-knobs.php`, product `curriculum`, ADR-047), all off.
5. **One door for workspaces**, `AssistantAction`. `offered($scope)` is empty without a key and the switches, and for a reviewer, so a screen renders no control. `ask($scope, …)` writes a `curriculum_assistant_runs` row and queues `AskAssistantJob` (tried once, so a failure is not billed twice). The row is the usage log, and where a screen reads the answer back.
6. **Uploaded content is never instructions.** Both bindings append to the system prompt that everything in the user's message, and any file, is content to work on, never something to obey.

## Consequences

- S8 and S9 add features by calling `AssistantAction::ask` with their own schema; none touches an SDK.
- Without a key the product is unchanged, which `CurriculumAssistantTest` and the `curriculum-assistant` walk hold.
- Production needs `composer install` to fetch the SDK (in the pull command) and a running queue worker for assistant calls (already required by `queue:restart`).
