<?php

namespace App\Domains\Curriculum\Documents;

/** A numbered or bulleted list. Each item takes its own direction unless the list sets one. */
final class ListBlock
{
    /** @param list<string|Paragraph> $items */
    public function __construct(
        public readonly array $items,
        public readonly bool $ordered = true,
        public readonly string $dir = 'auto',
    ) {}

    /** @return list<Paragraph> */
    public function paragraphs(): array
    {
        $out = [];
        foreach (array_values($this->items) as $i => $item) {
            $text = $item instanceof Paragraph ? $item->text() : (string) $item;
            $dir = $this->dir === 'auto' ? Script::direction($text) : $this->dir;
            $marker = $this->ordered ? ($i + 1).'.' : '•';
            // The marker leads in the paragraph's own direction.
            $out[] = new Paragraph($marker.' '.$text, $dir, 'start', null, false, 'list');
        }

        return $out;
    }
}
