<?php

namespace App\Domains\Curriculum\Documents;

/**
 * D1, the subject outline in the CoC layout (CURRICULUM_BUILD_SPEC §5), as
 * a document tree. It takes the record as the subject screen presents it
 * and reads nothing else, so the Word file and the PDF — both written from
 * this tree — say exactly what the screens say.
 *
 * The labels are English and printed exactly as the spec writes them; the
 * content is whatever was typed, in Thaana, Arabic or English, each
 * paragraph taking its own direction.
 */
final class SubjectOutline
{
    /** Section title rows, light purple as in the samples. */
    public const SHADE = 'CCC1D9';

    /** The contact-hour summary's heading rows, orange. */
    public const SHADE_SUMMARY = 'FAC090';

    /** The weekly table's heading rows, light blue. */
    public const SHADE_WEEKLY = 'B8CCE4';

    /** Column headings in the wide tables, in points: small enough that no heading word breaks. */
    private const HEADING_SIZE = 9;

    private const DELIVERY = ['face_to_face' => 'Face-to-Face', 'blended' => 'Blended', 'distance' => 'Distance', 'online' => 'Online'];

    /**
     * @param  array<string, mixed>  $record  SubjectRecordsAction::present()
     * @param  array{title: string, short_name: ?string, faculty: ?string}  $course
     * @param  array<string, ?string>  $clauses  late, honesty, pass_rule
     */
    public static function build(array $record, array $course, array $clauses, string $updated): Tree
    {
        $s = $record['subject'];
        $code = (string) ($s['code'] ?? '');
        $name = (string) $s['name'].(filled($s['name_alt'] ?? null) ? ' — '.$s['name_alt'] : '');
        $courseLine = (string) $course['title'].(filled($course['short_name'] ?? null) ? ' ('.$course['short_name'].')' : '');

        $blocks = [
            new Heading('Subject Outline', 0, 'ltr', 'center'),
            new Paragraph([new Run('Course: ', true), new Run($courseLine)], 'ltr'),
            new Paragraph([new Run('Subject: ', true), new Run($name)], 'ltr'),
            self::details($record, $course),
            self::boxed('2. Synopsis', self::lines((string) ($s['synopsis'] ?? ''))),
            self::boxed('3. Expected Learning Outcomes', [
                new Paragraph('At the end of this subject, students will be able to:', 'ltr'),
                new ListBlock(array_map(fn ($o) => (string) $o['text'], $record['outcomes'])),
            ]),
            new Heading('4. Curricular Content', 1, 'ltr'),
            new Heading('Contact Hour Summary', 2, 'ltr'),
            self::summary($record['weeks']),
            self::weekly($record['weeks']),
            new Heading('Lesson objectives, concepts and readings', 2, 'ltr'),
            ...self::weekDetails($record),
            self::assessment($record),
            new Paragraph('To obtain a pass in this subject, students must:', 'ltr'),
            new ListBlock(self::lines((string) ($clauses['pass_rule'] ?? '')), false),
            new Heading('Assessment Details', 2, 'ltr'),
            ...self::assessmentDetails($record),
            self::boxed('6. Late Application of Assignment', ['As per Assessment Policy', ...self::lines((string) ($clauses['late'] ?? ''))]),
            self::boxed('7. Academic Honesty and Plagiarism', ['As per Plagiarism Policy', ...self::lines((string) ($clauses['honesty'] ?? ''))]),
            new Heading('8. Core and Supplementary Texts', 1, 'ltr'),
            new Heading('8.1 Core Texts', 2, 'ltr'),
            new ListBlock(self::texts($record['texts'], 'core'), false),
            new Heading('8.2 Supplementary Texts', 2, 'ltr'),
            new ListBlock(self::texts($record['texts'], 'supplementary'), false),
            new Paragraph('Updated: '.$updated, 'ltr'),
        ];

        return new Tree(trim($code.' Subject Outline'), [new Section($blocks)], 'en', trim($code.' · '.$s['name']));
    }

