<?php

namespace App\Domains\Curriculum\Documents;

/**
 * D2, the subject approval form (CURRICULUM_BUILD_SPEC §6), as a document
 * tree. The tool answers a line Yes or No only where the record settles it
 * (the ✔ lines of §6); a No says what is missing. Every other line is left
 * blank for the subject's developer and the committee, as are the
 * signatures.
 */
final class ApprovalForm
{
    /**
     * @param  array<string, mixed>  $record  SubjectRecordsAction::present()
     * @param  array{title: string, short_name: ?string, faculty: ?string, department: ?string}  $course
     * @param  array<string, ?string>  $clauses
     * @param  array{weeks: int, outcomes_min: int, outcomes_max: int, text_age_years: int}  $limits
     */
    public static function build(array $record, array $course, array $clauses, array $limits): Tree
    {
        $s = $record['subject'];
        $rows = [[Blocks::heading('Criteria'), Blocks::heading('YES / NO'), Blocks::heading('Remarks')]];
        foreach (self::groups($record, $course, $clauses, $limits) as $group => $lines) {
            $rows[] = [new Cell($group, 3, 1, Blocks::SHADE_GROUP, true)];
            foreach ($lines as [$criterion, $answer, $remark]) {
                $rows[] = [new Cell($criterion, 1, 1, null, false, 'start', 'ltr'), Blocks::centre(Blocks::yesNo($answer), $answer === false), new Cell((string) $remark)];
            }
        }

        $blocks = [
            new Heading('Subject Approval by Faculty Curriculum Committee', 0, 'ltr', 'center'),
            Blocks::labelled(null, [
                ['Subject Code', (string) ($s['code'] ?? '')],
                ['Subject Name', (string) $s['name']],
                ['Parent Faculty', (string) ($course['faculty'] ?? '')],
                ['Department', (string) ($course['department'] ?? '')],
            ]),
            new Paragraph('Please check each criterion against the subject outline and mark YES or NO, with remarks where a criterion is not met. Lines the outline settles are answered from the record; the rest are for the subject developer and the committee.', 'ltr'),
            new Table([55, 12, 33], $rows, 'ltr', 1, 1),
            new Heading('Subject Developer / Subject Expert', 1, 'ltr'),
            new Paragraph('I declare that this subject outline is my own work, prepared for this institution, and that the information in it is accurate.', 'ltr'),
            Blocks::labelled(null, [
                ['Name', ''],
                ['Subject Familiarity / Expertise', 'HIGH / MEDIUM / LOW'],
                ['Signature', ''],
                ['Qualification', ''],
                ['Date', ''],
            ]),
            new Heading('Endorsement by the Faculty Curriculum Committee', 1, 'ltr'),
            Blocks::labelled(null, [
                ['Name (Chair)', ''],
                ['Signature', ''],
                ['Endorsed Date', ''],
            ]),
        ];

        return new Tree(trim(($s['code'] ?? '').' Subject Approval Form'), [new Section($blocks)], 'en', trim(($s['code'] ?? '').' · Subject Approval'));
    }

