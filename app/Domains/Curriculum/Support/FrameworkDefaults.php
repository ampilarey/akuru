<?php

namespace App\Domains\Curriculum\Support;

/**
 * The first version of the reference data the checks read
 * (CURRICULUM_BUILD_SPEC §9): the ten MNQF levels with each one's default
 * entry criteria, every qualification type's level and fewest credits, and
 * the five descriptor domains. The office edits these as rows of
 * `curriculum_frameworks`, each save a new version; this is version 1.
 */
final class FrameworkDefaults
{
    public const DOMAINS = ['knowledge', 'practice', 'cognitive', 'communication', 'autonomy'];

    /**
     * @return array{levels: array<string, array{entry: string}>, qualifications: array<string, array{level: int, min_credits: int}>, domains: list<string>}
     */
    public static function data(): array
    {
        $entry = [
            1 => 'Open entry; basic literacy and numeracy.',
            2 => 'A Level 1 qualification, or completion of Grade 8.',
            3 => 'A Level 2 qualification, or passes in two subjects at O-level.',
            4 => 'A Level 3 qualification, or passes in four subjects at O-level.',
            5 => 'A Level 4 qualification, or passes in five subjects at O-level including English.',
            6 => 'A Level 5 qualification, or one pass at A-level.',
            7 => 'Two passes at A-level, or a Level 5 or 6 qualification in a related field.',
            8 => 'A Level 7 qualification.',
            9 => 'A Level 7 qualification with a second-class standing, or a Level 8 qualification.',
            10 => 'A Level 9 qualification with research.',
        ];
        $levels = [];
        foreach ($entry as $level => $text) {
            $levels[(string) $level] = ['entry' => $text];
        }

        return ['levels' => $levels, 'qualifications' => Qualifications::TYPES, 'domains' => self::DOMAINS];
    }
}
