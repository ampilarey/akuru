<?php

namespace App\Domains\Curriculum\Documents;

use App\Domains\Curriculum\Support\CourseDocumentFields;

/**
 * D3, the course document — *Course Approval Form for New and Revised
 * Courses* (CURRICULUM_BUILD_SPEC §7) — as a document tree. Parts A–E come
 * from the course's fields; the course structure, the curriculum framework,
 * the level descriptors and the vetting table are generated from its
 * subjects; Part F is answered from the checks where they decide a line
 * and left for the head of department where they do not. The two wide
 * tables sit in a landscape section.
 *
 * Annex 1 (a revised course's old structure beside the new) needs two
 * versions of the structure and arrives with them in S6.
 */
final class CourseDocument
{
    /** The five domains of the level descriptors, in order (§7). */
    public const DOMAINS = [
        'knowledge' => 'Knowledge and understanding',
        'practice' => 'Practice: Applied knowledge and understanding',
        'cognitive' => 'Generic cognitive skills',
        'communication' => 'Communication, ICT and numeracy skills',
        'autonomy' => 'Autonomy, accountability and working with others',
    ];

    private const STUDY = ['full_time' => 'Full time', 'part_time' => 'Part time'];

    private const DELIVERY = ['face_to_face' => 'Face-to-face', 'blended' => 'Blended', 'distance' => 'Distance', 'online' => 'Online'];

    private const TICK = '✓';

    /**
     * @param  array<string, mixed>  $course  the course's columns
     * @param  list<array{id: int, text: string}>  $objectives
     * @param  list<array{record: array<string, mixed>, semester: ?int, kind: string, group: ?string}>  $subjects
     * @param  array{course: list<string>, subjects: array<int, list<string>>}  $checks  the ids of the checks each raises
     * @param  null|array{old: int, new: int, sections: list<array{title: string, rows: list<array<string, mixed>>}>}  $annex  a revised course's two structures (VersionsAction::annex)
     */
    public static function build(array $course, string $qualification, array $objectives, array $subjects, array $checks, ?array $annex = null): Tree
    {
        $intro = [
            new Heading('Course Approval Form for New and Revised Courses', 0, 'ltr', 'center'),
            new Paragraph('This form is completed for every new course and for every revision of an existing course.', 'ltr'),
            new Paragraph('Complete every part. Where a question does not apply, write "Not applicable".', 'ltr'),
            new Paragraph('Attach the outline of every subject in the course, approved by the faculty curriculum committee.', 'ltr'),
            new Paragraph('A subject\'s credit points are one of 3, 6, 9, 10, 12, 15, 18, 20, 30 or 60. A new subject\'s code is given by the Registrar.', 'ltr'),
            new Paragraph('The form is signed by the head of department and the head of the faculty or centre before it is submitted.', 'ltr'),
        ];

        $portrait = [
            ...$intro,
            self::partA($course, $qualification),
            self::partB($course),
            self::partC($course),
            Blocks::labelled('D: Admissions, Procedures and Requirements', [
                ['General Entry Criteria', Blocks::lines($course['entry_general'] ?? null)],
                ['Alternative Entry Criteria', Blocks::lines($course['entry_alternative'] ?? null)],
            ]),
            new Heading('Course Structure', 2, 'ltr'),
            ...self::structure($subjects),
            Blocks::labelled(null, [
                ['Relationships between subjects', Blocks::lines($course['subject_relationships'] ?? null)],
                ['Based on an existing course? Which?', Blocks::lines($course['based_on'] ?? null)],
                ['Advanced standing', trim(Blocks::yesNo(data_get($course, 'advanced_standing.allowed')).' '.(string) data_get($course, 'advanced_standing.details', ''))],
            ]),
        ];

        $wide = [
            new Heading('Curriculum Framework', 2, 'ltr'),
            self::framework($objectives, $subjects),
            new Heading('Level Descriptors', 2, 'ltr'),
            self::descriptors($subjects),
        ];

        $after = [
            ...self::partE($course, $subjects),
            self::partF($course, $objectives, $subjects, $checks),
            new Heading('Signatories', 1, 'ltr'),
            Blocks::labelled(null, [
                ['Head of Department', ''],
                ['Date', ''],
                ['Head of Faculty or Centre', ''],
                ['Date', ''],
            ]),
        ];

        $title = (string) $course['title'];

        $sections = [new Section($portrait), new Section($wide, 'landscape'), new Section($after)];
        if ($annex !== null) {
            $sections[] = new Section(self::annex($annex), 'landscape');
        }

        return new Tree($title.' — Course Approval Form', $sections, 'en', $title);
    }

