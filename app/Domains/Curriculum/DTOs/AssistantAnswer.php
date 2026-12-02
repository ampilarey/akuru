<?php

namespace App\Domains\Curriculum\DTOs;

/** What the assistant said: the data matching the schema, or one plain sentence on what went wrong. */
final readonly class AssistantAnswer
{
    /** @param array<string, mixed>|null $data */
    public function __construct(
        public bool $ok,
        public ?array $data,
        public ?string $error,
        public string $provider,
        public int $inputTokens = 0,
        public int $outputTokens = 0,
    ) {}

    public static function failed(string $provider, string $error, int $in = 0, int $out = 0): self
    {
        return new self(false, null, $error, $provider, $in, $out);
    }
}
