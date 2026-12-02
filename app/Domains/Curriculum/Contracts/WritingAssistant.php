<?php

namespace App\Domains\Curriculum\Contracts;

use App\Domains\Curriculum\DTOs\AssistantAnswer;
use App\Domains\Curriculum\DTOs\AssistantRequest;

/**
 * The writing assistant (CURRICULUM_BUILD_SPEC §11, rule 4, ADR-052): one
 * method in the shape Bake & Grill uses — instructions, the thing to work
 * on, a JSON schema the answer must match, optionally a file. Bound to
 * Claude, Gemini, or the default `NullAssistant`; nothing outside
 * `Services/` sees which.
 */
interface WritingAssistant
{
    /** Whether a call can be made at all (a key is set and the binding is not the null one). */
    public function available(): bool;

    /** Never throws for a failed call: the answer says what went wrong in one plain sentence. */
    public function ask(AssistantRequest $request): AssistantAnswer;
}