    /**
     * Annex 1: the old structure beside the new, semester by semester, then
     * electives — code, name, pre-requisite and credit points on each side,
     * whether it changed, and why.
     *
     * @return list<object>
     */
    private static function annex(array $annex): array
    {
        $blocks = [
            new Heading('Annex 1', 1, 'ltr'),
            new Paragraph('Comparison of the existing course structure (version '.$annex['old'].') with the revised structure (version '.$annex['new'].').', 'ltr'),
        ];
        $side = fn (?array $s) => $s === null
            ? [new Cell(''), new Cell(''), new Cell(''), new Cell('')]
            : [new Cell((string) ($s['code'] ?? ''), 1, 1, null, false, 'start', 'ltr'), new Cell((string) $s['name']), new Cell(($s['prerequisites'] ?? []) === [] ? 'Nil' : implode(', ', $s['prerequisites'])), Blocks::centre((string) $s['credits'])];
        foreach ($annex['sections'] as $section) {
            $rows = [
                [new Cell($section['title'], 10, 1, Blocks::SHADE, true)],
                [Blocks::heading('Existing course', 4), Blocks::heading('Revised course', 4), Blocks::heading('Any changes?'), Blocks::heading('Rationale and justification')],
                [Blocks::heading('Code'), Blocks::heading('Subject'), Blocks::heading('Pre-requisite'), Blocks::heading('Credit Points'),
                    Blocks::heading('Code'), Blocks::heading('Subject'), Blocks::heading('Pre-requisite'), Blocks::heading('Credit Points'), new Cell('', 1, 1, Blocks::SHADE), new Cell('', 1, 1, Blocks::SHADE)],
            ];
            foreach ($section['rows'] as $r) {
                $rows[] = [...$side($r['old']), ...$side($r['new']), new Cell($r['changes'], 1, 1, null, $r['changes'] !== 'No', 'start', 'ltr'), new Cell((string) ($r['note'] ?? ''))];
            }
            $blocks[] = new Table([7, 14, 9, 6, 7, 14, 9, 6, 10, 18], $rows, 'ltr', 3, 1);
        }

        return $blocks;
    }

    private static function partA(array $course, string $qualification): Table
    {
        $leader = (array) ($course['leader'] ?? []);
        $duration = (array) ($course['duration'] ?? []);
        $years = fn (string $mode) => trim(Blocks::hours($duration[$mode.'_years'] ?? null).' years, '.Blocks::hours($duration[$mode.'_semesters'] ?? null).' semesters');

        return Blocks::labelled('A: General', [
            ['Title', (string) $course['title']],
            ['Proposing Faculty/Centre', (string) ($course['faculty'] ?? '')],
            ['MNQF Level', trim(($course['mnqf_level'] ? 'Level '.$course['mnqf_level'] : '').($qualification !== '' ? ' — '.$qualification : ''))],
            ['Study Mode', implode(', ', array_map(fn ($m) => self::STUDY[$m] ?? $m, (array) ($course['study_modes'] ?? [])))],
            ['Delivery Mode', implode(', ', array_map(fn ($m) => self::DELIVERY[$m] ?? $m, (array) ($course['delivery_modes'] ?? [])))],
            ['Duration (full time)', $years('full_time')],
            ['Duration (part time)', $years('part_time')],
            ['Starting year and term', (string) ($course['start_term'] ?? '')],
            ['Course leader', (string) ($leader['name'] ?? '')],
            ['Office phone', (string) ($leader['office_phone'] ?? '')],
            ['Mobile', (string) ($leader['mobile'] ?? '')],
            ['Email', (string) ($leader['email'] ?? '')],
        ]);
    }

    private static function partB(array $course): Table
    {
        return Blocks::labelled('B: Course Details', [
            ['Replaces an existing course? Which?', Blocks::lines($course['replaces'] ?? null) ?: 'No'],
            ['Will existing students transfer?', Blocks::yesNo($course['students_transfer'] ?? null)],
            ['Academic rationale', Blocks::lines($course['rationale'] ?? null)],
        ]);
    }

