<?php

namespace App\Domains\Curriculum\Documents;

/** Small pieces the curriculum documents share (S5): shaded titles, label rows, yes/no, numbers. */
final class Blocks
{
    public const SHADE = 'CCC1D9';

    public const SHADE_GROUP = 'D9D9D9';

    public const HEADING_SIZE = 9;

    /** A one-column table: a shaded title row, then the content. */
    public static function boxed(string $title, array $content): Table
    {
        return new Table([1], [[new Cell($title, 1, 1, self::SHADE, true)], [new Cell($content === [] ? '' : $content)]], 'ltr', 0, 2);
    }

    /** A two-column table of label and value, with a shaded title row when given. */
    public static function labelled(?string $title, array $pairs, array $widths = [35, 65]): Table
    {
        $rows = $title === null ? [] : [[new Cell($title, 2, 1, self::SHADE, true)]];
        foreach ($pairs as [$label, $value]) {
            $rows[] = [new Cell($label, 1, 1, null, true, 'start', 'ltr'), new Cell(is_array($value) ? ($value === [] ? '' : $value) : (string) $value)];
        }

        return new Table($widths, $rows, 'ltr', 0, $title === null ? 1 : 2);
    }

    public static function heading(string $text, int $colspan = 1, ?string $shade = self::SHADE): Cell
    {
        return new Cell($text, $colspan, 1, $shade, true, 'center', 'ltr', self::HEADING_SIZE);
    }

    /** Yes, No, or blank for a person to answer. */
    public static function yesNo(?bool $answer): string
    {
        return $answer === null ? '' : ($answer ? 'Yes' : 'No');
    }

    /** @return list<string> a text's non-empty lines */
    public static function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $text) ?: []), fn ($l) => $l !== ''));
    }

    /** A number of hours or credits: one decimal at most, none when whole. */
    public static function hours(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '0';
        }

        return rtrim(rtrim(number_format((float) $value, 1, '.', ''), '0'), '.');
    }

    public static function centre(string $text, bool $bold = false, int $colspan = 1, int $rowspan = 1): Cell
    {
        return new Cell($text, $colspan, $rowspan, null, $bold, 'center', 'ltr');
    }
}
