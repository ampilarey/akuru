<?php

namespace App\Domains\Curriculum\Documents;

/** A table cell. Spans are counted in grid columns and rows; `shade` is a hex colour without '#'. */
final class Cell
{
    /** @var list<Paragraph|ListBlock> */
    public readonly array $blocks;

    /** @param string|Paragraph|ListBlock|list<Paragraph|ListBlock|string> $content */
    public function __construct(
        string|Paragraph|ListBlock|array $content = '',
        public readonly int $colspan = 1,
        public readonly int $rowspan = 1,
        public readonly ?string $shade = null,
        public readonly bool $bold = false,
        public readonly string $align = 'start',
        public readonly string $dir = 'auto',
        public readonly ?int $size = null,
    ) {
        $items = is_array($content) ? $content : [$content];
        $this->blocks = array_values(array_map(
            fn ($item) => is_string($item) ? new Paragraph($item, $dir, $align, $size, $bold) : $item,
            $items,
        ));
    }
}
