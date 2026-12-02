<?php

namespace App\Domains\Curriculum\DTOs;

/**
 * One question to the writing assistant. `instructions` are the tool's own;
 * `input` and the file are the person's content — read, never obeyed.
 */
final readonly class AssistantRequest
{
    /**
     * @param  array<string, mixed>  $schema  a JSON schema the answer must match
     */
    public function __construct(
        public string $feature,
        public string $instructions,
        public string $input,
        public array $schema,
        public ?string $filePath = null,
        public ?string $fileMime = null,
    ) {}
}