    /** @param array<string, mixed> $record */
    private static function details(array $record, array $course): Table
    {
        $s = $record['subject'];
        $label = fn (string $text, int $span = 2, int $rows = 1) => new Cell($text, $span, $rows, null, true);
        $contact = $s['contact_hours'] ?? $record['totals']['contact_hours'];

        return new Table([16, 16, 24, 20, 24], [
            [new Cell('1.   Subject Details', 5, 1, self::SHADE, true)],
            [$label('FACULTY'), new Cell((string) ($course['faculty'] ?? ''), 3)],
            [$label('SUBJECT CODE'), new Cell((string) ($s['code'] ?? ''), 3)],
            [$label('SUBJECT NAME'), new Cell((string) $s['name'], 3)],
            [$label('CREDIT AND LEARNING HOURS', 2, 2), $label('CREDITS', 1), new Cell((string) $s['credits'], 2)],
            [$label('TOTAL LEARNING HOURS', 1), new Cell((string) $s['learning_hours'], 2)],
            [$label('MODE(S) OF DELIVERY'), new Cell(implode('/', array_map(fn ($m) => self::DELIVERY[$m] ?? $m, (array) $s['delivery_modes'])), 3)],
            [$label('MINIMUM QUALIFICATION AND EXPERIENCE REQUIRED BY INSTRUCTORS/LECTURERS'), new Cell(self::lines((string) ($s['lecturer_requirement'] ?? '')) ?: '', 3)],
            [$label('PRE-REQUISITES & CO-REQUISITES'), new Cell(self::requisites($record), 3)],
            [$label('Time Commitment'), new Cell(self::hours($contact).' Hours', 3)],
            [$label('YEAR', 1), new Cell((string) ($s['year'] ?? '')), $label('SEMESTER', 1), new Cell((string) ($s['semester'] ?? ''), 2)],
        ], 'ltr', 0, 2);
    }

    /** @param array<string, mixed> $record */
    private static function requisites(array $record): string
    {
        $s = $record['subject'];
        $names = [];
        foreach ($record['siblings'] as $sibling) {
            $names[$sibling['id']] = trim(($sibling['code'] ? $sibling['code'].' ' : '').$sibling['name']);
        }
        $parts = [];
        $pre = array_values(array_filter(array_map(fn ($id) => $names[$id] ?? null, $s['prerequisites'])));
        $co = array_values(array_filter(array_map(fn ($id) => $names[$id] ?? null, $s['corequisites'])));
        if ($pre !== []) {
            $parts[] = implode(', ', $pre);
        }
        if ($co !== []) {
            $parts[] = 'Co-requisite: '.implode(', ', $co);
        }
        if (filled($s['requisites_note'] ?? null)) {
            $parts[] = (string) $s['requisites_note'];
        }

        return $parts === [] ? 'Nil' : implode('; ', $parts);
    }

    /** @param list<array<string, mixed>> $weeks */
    private static function summary(array $weeks): Table
    {
        $h = fn (string $t, int $c = 1, int $r = 1) => new Cell($t, $c, $r, self::SHADE_SUMMARY, true, 'center', 'ltr', self::HEADING_SIZE);
        $rows = [
            [$h('Contact Hour Summary', 6)],
            [$h('Weeks', 2, 3), $h('Contact Hours', 4)],
            [$h('Face-to-Face [Regular]', 1, 2), $h('Blended', 3)],
            [$h('Face-to-Face [Sessions]'), $h('Synchronous'), $h('Asynchronous')],
        ];
        // A block of face-to-face sessions runs from the week that names it to the week before the next.
        $spans = [];
        $open = null;
        foreach ($weeks as $i => $w) {
            if (filled($w['block_label'] ?? null)) {
                $open = $i;
                $spans[$i] = 1;
            } elseif ($open !== null) {
                $spans[$open]++;
            }
        }
        $firstBlock = $spans === [] ? null : min(array_keys($spans));
        foreach ($weeks as $i => $w) {
            $row = [new Cell('Week'), self::num($w['number']), self::num($w['f2f_hours'])];
            if (isset($spans[$i])) {
                $row[] = new Cell((string) $w['block_label'], 1, $spans[$i], null, false, 'center');
            } elseif ($firstBlock === null || $i < $firstBlock) {
                $row[] = new Cell('');
            }
            $row[] = self::num($w['sync_hours']);
            $row[] = self::num($w['async_hours']);
            $rows[] = $row;
        }
        $sum = fn (string $k) => array_sum(array_map(fn ($w) => (float) $w[$k], $weeks));
        $rows[] = [new Cell('Total', 2, 2, null, true), self::num($sum('f2f_hours'), true, 2), self::num($sum('block_hours'), true), self::num($sum('sync_hours'), true), self::num($sum('async_hours'), true)];
        $rows[] = [self::num($sum('block_hours') + $sum('sync_hours') + $sum('async_hours'), true, 1, 3)];

        return new Table([11, 7, 18, 30, 16, 18], $rows, 'ltr', 4, 1);
    }