    private static function partC(array $course): Table
    {
        $d = (array) ($course['demand'] ?? []);

        return Blocks::labelled('C: Demand', [
            ['Projected student numbers', 'Year 1: '.($d['year1'] ?? '').' · Year 2: '.($d['year2'] ?? '').' · Year 3: '.($d['year3'] ?? '')],
            ['In addition to the intake target?', Blocks::yesNo($d['in_addition'] ?? null)],
            ['Market research or needs assessment', Blocks::lines($d['research'] ?? null)],
            ['Similar courses elsewhere, and what is distinctive', Blocks::lines($d['similar'] ?? null)],
            ['Nature and level of demand', Blocks::lines($d['nature'] ?? null)],
        ]);
    }

    /**
     * Per semester, its core subjects with a semester total; a grand total;
     * then each elective group as the same table.
     *
     * @return list<object>
     */
    private static function structure(array $subjects): array
    {
        $names = [];
        foreach ($subjects as $s) {
            $names[$s['record']['subject']['id']] = self::code($s['record']['subject']);
        }
        $table = function (string $title, array $rows) use ($names): array {
            $out = [[new Cell($title, 6, 1, Blocks::SHADE, true)], [Blocks::heading('Subject Code'), Blocks::heading('Subject Name'), Blocks::heading('Pre-requisite'), Blocks::heading('Credit Points'), Blocks::heading('Total Contact Hrs'), Blocks::heading('Nominal Hrs')]];
            $credits = $contact = $nominal = 0.0;
            foreach ($rows as $s) {
                $subject = $s['record']['subject'];
                $hours = $subject['contact_hours'] ?? $s['record']['totals']['contact_hours'];
                $pre = array_values(array_filter(array_map(fn ($id) => $names[$id] ?? null, $subject['prerequisites'])));
                $out[] = [new Cell((string) ($subject['code'] ?? ''), 1, 1, null, false, 'start', 'ltr'), new Cell((string) $subject['name']), new Cell($pre === [] ? 'Nil' : implode(', ', $pre)),
                    Blocks::centre((string) $subject['credits']), Blocks::centre(Blocks::hours($hours)), Blocks::centre((string) $subject['learning_hours'])];
                $credits += (float) $subject['credits'];
                $contact += (float) $hours;
                $nominal += (float) $subject['learning_hours'];
            }
            $out[] = [new Cell('Total', 3, 1, null, true), Blocks::centre(Blocks::hours($credits), true), Blocks::centre(Blocks::hours($contact), true), Blocks::centre(Blocks::hours($nominal), true)];

            return [new Table([14, 34, 16, 12, 12, 12], $out, 'ltr', 2, 1), [$credits, $contact, $nominal]];
        };

        $blocks = [];
        $grand = [0.0, 0.0, 0.0];
        $placed = array_values(array_filter($subjects, fn ($s) => $s['semester'] !== null));
        $semesters = array_values(array_unique(array_map(fn ($s) => (int) $s['semester'], $placed)));
        sort($semesters);
        foreach ($semesters as $semester) {
            $core = array_values(array_filter($placed, fn ($s) => (int) $s['semester'] === $semester && $s['kind'] === 'core'));
            if ($core === []) {
                continue;
            }
            [$t, $sum] = $table('Semester '.$semester, $core);
            $blocks[] = $t;
            $grand = [$grand[0] + $sum[0], $grand[1] + $sum[1], $grand[2] + $sum[2]];
        }
        $groups = [];
        foreach ($placed as $s) {
            if ($s['kind'] === 'elective') {
                $groups[(string) ($s['group'] ?: 'Electives')][] = $s;
            }
        }
        foreach ($groups as $rows) {
            // A student takes one subject of a group: it adds one subject's worth.
            $top = collect($rows)->sortByDesc(fn ($s) => (int) $s['record']['subject']['credits'])->first()['record'];
            $grand = [$grand[0] + (float) $top['subject']['credits'], $grand[1] + (float) ($top['subject']['contact_hours'] ?? $top['totals']['contact_hours']), $grand[2] + (float) $top['subject']['learning_hours']];
        }
        $blocks[] = new Table([64, 12, 12, 12], [[new Cell('Grand total', 1, 1, Blocks::SHADE, true), Blocks::centre(Blocks::hours($grand[0]), true), Blocks::centre(Blocks::hours($grand[1]), true), Blocks::centre(Blocks::hours($grand[2]), true)]], 'ltr');
        foreach ($groups as $group => $rows) {
            [$t] = $table('Elective group: '.$group, $rows);
            $blocks[] = $t;
        }

        return $blocks;
    }

