<?php

namespace App\Domains\Curriculum\Documents;

use App\Domains\Curriculum\Support\MqaFields;
use App\Domains\Curriculum\Support\SubjectDomains;

/**
 * D6, MQA's Programme Accreditation document for an institution outside
 * MNU (S11), in the sequence the published guideline asks applicants to
 * follow (CURRICULUM_PLAN §3a): Part A, the institution, from the sections
 * typed once per workspace; Part B, the programme — admission, advanced
 * standing, description, e-learning readiness, the grid mapping every
 * module's outcomes to the five descriptor domains, the programme summary
 * table and the list of module outlines. The outlines themselves in MQA's
 * eleven-section layout are D4, which waits for the owner's sample; until
 * then the list says they are attached separately.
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
     */
    public static function build(string $institutionName, array $institution, array $course, string $qualification, array $programme, array $objectives, array $subjects): Tree
    {
        $title = (string) $course['title'];
        $cover = [
            new Heading('Programme Accreditation Document', 0, 'ltr', 'center'),
            new Paragraph(new Run($title, true), 'auto', 'center'),
            Blocks::labelled(null, [
                ['Institution', $institutionName],
                ['Programme', $title],
                ['MNQF Level', trim(($course['mnqf_level'] ? 'Level '.$course['mnqf_level'] : '').($qualification !== '' ? ' — '.$qualification : ''))],
            ]),
        ];

        // Part A — the institution.
        $partA = [new Heading('Part A — The Institution', 1, 'ltr')];
        $n = 0;
        foreach (MqaFields::INSTITUTION as $group => $items) {
            $n++;
            $partA[] = new Heading("A{$n}. {$group}", 2, 'ltr');
            $partA[] = Blocks::labelled(null, array_map(fn ($key, $label) => [$label, Blocks::lines($institution[$key] ?? '')], array_keys($items), $items));
        }

        // Part B — the programme.
        $standing = (array) ($course['advanced_standing'] ?? []);
        $partB = [
            new Heading('Part B — The Programme', 1, 'ltr'),
            new Heading('B1. Admission', 2, 'ltr'),
            Blocks::labelled(null, [
                ['General entry', Blocks::lines($course['entry_general'] ?? null)],
                ['Alternative entry', Blocks::lines($course['entry_alternative'] ?? null)],
                [MqaFields::PROGRAMME['entry_language'], Blocks::lines($programme['entry_language'] ?? '')],
            ]),
            new Heading('B2. Advanced Standing', 2, 'ltr'),
            Blocks::labelled(null, [
                ['Advanced standing allowed', Blocks::yesNo(isset($standing['allowed']) ? (bool) $standing['allowed'] : null)],
                ['Details', Blocks::lines($standing['details'] ?? null)],
            ]),
            new Heading('B3. Programme Description', 2, 'ltr'),
            Blocks::labelled(null, [
                ['Programme goals', array_map(fn ($o) => (string) $o['text'], $objectives)],
                [MqaFields::PROGRAMME['outcomes'], Blocks::lines($programme['outcomes'] ?? '')],
                [MqaFields::PROGRAMME['development'], Blocks::lines($programme['development'] ?? '')],
                ['Mode of study', implode(', ', array_map(fn ($m) => CourseDocument::STUDY[$m] ?? $m, (array) ($course['study_modes'] ?? [])))],
                ['Delivery modality', implode(', ', array_map(fn ($m) => CourseDocument::DELIVERY[$m] ?? $m, (array) ($course['delivery_modes'] ?? [])))],
                [MqaFields::PROGRAMME['medium'], (string) ($programme['medium'] ?? '')],
            ]),
            new Heading('B4. E-learning Readiness', 2, 'ltr'),
            new Paragraph(($programme['elearning'] ?? '') !== '' ? (string) $programme['elearning'] : 'Not applicable: the programme is not delivered online or blended.', 'auto'),
        ];

        // B5, the mapping grid, and B6, the summary table, are wide: a landscape section.
        $grid = [[Blocks::heading('Module'), Blocks::heading('Learning outcome'), ...array_map(fn ($h) => Blocks::heading($h), array_values(self::DOMAIN_HEADINGS))]];
        $summary = [[Blocks::heading('Semester'), Blocks::heading('Code'), Blocks::heading('Module'), Blocks::heading('Core / Elective'), Blocks::heading('Credits'), Blocks::heading('Learning hours'), Blocks::heading('Contact hours')]];
        $totals = [0.0, 0.0, 0.0];
        $outlines = [];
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
            $contact = $subject['contact_hours'] ?? $s['record']['totals']['contact_hours'];
            $summary[] = [
                Blocks::centre((string) ($s['semester'] ?? '')), Blocks::centre((string) ($subject['code'] ?? '')), new Cell((string) $subject['name'], 1, 1, null, false, 'start', 'auto'),
                Blocks::centre($s['kind'] === 'elective' ? 'Elective' : 'Core'), Blocks::centre(Blocks::hours($subject['credits'])), Blocks::centre(Blocks::hours($subject['learning_hours'])), Blocks::centre(Blocks::hours($contact)),
            ];
            $totals = [$totals[0] + (float) $subject['credits'], $totals[1] + (float) $subject['learning_hours'], $totals[2] + (float) $contact];
            $outlines[] = $name;
        }
        $summary[] = [new Cell('Total', 4, 1, Blocks::SHADE_GROUP, true, 'end', 'ltr'), Blocks::centre(Blocks::hours($totals[0]), true), Blocks::centre(Blocks::hours($totals[1]), true), Blocks::centre(Blocks::hours($totals[2]), true)];
        $wide = [
            new Heading('B5. Mapping of Module Learning Outcomes to the MNQF Level Descriptors', 2, 'ltr'),
            new Table([16, 34, 10, 10, 10, 10, 10], $grid, 'ltr', 1, 1),
            new Heading('B6. Programme Summary', 2, 'ltr'),
            new Table([10, 12, 34, 14, 10, 10, 10], $summary, 'ltr', 1, 1),
        ];

        $after = [
            new Heading('B7. Module Outlines', 2, 'ltr'),
            new Paragraph('The outline of each module below is attached separately, in the order listed.', 'ltr'),
            new ListBlock($outlines, true, 'auto'),
        ];

        return new Tree($title.' — Programme Accreditation Document', [new Section([...$cover, ...$partA, ...$partB]), new Section($wide, 'landscape'), new Section($after)], 'en', trim(($course['short_name'] ?? '') !== '' ? $course['short_name'].' · Programme Accreditation' : 'Programme Accreditation'));
    }
}
