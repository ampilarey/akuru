<?php

namespace App\Domains\Curriculum\Documents;

/**
 * D5, the English reading copy of a subject's Dhivehi and Arabic sections
 * (CURRICULUM_BUILD_SPEC §4): each section's heading, then the translation
 * a person accepted, marked "Translation". A plain document.
 */
final class ReadingCopy
{
    /**
     * @param  array<string, mixed>  $record  SubjectRecordsAction::present()
     * @param  list<array{heading: string, translation: string}>  $sections
     */
    public static function build(array $record, string $courseTitle, array $sections): Tree
    {
        $s = $record['subject'];
        $blocks = [
            new Heading('English Reading Copy', 0, 'ltr', 'center'),
            new Paragraph([new Run('Course: ', true), new Run($courseTitle)], 'ltr'),
            new Paragraph([new Run('Subject: ', true), new Run(trim(($s['code'] ?? '').' '.$s['name']))], 'ltr'),
            new Paragraph(new Run('Every section below is a translation into English for reading. The outline in its own language is the authoritative text.', false, true), 'ltr'),
        ];
        foreach ($sections as $section) {
            $blocks[] = new Heading((string) $section['heading'], 1, 'ltr');
            $blocks[] = new Paragraph(new Run('Translation', true, true), 'ltr');
            foreach (Blocks::lines((string) $section['translation']) as $line) {
                $blocks[] = new Paragraph($line, 'ltr');
            }
        }

        return new Tree(trim(($s['code'] ?? '').' English Reading Copy'), [new Section($blocks)], 'en', trim(($s['code'] ?? '').' · Translation'));
    }
}
