<?php

namespace App\Domains\Curriculum\Documents;

/**
 * Which writing system a piece of text is in, and which way it reads.
 *
 * Subject outlines mix Thaana, Arabic and Latin in one line: a Dhivehi
 * sentence holding an Arabic term and a subject code. Each writer splits
 * text into runs of one script, so each run gets its own font and
 * direction, and gives each paragraph the direction of its first strong
 * letter unless told otherwise.
 */
final class Script
{
    public const THAANA = 'dv';

    public const ARABIC = 'ar';

    public const LATIN = 'en';

    /** The script of one character, or null for digits, spaces and punctuation. */
    public static function of(string $char): ?string
    {
        $code = mb_ord($char, 'UTF-8');
        if ($code === false) {
            return null;
        }
        if ($code >= 0x0780 && $code <= 0x07BF) {
            return self::THAANA;
        }
        if (($code >= 0x0600 && $code <= 0x06FF && ! ($code >= 0x0660 && $code <= 0x0669)) || ($code >= 0x0750 && $code <= 0x077F)
            || ($code >= 0x08A0 && $code <= 0x08FF) || ($code >= 0xFB50 && $code <= 0xFDFF) || ($code >= 0xFE70 && $code <= 0xFEFF)) {
            return self::ARABIC;
        }
        if (\IntlChar::isalpha($code)) {
            return self::LATIN;
        }

        return null;
    }

    public static function isRtl(?string $script): bool
    {
        return $script === self::THAANA || $script === self::ARABIC;
    }

    /** The direction of a text: that of its first letter; left to right when it has none. */
    public static function direction(string $text): string
    {
        foreach (mb_str_split($text) as $char) {
            $script = self::of($char);
            if ($script !== null) {
                return self::isRtl($script) ? 'rtl' : 'ltr';
            }
        }

        return 'ltr';
    }

    /**
     * The text cut into runs of one script. Digits, spaces and punctuation
     * join the run before them (or the first run, at the start).
     *
     * @return list<array{text: string, script: string}>
     */
    public static function runs(string $text, string $fallback = self::LATIN): array
    {
        $runs = [];
        $current = null;
        $buffer = '';
        foreach (mb_str_split($text) as $char) {
            $script = self::of($char);
            if ($script === null || $script === $current) {
                $buffer .= $char;

                continue;
            }
            if ($current === null) {
                $current = $script;
                $buffer .= $char;

                continue;
            }
            $runs[] = ['text' => $buffer, 'script' => $current];
            $current = $script;
            $buffer = $char;
        }
        if ($buffer !== '') {
            $runs[] = ['text' => $buffer, 'script' => $current ?? $fallback];
        }

        return $runs;
    }
}
