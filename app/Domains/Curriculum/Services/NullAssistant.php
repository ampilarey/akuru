<?php

namespace App\Domains\Curriculum\Services;

use App\Domains\Curriculum\Contracts\WritingAssistant;
use App\Domains\Curriculum\DTOs\AssistantAnswer;
use App\Domains\Curriculum\DTOs\AssistantRequest;

/** The default: no key, or the assistant switched off. Every screen works without it (rule 8). */
final class NullAssistant implements WritingAssistant
{
    public function available(): bool
    {
        return false;
    }

    public function ask(AssistantRequest $request): AssistantAnswer
    {
        return AssistantAnswer::failed('none', __('curriculum.assistant_off'));
    }
}
