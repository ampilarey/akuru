<?php

namespace App\Domains\Curriculum\Documents;

/**
 * D4, a module outline in MQA's layout: the eleven sections of *Guidelines
 * for Programme Accreditation* (Guideline No. 2022/G-39, chapter 2, 11.1 to
 * 11.11), with the guideline's own headings and its example table for the
 * curricula content. Built from the published guideline at the owner's word
 * (2026-12-03), not from a sample. It says *module* throughout: the
 * guideline's word, where MNU's layout (D1) says *subject*.
 */
final class MqaOutline
{
    public const HEADINGS = [
        '11.1 Module/ unit name',
        '11.2 Module Code Number',
        '11.3 Credits, learning hours and contact hours',
        '11.4 Delivery Modality',
        '11.5 Minimum qualification and experience of instructors/ lecturers',
        '11.6 Pre-requisites',
        '11.7 Co-requisites',
        '11.8 Expected learning outcomes',
        '11.9 Curricula content',
        '11.10 Specific assessment methods and grading criteria',
        '11.11 List of reference materials',
    ];

    /**
     * @param  array<string, mixed>  $record  SubjectRecordsAction::present()
     * @param  array<string, ?string>  $clauses  the course's standard text (the pass rule is the grading criteria)
     */
    public static function build(array $record, string $programme, array $clauses, ?int $level): Tree
    {
        $s = $record['subject'];

        return new Tree(trim(($s['code'] ?? '').' Module Outline'), [new Section([
            new Heading('Module Outline', 0, 'ltr', 'center'),
            new Paragraph(new Run($programme, true), 'auto', 'center'),
            ...self::blocks($record, $clauses, $level),
        ])], 'en', trim(($s['code'] ?? '').' · Module Outline'));
    }

    /**
     * The eleven sections, for the outline on its own or inside the programme document.
     *
     * @return list<Heading|Paragraph|ListBlock|Table>
     */
    public static function blocks(array $record, array $clauses, ?int $level): array
    {
        $s = $record['subject'];
        $mqa = (array) ($s['mqa'] ?? []);
        $h = self::HEADINGS;
        [$pre, $co] = self::requisites($record);
        $modes = implode(', ', array_map(fn ($m) => CourseDocument::DELIVERY[$m] ?? $m, (array) ($s['delivery_modes'] ?? [])));
        $learning = (float) $s['learning_hours'];
        $contact = (float) ($s['contact_hours'] ?? $record['totals']['contact_hours']);
        $share = $learning > 0 ? round($contact / $learning * 100) : 0;
        $expected = $level === null ? '' : ($level <= 3 ? ' The guideline expects one half (50%) at this level.' : ' The guideline expects one third (33%) at this level.');

        $numbers = [];
        foreach ($record['outcomes'] as $o) {
            $numbers[$o['id']] = $o['number'];
        }

        return [
            Blocks::labelled($h[0], [
                ['Name', array_values(array_filter([(string) $s['name'], (string) ($s['name_alt'] ?? '')], fn ($v) => $v !== ''))],
                ['Short description', Blocks::lines($s['synopsis'] ?? null)],
            ]),
            Blocks::boxed($h[1], [(string) ($s['code'] ?? '') !== '' ? (string) $s['code'] : 'Not applicable']),
            Blocks::labelled($h[2], [
                ['Credits', Blocks::hours($s['credits'])],
                ['Learning hours', Blocks::hours($learning).' (one credit equals 10 learning hours)'],
                ['Contact hours', Blocks::hours($contact)],
                ['Contact hours in relation to learning hours', "{$share}% of learning hours are contact hours; the rest is individual learning.{$expected}"],
            ]),
            Blocks::labelled($h[3], [
                ['Delivery modality', $modes],
                ['Why and how it contributes to the learning outcomes', Blocks::lines($mqa['delivery_rationale'] ?? '')],
                ['Delivery sites', Blocks::lines($mqa['delivery_sites'] ?? '')],
            ]),
            Blocks::boxed($h[4], Blocks::lines($s['lecturer_requirement'] ?? null)),
            Blocks::boxed($h[5], [$pre]),
            Blocks::boxed($h[6], [$co]),
            Blocks::boxed($h[7], [
                'On completing this module, the student will be able to:',
                new ListBlock(array_map(fn ($o) => (string) $o['text'], $record['outcomes']), true),
                new Paragraph(new Run('How the teaching and learning methodology suits these outcomes', true), 'ltr'),
                ...Blocks::lines($mqa['teaching_rationale'] ?? ''),
            ]),
            self::content($record, $h[8]),
            Blocks::boxed('Practical or work-based involvement', Blocks::lines($mqa['practical_component'] ?? '') ?: ['None.']),
            self::assessment($record, $numbers, $h[9]),
            Blocks::labelled(null, [
                ['Grading criteria', Blocks::lines($clauses['pass_rule'] ?? null)],
                ['How the assessment relates to the learning outcomes', Blocks::lines($mqa['assessment_rationale'] ?? '')],
            ]),
            Blocks::labelled($h[10], [
                ['Core', self::texts($record['texts'], 'core')],
                ['Supplementary', self::texts($record['texts'], 'supplementary')],
            ]),
        ];
    }