    /** Course objectives as rows, subjects as columns, ticked. */
    private static function framework(array $objectives, array $subjects): Table
    {
        $columns = count($subjects);
        $header = [Blocks::heading('Course objective')];
        foreach ($subjects as $s) {
            $header[] = Blocks::heading(self::code($s['record']['subject']));
        }
        $rows = [$header];
        foreach ($objectives as $i => $o) {
            $row = [new Cell(($i + 1).'. '.$o['text'])];
            foreach ($subjects as $s) {
                $row[] = Blocks::centre(in_array($o['id'], $s['record']['subject']['objective_ids'], true) ? self::TICK : '');
            }
            $rows[] = $row;
        }
        $widths = $columns === 0 ? [1] : array_merge([max(30, 100 - 6 * $columns)], array_fill(0, $columns, 6));

        return new Table($widths, $rows, 'ltr', 1, 1);
    }

    /** For each subject a heading row, then each outcome ticked against the five domains. */
    private static function descriptors(array $subjects): Table
    {
        $rows = [[Blocks::heading('Learning outcome'), ...array_map(fn ($d) => Blocks::heading($d), array_values(self::DOMAINS))]];
        foreach ($subjects as $s) {
            $subject = $s['record']['subject'];
            $rows[] = [new Cell(trim(self::code($subject).' — '.$subject['name'], ' —'), 6, 1, Blocks::SHADE_GROUP, true)];
            foreach ($s['record']['outcomes'] as $o) {
                $row = [new Cell($o['number'].'. '.$o['text'])];
                foreach (array_keys(self::DOMAINS) as $domain) {
                    $row[] = Blocks::centre(in_array($domain, $o['domains'], true) ? self::TICK : '');
                }
                $rows[] = $row;
            }
        }

        return new Table([40, 12, 12, 12, 12, 12], $rows, 'ltr', 1, 1);
    }

    /** @return list<Table> Part E, then its vetting table */
    private static function partE(array $course, array $subjects): array
    {
        $vetting = [[Blocks::heading('Subject'), Blocks::heading('Expert 1'), Blocks::heading('Expert 2')]];
        foreach ($subjects as $s) {
            $subject = $s['record']['subject'];
            $v = array_values((array) $subject['vetters']);
            $who = fn (int $i) => trim((string) ($v[$i]['name'] ?? '').(filled($v[$i]['title'] ?? null) ? ', '.$v[$i]['title'] : ''));
            $vetting[] = [new Cell(trim(self::code($subject).' '.$subject['name'])), new Cell($who(0)), new Cell($who(1))];
        }
        $confirm = [];
        foreach (CourseDocumentFields::CONFIRMATIONS as $key => $text) {
            $confirm[] = new Paragraph('('.$key.') '.$text.' — '.(Blocks::yesNo(data_get($course, 'confirmations.'.$key)) ?: '____'), 'ltr');
        }

        $part = Blocks::labelled('E: Course Development and Monitoring', [
            ['Benchmarked? Universities and courses', array_values((array) ($course['benchmarks'] ?? [])) ?: 'No'],
            ['Outlines vetted by two experts?', 'See the vetting table below.'],
            ['Student support', Blocks::lines($course['support'] ?? null)],
            ['Monitoring and evaluation', [
                ...array_map(fn ($l) => new Paragraph($l), Blocks::lines(data_get($course, 'monitoring.plan'))),
                new Paragraph('Student feedback is collected each semester: '.(Blocks::yesNo(data_get($course, 'monitoring.feedback')) ?: '____'), 'ltr'),
                new Paragraph('The course is reviewed at the end of each cycle: '.(Blocks::yesNo(data_get($course, 'monitoring.review')) ?: '____'), 'ltr'),
            ]],
            ['Particular issues to evaluate', Blocks::lines($course['issues'] ?? null)],
            ['Teaching staff', Blocks::lines($course['staff'] ?? null)],
            ['Proportion taught by part-time staff', (string) ($course['part_time_share'] ?? '')],
            ['External involvement', Blocks::lines(data_get($course, 'external.involvement'))],
            ['Other accreditation', Blocks::lines(data_get($course, 'external.accreditation'))],
            ['Consultation with other departments', Blocks::lines(data_get($course, 'consultation.text'))],
            ['Confirmations', $confirm],
            ['Comments or actions', Blocks::lines(data_get($course, 'confirmations.comments'))],
        ]);
        array_unshift($vetting, [new Cell('Outlines vetted by two experts', 3, 1, Blocks::SHADE, true)]);

        return [$part, new Table([34, 33, 33], $vetting, 'ltr', 2, 1)];
    }

