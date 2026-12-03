<?php

namespace App\Domains\Curriculum\Documents;

/**
 * A document before it is written: what both the Word writer and the HTML
 * writer read, so a Word file and its PDF cannot say different things.
 * Neither writer reads the database (CURRICULUM_BUILD_SPEC §11).
 */
final class Tree
{
    /** @param list<Section> $sections */
    public function __construct(
        public readonly string $title,
        public readonly array $sections,
        public readonly string $lang = 'en',
        public readonly ?string $footer = null,
        /** A preview (S10): the PDF writer marks every page. */
        public readonly bool $preview = false,
    ) {}
}