    /** @param list<array<string, mixed>> $weeks */
    private static function weekly(array $weeks): Table
    {
        $h = fn (string $t, int $c = 1, int $r = 1) => new Cell($t, $c, $r, self::SHADE_WEEKLY, true, 'center', 'ltr', self::HEADING_SIZE);
        $rows = [
            [$h('Week', 1, 2), $h('Topics', 1, 2), $h('Pedagogy', 1, 2), $h('Credits', 1, 2), $h('Total Learning Hours', 1, 2), $h('Total Contact Hours', 1, 2), $h('Contact Hours (Blended)', 3)],
            [$h('F2F'), $h('Synchronous'), $h('Asynchronous')],
        ];
        foreach ($weeks as $w) {
            $rows[] = [new Cell('Week '.$w['number'], 1, 1, null, false, 'start', 'ltr', 10), new Cell((string) ($w['topic'] ?? '')), new Cell((string) ($w['pedagogy'] ?? '')),
                self::num($w['credits']), self::num($w['learning_hours']), self::num($w['contact_hours']),
                self::num($w['f2f_hours']), self::num($w['sync_hours']), self::num($w['async_hours'])];
        }
        $sum = fn (string $k) => array_sum(array_map(fn ($w) => (float) $w[$k], $weeks));
        $rows[] = [new Cell('Total', 3, 1, null, true), self::num($sum('credits'), true), self::num($sum('learning_hours'), true), self::num($sum('contact_hours'), true),
            self::num($sum('f2f_hours'), true), self::num($sum('sync_hours'), true), self::num($sum('async_hours'), true)];

        // Narrow number columns are wide enough for a heading word not to break.
        return new Table([9, 16, 12, 8, 10, 10, 7, 14, 14], $rows, 'ltr', 2, 1);
    }

    /**
     * @param  array<string, mixed>  $record
     * @return list<object>
     */
    private static function weekDetails(array $record): array
    {
        $numbers = [];
        foreach ($record['outcomes'] as $o) {
            $numbers[$o['id']] = $o['number'];
        }
        $out = [];
        foreach ($record['weeks'] as $w) {
            $covered = array_values(array_filter(array_map(fn ($id) => $numbers[$id] ?? null, $w['outcome_ids'])));
            sort($covered);
            $out[] = new Heading('Week '.$w['number'], 3, 'ltr');
            $out[] = new Paragraph([new Run('Topic: ', true), new Run((string) ($w['topic'] ?? ''))]);
            $out[] = new Paragraph(new Run('Subtopics:', true), 'ltr');
            $out[] = new ListBlock(array_values(array_filter($w['subtopics'], 'filled')), false);
            $out[] = new Paragraph(new Run('Lesson Objectives:', true), 'ltr');
            $out[] = new Paragraph('By the end of this topic students will be able to:', 'ltr');
            $out[] = new ListBlock(array_values(array_filter($w['objectives'], 'filled')));
            $out[] = new Paragraph([new Run('Learning Outcomes Covered: ', true), new Run(implode(', ', $covered))], 'ltr');
            $out[] = new Paragraph(new Run('Readings:', true), 'ltr');
            $out[] = new ListBlock(array_values(array_map(
                fn ($r) => trim((string) $r['text']).(filled($r['pages'] ?? null) ? ' ('.$r['pages'].')' : ''),
                array_filter($w['readings'], fn ($r) => filled($r['text'] ?? null)),
            )), false);
        }

        return $out;
    }