    /**
     * @return array<string, list<array{0: string, 1: ?bool, 2: string}>>
     */
    private static function groups(array $record, array $course, array $clauses, array $limits): array
    {
        $s = $record['subject'];
        $weeks = $record['weeks'];
        $outcomes = $record['outcomes'];
        $line = fn (string $criterion, ?bool $answer, string $missing = '') => [$criterion, $answer, $answer === false ? $missing : ''];
        $has = fn ($v) => filled($v);

        $groups = [
            'Title' => [
                $line('Course(s)', $has($course['title'] ?? null), 'No course title.'),
                $line('Subject Title', $has($s['name']), 'No subject name.'),
                $line('Outcomes aligned with MNQF level descriptors', $outcomes !== [] && collect($outcomes)->every(fn ($o) => $o['domains'] !== []), 'Map every outcome to a descriptor domain.'),
                $line('Outcomes aligned with the course learning outcomes', $s['objective_ids'] !== [], 'Link the subject to a course objective.'),
                $line('The subject benchmarked', null),
            ],
            'Subject Details' => [
                $line('Faculty', $has($course['faculty'] ?? null), 'No faculty.'),
                $line('Subject Code', $has($s['code']), 'No code yet.'),
                $line('Subject Name', $has($s['name']), 'No subject name.'),
                $line('Total Credits', (int) $s['credits'] > 0, 'No credits.'),
                $line('Total Learning Hours', (int) $s['learning_hours'] > 0, 'No learning hours.'),
                $line('Mode(s) of Delivery', $s['delivery_modes'] !== [], 'No mode of delivery.'),
                $line('Minimum Qualification and Experience', $has($s['lecturer_requirement']), 'Not stated.'),
                $line('Pre-Requisites & Co-Requisites', true),
                $line('Time Commitment', $s['contact_hours'] !== null, 'Contact hours not stated.'),
                $line('Year', $has($s['year']), 'No year.'),
                $line('Semester(s)', $has($s['semester']), 'Not placed in a semester.'),
            ],
            'Synopsis and outcomes' => [
                $line('Synopsis gives a clear description', null),
                $line('Outcomes appropriate to the level', null),
                $line("Outcomes use Bloom's action verbs", null),
                $line('Number of outcomes is between '.$limits['outcomes_min'].' and '.$limits['outcomes_max'], count($outcomes) >= $limits['outcomes_min'] && count($outcomes) <= $limits['outcomes_max'], count($outcomes).' outcomes.'),
                $line('Outcomes matched using the curriculum framework of the course form', $s['objective_ids'] !== [], 'Not linked to a course objective.'),
            ],
            'Contact Hour Summary' => [
                $line('Contact hours for '.$limits['weeks'].' weeks shown', count($weeks) === $limits['weeks'] && collect($weeks)->every(fn ($w) => (float) $w['contact_hours'] > 0), 'A week has no contact hours.'),
                ...self::blended($weeks, in_array('blended', (array) $s['delivery_modes'], true), $line),
            ],
        ];

        foreach ($weeks as $w) {
            $groups['Week '.$w['number']] = [
                $line('A detailed list of topics', filled($w['topic']) && array_filter($w['subtopics'], 'filled') !== [], 'No topic or subtopics.'),
                $line('Objectives appropriate to the level', null),
                $line('Content and objectives aligned', null),
                $line('Readings aligned with the content', null),
                $line('Pedagogy appropriate', null),
                $line('Credits reflect the content coverage', (float) $w['credits'] > 0, 'No credits.'),
                $line('Total Learning Hours', (float) $w['learning_hours'] > 0, 'No learning hours.'),
                $line('Total Contact Hours', (float) $w['contact_hours'] > 0, 'No contact hours.'),
            ];
        }
        foreach ($record['assessments'] as $i => $a) {
            $groups['Assessment '.($i + 1).': '.$a['task']] = [
                $line('Assessment Task', $has($a['task']), 'No task.'),
                $line('Outcomes covered', $a['outcome_ids'] !== [], 'No outcomes chosen.'),
                $line('Length', $has($a['length']), 'No length.'),
                $line('Weight', (float) $a['weight'] > 0, 'No weight.'),
                $line('Due Date', $has($a['due']), 'No due date.'),
                $line('Aided or Unaided', $has($a['aided']), 'Not stated.'),
                $line('Description', $has($a['details']), 'No description.'),
                $line('Level appropriate', null),
            ];
        }
        $types = collect($record['assessments'])->pluck('type')->filter()->map(fn ($t) => mb_strtolower(trim((string) $t)))->unique()->count();
        $passLines = count(Blocks::lines($clauses['pass_rule'] ?? ''));
        $groups['All assessments'] = [
            $line('Different methods used', $types > 1, 'Only one kind of assessment.'),
            $line('Pass criteria stated', $passLines >= 3, 'The pass rule has '.$passLines.' of its three lines.'),
            $line('Late Application reference stated', filled($clauses['late'] ?? null), 'No late-work clause.'),
            $line('Academic Honesty reference stated', filled($clauses['honesty'] ?? null), 'No academic honesty clause.'),
        ];
        $texts = collect($record['texts']);
        $oldest = (int) now()->year - $limits['text_age_years'];
        $old = $texts->filter(fn ($t) => (int) ($t['year'] ?? 0) < $oldest && blank($t['edition_note']))->pluck('title')->all();
        $groups['Texts'] = [
            $line('Core and supplementary texts listed', $texts->where('kind', 'core')->isNotEmpty(), 'No core text.'),
            $line('Up to date (within '.$limits['text_age_years'].' years) or latest edition', $texts->isNotEmpty() && $old === [], $old === [] ? 'No texts.' : 'Older: '.implode('; ', $old).'.'),
        ];

        return $groups;
    }

    /** @return list<array{0: string, 1: ?bool, 2: string}> */
    private static function blended(array $weeks, bool $blended, callable $line): array
    {
        $sum = fn (string $k) => array_sum(array_map(fn ($w) => (float) $w[$k], $weeks));
        if (! $blended) {
            return [
                $line('Blended: face-to-face session hours', null),
                $line('Blended: synchronous hours', null),
                $line('Blended: asynchronous hours', null),
            ];
        }

        return [
            $line('Blended: face-to-face session hours', collect($weeks)->contains(fn ($w) => filled($w['block_label'])), 'No face-to-face session block.'),
            $line('Blended: synchronous hours', $sum('sync_hours') > 0, 'No synchronous hours.'),
            $line('Blended: asynchronous hours', $sum('async_hours') >= 0, ''),
        ];
    }
}
