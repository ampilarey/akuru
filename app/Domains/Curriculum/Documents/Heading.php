<?php

namespace App\Domains\Curriculum\Documents;

/** A heading: level 0 is the document's title, 1 a numbered section, 2 a part of one. */
final class Heading
{
    public function __construct(
        public readonly string $text,
        public readonly int $level = 1,
        public readonly string $dir = 'auto',
        public readonly string $align = 'start',
    ) {}

    public function direction(): string
    {
        return $this->dir === 'auto' ? Script::direction($this->text) : $this->dir;
    }
}