    /** @param array<string, mixed> $record */
    private static function assessment(array $record): Table
    {
        $numbers = [];
        foreach ($record['outcomes'] as $o) {
            $numbers[$o['id']] = $o['number'];
        }
        $h = fn (string $t) => new Cell($t, 1, 1, self::SHADE, true, 'center', 'ltr', self::HEADING_SIZE);
        $rows = [
            [new Cell('5. Assessment of Learning', 7, 1, self::SHADE, true)],
            [$h('#'), $h('Assessment Task'), $h('Learning Outcomes'), $h('Length'), $h('Weight'), $h('Due Date'), $h('Aided/ Unaided')],
        ];
        foreach ($record['assessments'] as $i => $a) {
            $covered = array_values(array_filter(array_map(fn ($id) => $numbers[$id] ?? null, $a['outcome_ids'])));
            sort($covered);
            $rows[] = [new Cell((string) ($i + 1), 1, 1, null, false, 'center'), new Cell((string) $a['task']), new Cell(implode(', ', $covered), 1, 1, null, false, 'center'),
                new Cell((string) ($a['length'] ?? '')), new Cell(self::hours($a['weight']).'%', 1, 1, null, false, 'center'), new Cell((string) ($a['due'] ?? '')),
                new Cell(ucfirst((string) ($a['aided'] ?? '')))];
        }

        return new Table([5, 27, 13, 16, 10, 15, 14], $rows, 'ltr', 2, 1);
    }

    /**
     * @param  array<string, mixed>  $record
     * @return list<object>
     */
    private static function assessmentDetails(array $record): array
    {
        $out = [];
        foreach ($record['assessments'] as $i => $a) {
            $out[] = new Heading('Assessment '.($i + 1).': '.$a['task'], 3);
            $out[] = new Paragraph([
                new Run('Due Date: ', true), new Run((string) ($a['due'] ?? '').' · '),
                new Run('Weighting: ', true), new Run(self::hours($a['weight']).'% · '),
                new Run('Type: ', true), new Run((string) ($a['type'] ?? '')),
            ], 'ltr');
            foreach (self::lines((string) ($a['details'] ?? '')) as $line) {
                $out[] = new Paragraph($line);
            }
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $texts
     * @return list<string>
     */
    private static function texts(array $texts, string $kind): array
    {
        $out = [];
        foreach ($texts as $t) {
            if ($t['kind'] !== $kind) {
                continue;
            }
            $line = trim((string) ($t['author'] ?? ''));
            $line .= filled($t['year'] ?? null) ? ' ('.$t['year'].')' : '';
            $line = trim($line.($line !== '' ? '. ' : '').$t['title']);
            $line .= filled($t['publisher'] ?? null) ? '. '.$t['publisher'] : '';
            $line .= filled($t['edition_note'] ?? null) ? ' ('.$t['edition_note'].')' : '';
            $out[] = $line;
        }

        return $out;
    }

    /** @param list<string|Paragraph|ListBlock> $content */
    private static function boxed(string $title, array $content): Table
    {
        return new Table([1], [[new Cell($title, 1, 1, self::SHADE, true)], [new Cell($content === [] ? '' : $content)]], 'ltr', 0, 2);
    }

    /** @return list<string> a text's non-empty lines */
    private static function lines(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', $text) ?: []), fn ($l) => $l !== ''));
    }

    private static function num(mixed $value, bool $bold = false, int $rowspan = 1, int $colspan = 1): Cell
    {
        return new Cell(self::hours($value), $colspan, $rowspan, null, $bold, 'center', 'ltr');
    }

    /** A number of hours or credits: one decimal at most, none when whole. */
    private static function hours(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '0';
        }

        return rtrim(rtrim(number_format((float) $value, 1, '.', ''), '0'), '.');
    }
}
