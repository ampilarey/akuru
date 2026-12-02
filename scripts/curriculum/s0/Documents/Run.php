<?php

namespace App\Domains\Curriculum\Documents;

/** A stretch of text with one style. Its script runs are found when it is written. */
final class Run
{
    public function __construct(
        public readonly string $text,
        public readonly bool $bold = false,
        public readonly bool $italic = false,
    ) {}
}
