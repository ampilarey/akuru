<?php

namespace App\Domains\Curriculum\Documents;

/**
 * A paragraph. `dir` is 'ltr', 'rtl' or 'auto' (the first letter decides);
 * `align` is 'start' (the paragraph's own side), 'center' or 'end'.
 */
final class Paragraph
{
    /** @var list<Run> */
    public readonly array $runs;

    /** @param string|Run|list<Run|string> $content */
    public function __construct(
        string|Run|array $content,
        public readonly string $dir = 'auto',
        public readonly string $align = 'start',
        public readonly ?int $size = null,
        public readonly bool $bold = false,
        public readonly string $style = 'body',
    ) {
        $items = is_array($content) ? $content : [$content];
        $this->runs = array_values(array_map(fn ($item) => $item instanceof Run ? $item : new Run((string) $item, $bold), $items));
    }

    public function text(): string
    {
        return implode('', array_map(fn (Run $run) => $run->text, $this->runs));
    }

    /** The direction it is written in: its own, or its first letter's. */
    public function direction(): string
    {
        return $this->dir === 'auto' ? Script::direction($this->text()) : $this->dir;
    }
}
