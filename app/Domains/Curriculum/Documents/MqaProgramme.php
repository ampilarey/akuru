<?php

namespace App\Domains\Curriculum\Documents;

use App\Domains\Curriculum\Support\MqaFields;
use App\Domains\Curriculum\Support\SubjectDomains;

/**
 * D6, MQA's Programme Accreditation document for an institution outside
 * MNU, with the numbers and titles of *Guidelines for Programme
 * Accreditation* (Guideline No. 2022/G-39, chapter 2), whose sequence
 * applicants are asked to follow: Part A, the institution (1 to 4), from
 * the sections typed once per workspace; Part B, the programme (5 to 11) —
 * admission, advanced standing, description, e-learning readiness, the grid
 * mapping every module's outcomes to the five level-descriptor domains, the
 * programme summary in the guideline's table, and each module's outline in
 * the eleven sections of 11 (D4).
 */
final class MqaProgramme
{
    private const DOMAIN_HEADINGS = [
        'knowledge' => 'Knowledge and understanding',
        'practice' => 'Practice',
        'cognitive' => 'Generic cognitive skills',
        'communication' => 'Communication, ICT and numeracy',
        'autonomy' => 'Autonomy, accountability and working with others',
    ];

    /**
     * @param  array<string, string>  $institution  Part A, every key present
     * @param  array<string, mixed>  $course  the course's columns
     * @param  array<string, string>  $programme  Part B's own fields
     * @param  list<array{text: string}>  $objectives
     * @param  list<array{record: array<string, mixed>, semester: ?int, kind: string}>  $subjects
     * @param  array<string, ?string>  $clauses  the course's standard text (the module outlines' grading criteria)
     */
    public static function build(string $institutionName, array $institution, array $course, string $qualification, array $programme, array $objectives, array $subjects, array $clauses = [], ?int $level = null): Tree
    {
        $title = (string) $course['title'];
        $label = fn (string $key) => MqaFields::programmeLabel($key);
        $cover = [
            new Heading('Programme Accreditation Document', 0, 'ltr', 'center'),
            new Paragraph(new Run($title, true), 'auto', 'center'),
            Blocks::labelled(null, [
                ['Institution', $institutionName],
                ['Programme', $title],
                ['MNQF Level', trim(($course['mnqf_level'] ? 'Level '.$course['mnqf_level'] : '').($qualification !== '' ? ' — '.$qualification : ''))],
            ]),
        ];

        // Part A — the institution (1 to 4).
        $partA = [new Heading('PART A', 1, 'ltr')];
        foreach (MqaFields::INSTITUTION as $group => $items) {
            $partA[] = new Heading($group, 2, 'ltr');
            $partA[] = Blocks::labelled(null, array_map(fn ($key, $item) => [$item[0].' '.$item[1], Blocks::lines($institution[$key] ?? '')], array_keys($items), $items));
        }

        // Part B — the programme (5 to 8).
        $standing = (array) ($course['advanced_standing'] ?? []);
        $policy = trim(Blocks::yesNo(isset($standing['allowed']) ? (bool) $standing['allowed'] : null).'. '.(string) ($standing['details'] ?? ''), '. ');
        $elearning = array_filter([$programme['elearning'] ?? '', $programme['elearning_quality'] ?? '', $programme['elearning_proof'] ?? ''], fn ($v) => $v !== '');
        $partB = [
            new Heading('PART B', 1, 'ltr'),
            new Heading('5. Admission Requirements', 2, 'ltr'),
            Blocks::labelled(null, [
                ['5.1 General Entry Criteria', Blocks::lines($course['entry_general'] ?? null)],
                ['5.2 Alternative Entry Criteria', Blocks::lines($course['entry_alternative'] ?? null)],
                [$label('entry_language'), Blocks::lines($programme['entry_language'] ?? '')],
            ]),
            new Heading('6. Advanced Standing', 2, 'ltr'),
            Blocks::labelled(null, [
                ['6.1 Policy on providing advanced standing', Blocks::lines($policy)],
                [$label('standing_verification'), Blocks::lines($programme['standing_verification'] ?? '')],
                [$label('standing_max_credits'), Blocks::lines($programme['standing_max_credits'] ?? '')],
            ]),
            new Heading('7. Programme Description', 2, 'ltr'),
            Blocks::labelled(null, [
                ['7.1 Goals of the Programme', array_map(fn ($o) => (string) $o['text'], $objectives)],
                [$label('outcomes'), Blocks::lines($programme['outcomes'] ?? '')],
                [$label('development'), Blocks::lines($programme['development'] ?? '')],
                ['7.4 Mode of Study', implode(', ', array_map(fn ($m) => CourseDocument::STUDY[$m] ?? $m, (array) ($course['study_modes'] ?? [])))],
                ['7.5 Delivery modality', implode(', ', array_map(fn ($m) => CourseDocument::DELIVERY[$m] ?? $m, (array) ($course['delivery_modes'] ?? [])))],
                [$label('medium'), (string) ($programme['medium'] ?? '')],
            ]),
            new Heading('8. E-learning readiness', 2, 'ltr'),
            $elearning === []
                ? new Paragraph('Not applicable: the programme is not delivered through e-learning or blended learning.', 'ltr')
                : Blocks::labelled(null, array_map(fn ($key) => [$label($key), Blocks::lines($programme[$key] ?? '')], ['elearning', 'elearning_quality', 'elearning_proof'])),
        ];

        // 9, the mapping grid, and 10, the summary table, are wide: a landscape section.
        $grid = [[Blocks::heading('Module'), Blocks::heading('Learning outcome'), ...array_map(fn ($h) => Blocks::heading($h), array_values(self::DOMAIN_HEADINGS))]];
        $summary = [[Blocks::heading('#'), Blocks::heading('Module Code (if applicable)'), Blocks::heading('Module Title'), Blocks::heading('Delivery modality'), Blocks::heading('Credits'), Blocks::heading('Total Learning Hours'), Blocks::heading('Contact Hours')]];
        $totals = [0.0, 0.0, 0.0];
        $semester = false;
        $weeks = 0;
        $n = 0;
        foreach ($subjects as $s) {
            $subject = $s['record']['subject'];
            $name = trim(($subject['code'] ?? '').' '.$subject['name']);
            $outcomes = $s['record']['outcomes'];
            foreach ($outcomes as $i => $o) {
                $row = $i === 0 ? [new Cell($name, 1, max(1, count($outcomes)), null, true, 'start', 'auto')] : [];
                $row[] = new Cell($o['number'].'. '.$o['text'], 1, 1, null, false, 'start', 'auto');
                foreach (SubjectDomains::ALL as $d) {
                    $row[] = Blocks::centre(in_array($d, (array) $o['domains'], true) ? '✓' : '');
                }
                $grid[] = $row;
            }
            // The guideline asks for the semester breakdown: a shaded row opens each semester.
            if ($s['semester'] !== $semester) {
                $semester = $s['semester'];
                $summary[] = [new Cell($semester === null ? 'Not placed in a semester' : 'Semester '.$semester, 7, 1, Blocks::SHADE_GROUP, true, 'start', 'ltr')];
            }
            $contact = $subject['contact_hours'] ?? $s['record']['totals']['contact_hours'];
            $summary[] = [
                Blocks::centre((++$n).'.'), Blocks::centre((string) ($subject['code'] ?? '')), new Cell((string) $subject['name'].($s['kind'] === 'elective' ? ' (elective)' : ''), 1, 1, null, false, 'start', 'auto'),
                new Cell(implode(', ', array_map(fn ($m) => CourseDocument::DELIVERY[$m] ?? $m, (array) ($subject['delivery_modes'] ?? [])))),
                Blocks::centre(Blocks::hours($subject['credits'])), Blocks::centre(Blocks::hours($subject['learning_hours'])), Blocks::centre(Blocks::hours($contact)),
            ];
            $totals = [$totals[0] + (float) $subject['credits'], $totals[1] + (float) $subject['learning_hours'], $totals[2] + (float) $contact];
            $weeks = max($weeks, count($s['record']['weeks']));
        }
        $summary[] = [new Cell('Total', 4, 1, Blocks::SHADE_GROUP, true, 'end', 'ltr'), Blocks::centre(Blocks::hours($totals[0]), true), Blocks::centre(Blocks::hours($totals[1]), true), Blocks::centre(Blocks::hours($totals[2]), true)];
        $wide = [
            new Heading('9. Learning outcomes and level descriptors', 2, 'ltr'),
            new Paragraph('How the learning outcomes of each module relate to the level descriptors of the Maldives National Qualifications Framework.', 'ltr'),
            new Table([16, 34, 10, 10, 10, 10, 10], $grid, 'ltr', 1, 1),
            Blocks::labelled(null, [[MqaFields::PROGRAMME['outcomes_overlap'][1], Blocks::lines($programme['outcomes_overlap'] ?? '') ?: ['None.']]]),
            new Heading('10. Programme Summary', 2, 'ltr'),
            new Table([5, 13, 32, 20, 10, 10, 10], $summary, 'ltr', 1, 1),
            Blocks::labelled(null, [
                ['Language of instruction', (string) ($programme['medium'] ?? '')],
                ['Semester duration', $weeks > 0 ? $weeks.' weeks' : ''],
            ]),
        ];

        // 11: each module's outline, in the guideline's eleven sections, each on a new page.
        $outlines = [new Heading('11. Module outlines', 2, 'ltr')];
        foreach ($subjects as $i => $s) {
            if ($i > 0) {
                $outlines[] = new PageBreak;
            }
            $subject = $s['record']['subject'];
            $outlines[] = new Heading('Module '.($i + 1).': '.trim(($subject['code'] ?? '').' '.$subject['name']), 3, 'auto');
            array_push($outlines, ...MqaOutline::blocks($s['record'], $clauses, $level));
        }

        return new Tree($title.' — Programme Accreditation Document', [new Section([...$cover, ...$partA, ...$partB]), new Section($wide, 'landscape'), new Section($outlines)], 'en', trim(($course['short_name'] ?? '') !== '' ? $course['short_name'].' · Programme Accreditation' : 'Programme Accreditation'));
    }
}