    /** 11.9: the guideline's example table — #, Week, Topics, Pedagogy, Credits, Learning Hours, Contact Hours, and a Total row. */
    private static function content(array $record, string $title): Table
    {
        $rows = [
            [new Cell($title, 7, 1, Blocks::SHADE, true)],
            [Blocks::heading('#'), Blocks::heading('Week'), Blocks::heading('Topics'), Blocks::heading('Pedagogy'), Blocks::heading('Credits'), Blocks::heading('Learning Hours'), Blocks::heading('Contact Hours')],
        ];
        $totals = [0.0, 0.0, 0.0];
        foreach ($record['weeks'] as $i => $w) {
            $topics = array_values(array_filter([(string) ($w['topic'] ?? '')], fn ($v) => $v !== ''));
            if ($w['subtopics'] !== []) {
                $topics[] = new ListBlock(array_map('strval', $w['subtopics']), false);
            }
            $rows[] = [
                Blocks::centre(($i + 1).'.'), Blocks::centre((string) $w['number']), new Cell($topics === [] ? '' : $topics), new Cell((string) ($w['pedagogy'] ?? '')),
                Blocks::centre(Blocks::hours($w['credits'])), Blocks::centre(Blocks::hours($w['learning_hours'])), Blocks::centre(Blocks::hours($w['contact_hours'])),
            ];
            $totals = [$totals[0] + (float) $w['credits'], $totals[1] + (float) $w['learning_hours'], $totals[2] + (float) $w['contact_hours']];
        }
        $rows[] = [new Cell('Total', 4, 1, Blocks::SHADE_GROUP, true, 'end', 'ltr'), Blocks::centre(Blocks::hours($totals[0]), true), Blocks::centre(Blocks::hours($totals[1]), true), Blocks::centre(Blocks::hours($totals[2]), true)];

        return new Table([5, 8, 39, 18, 10, 10, 10], $rows, 'ltr', 2, 1);
    }

    /** 11.10: each form of assessment, its weight, and the outcomes it assesses. */
    private static function assessment(array $record, array $numbers, string $title): Table
    {
        $rows = [
            [new Cell($title, 6, 1, Blocks::SHADE, true)],
            [Blocks::heading('#'), Blocks::heading('Assessment'), Blocks::heading('Type'), Blocks::heading('Length'), Blocks::heading('Weight'), Blocks::heading('Learning outcomes assessed')],
        ];
        $total = 0.0;
        foreach ($record['assessments'] as $i => $a) {
            $covered = array_values(array_filter(array_map(fn ($id) => $numbers[$id] ?? null, $a['outcome_ids'])));
            sort($covered);
            $task = array_values(array_filter([(string) $a['task'], ...Blocks::lines($a['details'] ?? null)], fn ($v) => $v !== ''));
            $rows[] = [Blocks::centre(($i + 1).'.'), new Cell($task === [] ? '' : $task), new Cell((string) ($a['type'] ?? '')), new Cell((string) ($a['length'] ?? '')), Blocks::centre(Blocks::hours($a['weight']).'%'), Blocks::centre(implode(', ', $covered))];
            $total += (float) $a['weight'];
        }
        $rows[] = [new Cell('Total', 4, 1, Blocks::SHADE_GROUP, true, 'end', 'ltr'), Blocks::centre(Blocks::hours($total).'%', true), new Cell('')];

        return new Table([5, 37, 14, 14, 10, 20], $rows, 'ltr', 2, 1);
    }

    /** @return array{0: string, 1: string} pre-requisites and co-requisites, each "None" when there are none */
    private static function requisites(array $record): array
    {
        $s = $record['subject'];
        $names = [];
        foreach ($record['siblings'] as $sibling) {
            $names[$sibling['id']] = trim(($sibling['code'] ? $sibling['code'].' ' : '').$sibling['name']);
        }
        $list = fn (array $ids) => implode(', ', array_values(array_filter(array_map(fn ($id) => $names[$id] ?? null, $ids))));
        $pre = implode('; ', array_filter([$list($s['prerequisites']), (string) ($s['requisites_note'] ?? '')], fn ($v) => $v !== ''));

        return [$pre !== '' ? $pre : 'None', $list($s['corequisites']) ?: 'None'];
    }

    /** @return list<string> */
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
}