    /**
     * Part F, answered from the record and its checks where they decide a
     * line; the rest left for the head of department.
     */
    private static function partF(array $course, array $objectives, array $subjects, array $checks): Table
    {
        $raised = fn (string $id) => in_array($id, $checks['course'], true) || collect($checks['subjects'])->contains(fn ($ids) => in_array($id, $ids, true));
        $clear = fn (string ...$ids) => collect($ids)->every(fn ($id) => ! $raised($id));
        $placed = collect($subjects)->every(fn ($s) => $s['semester'] !== null);
        $groups = [
            'Course Development' => [
                ['Course objectives are stated', $objectives !== []],
                ['Every subject serves a course objective, and every objective a subject', $clear('K24')],
                ['The course is benchmarked', ((array) ($course['benchmarks'] ?? [])) !== []],
                ['Every outline is vetted by two experts', $clear('K25')],
            ],
            'Essential Requirements' => [
                ['The qualification type and MNQF level are stated', filled($course['qualification_type'] ?? null) && filled($course['mnqf_level'] ?? null)],
                ['Total credits meet the MNQF minimum', $clear('K23')],
                ['Every subject carries allowed credit points', $clear('K02')],
                ['Every subject is placed in a semester', $placed],
            ],
            'Entry Requirement' => [
                ['General entry criteria are stated', filled($course['entry_general'] ?? null)],
                ['Alternative entry criteria are stated', filled($course['entry_alternative'] ?? null)],
            ],
            'Workload' => [
                ['Learning hours are ten per credit in every subject', $clear('K01')],
                ['Credits are even across semesters', $clear('K22')],
                ['Contact hours meet the level\'s share', $clear('K07')],
                ['Weekly hours add up to each subject\'s totals', $clear('K04', 'K05', 'K06')],
            ],
            'Subjects' => [
                ['Every subject has between four and eight outcomes', $clear('K08')],
                ['Every outcome is mapped to the level descriptors', $clear('K11')],
                ['Pre-requisites follow the structure', $clear('K26')],
                ['No subject code is used twice', $clear('K27')],
                ['Every subject\'s assessment weights add to 100%', $clear('K15')],
                ['Every subject\'s texts are listed and up to date', $clear('K18', 'K19')],
            ],
            'Teaching Resources' => [
                ['Teaching staff are identified', filled($course['staff'] ?? null)],
                ['The part-time share is stated', filled($course['part_time_share'] ?? null)],
                ['Student support is described', filled($course['support'] ?? null)],
                ['Library resources are adequate', null],
                ['Facilities and equipment are adequate', null],
            ],
        ];
        $rows = [[new Cell('F: Summary (Head of Department)', 2, 1, Blocks::SHADE, true)], [Blocks::heading('Criterion'), Blocks::heading('YES / NO')]];
        foreach ($groups as $group => $lines) {
            $rows[] = [new Cell($group, 2, 1, Blocks::SHADE_GROUP, true)];
            foreach ($lines as [$text, $answer]) {
                $rows[] = [new Cell($text, 1, 1, null, false, 'start', 'ltr'), Blocks::centre(Blocks::yesNo($answer), $answer === false)];
            }
        }

        return new Table([82, 18], $rows, 'ltr', 2, 1);
    }

    /** A subject's code, or the placeholder typed for it; never an invented one. */
    private static function code(array $subject): string
    {
        return filled($subject['code'] ?? null) ? (string) $subject['code'] : (string) $subject['name'];
    }
}
