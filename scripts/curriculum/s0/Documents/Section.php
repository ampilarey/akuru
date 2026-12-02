<?php

namespace App\Domains\Curriculum\Documents;

/** A run of pages with one orientation. */
final class Section
{
    /** @param list<Heading|Paragraph|ListBlock|Table|PageBreak> $blocks */
    public function __construct(
        public readonly array $blocks,
        public readonly string $orientation = 'portrait',
    ) {}
}
