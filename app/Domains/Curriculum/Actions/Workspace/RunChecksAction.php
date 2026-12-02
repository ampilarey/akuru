<?php

namespace App\Domains\Curriculum\Actions\Workspace;

use App\Domains\Curriculum\Actions\ReadFrameworkAction;
use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Enums\CourseStage;
use App\Domains\Curriculum\Models\CurriculumCourse;
use App\Domains\Curriculum\Models\CurriculumWorkspace;
use App\Domains\Curriculum\Support\WorkspaceLimits;
use Illuminate\Support\Facades\DB;

/**
 * The checks of CURRICULUM_BUILD_SPEC §9, run on a subject (K01–K21) or a
 * course (K22–K27, and each subject's tally). Every one is computed from
 * the record as the screens present it — no assistant, no guess. An error
 * blocks a download (S4); a warning and a note are advice.
 *
 * Each finding names the tab its field lives on (and the week, for a week),
 * so the Checks tab can take the person straight there.
 */
class RunChecksAction
{
    public const ERROR = 'error';

    public const WARNING = 'warning';

    public const NOTE = 'note';

    /** K02: the credit values a subject may carry. */
    public const CREDIT_VALUES = [3, 6, 9, 10, 12, 15, 18, 20, 30, 60];

    /** Two hours that differ by less than this are the same (decimal weeks). */
    private const EPSILON = 0.05;

    /** @var list<array{id: string, severity: string, tab: string, week: ?int, subject_id: ?int, message: string}> */
    private array $found = [];

    /**
     * @return array{findings: list<array{id: string, severity: string, tab: string, week: ?int, subject_id: ?int, message: string}>, counts: array{error: int, warning: int, note: int}}
     */
    public function subject(CurriculumScope $scope, int $subjectId): array
    {
        $record = app(SubjectRecordsAction::class)->present($scope, $subjectId);
        $course = CurriculumCourse::query()->where('workspace_id', $scope->workspaceId)->findOrFail($record['course']['id']);
        $settings = (array) (CurriculumWorkspace::query()->whereKey($scope->workspaceId)->first()?->settings ?? []);
        $limits = WorkspaceLimits::from($settings);
        $clauses = DB::table('curriculum_clauses')->where('workspace_id', $scope->workspaceId)->where('course_id', $course->id)->pluck('text', 'key')->all();

        $this->found = [];
        $this->hours($record, $limits, $this->level($course));
        $this->outcomes($record, $limits);
        $this->weeks($record, $limits);
        $this->assessments($record);
        $this->texts($record, $limits);
        $this->clauses($clauses);
        $this->wording($record, (bool) data_get($settings, 'layouts.mqa', false));

        return $this->result();
    }

    /**
     * @return array{findings: list<array<string, mixed>>, counts: array{error: int, warning: int, note: int}, subjects: list<array{id: int, code: ?string, name: string, counts: array{error: int, warning: int, note: int}}>}
     */
    public function course(CurriculumScope $scope, int $courseId): array
    {
        $record = app(CourseRecordsAction::class)->present($scope, $courseId);
        $course = CurriculumCourse::query()->where('workspace_id', $scope->workspaceId)->findOrFail($courseId);
        $subjects = collect($record['subjects']);
        $ids = $subjects->pluck('id')->all();
        $vetters = DB::table('curriculum_subjects')->where('workspace_id', $scope->workspaceId)->whereIn('id', $ids)->pluck('vetters', 'id');
        $links = DB::table('curriculum_subject_objectives')->where('workspace_id', $scope->workspaceId)->whereIn('subject_id', $ids)->get();
        $requisites = DB::table('curriculum_subject_requisites')->where('workspace_id', $scope->workspaceId)->whereIn('subject_id', $ids)->where('kind', 'pre')->get();

        $tallies = [];
        foreach ($subjects as $s) {
            $tallies[] = ['id' => $s['id'], 'code' => $s['code'], 'name' => $s['name'], 'counts' => $this->subject($scope, $s['id'])['counts']];
        }

        $this->found = [];
        $placed = $subjects->filter(fn (array $s) => $s['semester'] !== null);

        // K22: the same credits in every semester.
        $perSemester = [];
        foreach ($placed->groupBy('semester') as $semester => $rows) {
            $perSemester[$semester] = $this->credits(collect($rows));
        }
        if (count(array_unique($perSemester)) > 1) {
            ksort($perSemester);
            $this->add('K22', self::NOTE, 'subjects', __('curriculum.check_k22', ['list' => implode(' · ', array_map(fn ($sem, $cr) => __('curriculum.semester_n', ['n' => $sem]).': '.$cr, array_keys($perSemester), $perSemester))]));
        }

        // K23: total credits against the framework's minimum for the qualification.
        $framework = app(ReadFrameworkAction::class)->current()['data'];
        $type = $course->qualification_type;
        $total = $this->credits($placed);
        if ($type === null || ! isset($framework['qualifications'][$type])) {
            $this->add('K23', self::ERROR, 'details', __('curriculum.check_k23_type'));
        } elseif ($total < (int) $framework['qualifications'][$type]['min_credits']) {
            $this->add('K23', self::ERROR, 'subjects', __('curriculum.check_k23', ['total' => $total, 'min' => $framework['qualifications'][$type]['min_credits']]));
        }

        // K24: every subject serves an objective, every objective is served.
        foreach ($subjects as $s) {
            if (! $links->contains('subject_id', $s['id'])) {
                $this->add('K24', self::WARNING, 'details', __('curriculum.check_k24_subject', ['subject' => $this->label($s)]), null, $s['id']);
            }
        }
        foreach ($record['objectives'] as $i => $o) {
            if (! $links->contains('objective_id', $o['id'])) {
                $this->add('K24', self::WARNING, 'objectives', __('curriculum.check_k24_objective', ['n' => $i + 1]));
            }
        }

        // K25: two named vetting experts.
        foreach ($subjects as $s) {
            $named = collect((array) json_decode((string) ($vetters[$s['id']] ?? '[]'), true))->filter(fn ($v) => trim((string) ($v['name'] ?? '')) !== '')->count();
            if ($named < 2) {
                $this->add('K25', self::WARNING, 'details', __('curriculum.check_k25', ['subject' => $this->label($s)]), null, $s['id']);
            }
        }

        // K26: a pre-requisite is in this course's structure, in an earlier semester.
        $byId = $subjects->keyBy('id');
        foreach ($requisites as $r) {
            $subject = $byId->get((int) $r->subject_id);
            $required = $byId->get((int) $r->required_subject_id);
            if ($subject === null) {
                continue;
            }
            if ($required === null || $required['semester'] === null) {
                $this->add('K26', self::ERROR, 'details', __('curriculum.check_k26_missing', ['subject' => $this->label($subject)]), null, $subject['id']);
            } elseif ($subject['semester'] !== null && $required['semester'] >= $subject['semester']) {
                $this->add('K26', self::ERROR, 'details', __('curriculum.check_k26_order', ['subject' => $this->label($subject), 'required' => $this->label($required)]), null, $subject['id']);
            }
        }

        // K27: no code twice; no placeholder code from the committee stage on.
        foreach ($subjects->filter(fn ($s) => filled($s['code']))->groupBy(fn ($s) => mb_strtoupper(trim((string) $s['code']))) as $code => $same) {
            if (count($same) > 1) {
                $this->add('K27', self::WARNING, 'subjects', __('curriculum.check_k27_twice', ['code' => $code]));
            }
        }
        if (in_array($course->stage, [CourseStage::Coc, CourseStage::Mqa, CourseStage::Accredited], true)) {
            foreach ($subjects as $s) {
                if ($this->placeholder($s['code'])) {
                    $this->add('K27', self::WARNING, 'details', __('curriculum.check_k27_placeholder', ['subject' => $this->label($s)]), null, $s['id']);
                }
            }
        }

        return $this->result() + ['subjects' => $tallies];
    }

    /** @param array<string, mixed> $record */
    private function hours(array $record, array $limits, ?int $level): void
    {
        $s = $record['subject'];
        $weeks = collect($record['weeks']);

        if ((int) $s['learning_hours'] !== (int) $s['credits'] * 10) {
            $this->add('K01', self::ERROR, 'details', __('curriculum.check_k01', ['hours' => $s['learning_hours'], 'credits' => $s['credits'], 'want' => $s['credits'] * 10]));
        }
        if (! in_array((int) $s['credits'], self::CREDIT_VALUES, true)) {
            $this->add('K02', self::ERROR, 'details', __('curriculum.check_k02', ['credits' => $s['credits'], 'list' => implode(', ', self::CREDIT_VALUES)]));
        }
        $numbers = $weeks->pluck('number')->map(fn ($n) => (int) $n)->all();
        if ($numbers !== range(1, $limits['weeks'])) {
            $this->add('K03', self::ERROR, 'weeks', __('curriculum.check_k03', ['count' => count($numbers), 'want' => $limits['weeks']]));
        }
        $credits = $this->sum($weeks, 'credits');
        if (! $this->same($credits, $s['credits'])) {
            $this->add('K04', self::ERROR, 'weeks', __('curriculum.check_k04_credits', ['got' => $this->show($credits), 'want' => $s['credits']]));
        }
        $learning = $this->sum($weeks, 'learning_hours');
        if (! $this->same($learning, $s['learning_hours'])) {
            $this->add('K04', self::ERROR, 'weeks', __('curriculum.check_k04_hours', ['got' => $this->show($learning), 'want' => $s['learning_hours']]));
        }
        $contact = $this->sum($weeks, 'contact_hours');
        if ($s['contact_hours'] === null) {
            $this->add('K05', self::ERROR, 'details', __('curriculum.check_k05_stated'));
        } elseif (! $this->same($contact, $s['contact_hours'])) {
            $this->add('K05', self::ERROR, 'weeks', __('curriculum.check_k05', ['got' => $this->show($contact), 'want' => $s['contact_hours']]));
        }
        foreach ($weeks as $w) {
            $parts = (float) $w['f2f_hours'] + (float) $w['sync_hours'] + (float) $w['async_hours'] + (float) $w['block_hours'];
            if (($parts > 0 || (float) $w['contact_hours'] > 0) && ! $this->same($parts, $w['contact_hours'])) {
                $this->add('K06', self::ERROR, 'weeks', __('curriculum.check_k06', ['week' => $w['number'], 'parts' => $this->show($parts), 'total' => $this->show((float) $w['contact_hours'])]), (int) $w['number']);
            }
        }
        if ($level !== null) {
            $stated = $s['contact_hours'] ?? $contact;
            $share = $level <= 3 ? 2 : 3;
            if ((float) $stated + self::EPSILON < (float) $s['learning_hours'] / $share) {
                $this->add('K07', self::WARNING, 'details', __('curriculum.check_k07', ['contact' => $this->show((float) $stated), 'want' => $this->show((float) $s['learning_hours'] / $share), 'level' => $level, 'share' => $share === 2 ? __('curriculum.share_half') : __('curriculum.share_third')]));
            }
        }
    }

    /** @param array<string, mixed> $record */
    private function outcomes(array $record, array $limits): void
    {
        $outcomes = collect($record['outcomes']);
        $count = $outcomes->count();
        if ($count < $limits['outcomes_min'] || $count > $limits['outcomes_max']) {
            $this->add('K08', self::ERROR, 'outcomes', __('curriculum.check_k08', ['count' => $count, 'min' => $limits['outcomes_min'], 'max' => $limits['outcomes_max']]));
        }
        $taught = collect($record['weeks'])->pluck('outcome_ids')->flatten()->unique();
        $assessed = collect($record['assessments'])->pluck('outcome_ids')->flatten()->unique();
        foreach ($outcomes as $o) {
            if (! $taught->contains($o['id'])) {
                $this->add('K09', self::WARNING, 'weeks', __('curriculum.check_k09_taught', ['n' => $o['number']]));
            }
            if (! $assessed->contains($o['id'])) {
                $this->add('K09', self::WARNING, 'assessment', __('curriculum.check_k09_assessed', ['n' => $o['number']]));
            }
            if ($o['domains'] === []) {
                $this->add('K11', self::ERROR, 'outcomes', __('curriculum.check_k11', ['n' => $o['number']]));
            }
        }
    }

    /** @param array<string, mixed> $record */
    private function weeks(array $record, array $limits): void
    {
        $weeks = collect($record['weeks']);
        $outcomes = count($record['outcomes']);
        foreach ($weeks as $w) {
            $n = (int) $w['number'];
            if ($w['outcome_ids'] === []) {
                $this->add('K10', self::WARNING, 'weeks', __('curriculum.check_k10_none', ['week' => $n]), $n);
            }
            $missing = [];
            foreach (['topic' => filled($w['topic']), 'subtopic' => array_filter($w['subtopics'], 'filled') !== [], 'objective' => array_filter($w['objectives'], 'filled') !== [], 'reading' => collect($w['readings'])->contains(fn ($r) => filled($r['text'])), 'pedagogy' => filled($w['pedagogy'])] as $part => $present) {
                if (! $present) {
                    $missing[] = __('curriculum.part_'.$part);
                }
            }
            if ($missing !== []) {
                $this->add('K12', self::ERROR, 'weeks', __('curriculum.check_k12', ['week' => $n, 'list' => implode(', ', $missing)]), $n);
            }
            if (count($w['subtopics']) > $limits['subtopics_max']) {
                $this->add('K13', self::WARNING, 'weeks', __('curriculum.check_k13_subtopics', ['week' => $n, 'count' => count($w['subtopics']), 'max' => $limits['subtopics_max']]), $n);
            }
            if (count($w['objectives']) > $limits['objectives_max']) {
                $this->add('K13', self::WARNING, 'weeks', __('curriculum.check_k13_objectives', ['week' => $n, 'count' => count($w['objectives']), 'max' => $limits['objectives_max']]), $n);
            }
        }
        if ($outcomes > 1 && $weeks->isNotEmpty() && $weeks->every(fn ($w) => count(array_unique($w['outcome_ids'])) >= $outcomes)) {
            $this->add('K10', self::WARNING, 'weeks', __('curriculum.check_k10_all'));
        }
        $last = $weeks->last();
        if ($limits['last_week_review'] && $last !== null && ! $last['is_review'] && array_filter($last['subtopics'], 'filled') !== []) {
            $this->add('K14', self::NOTE, 'weeks', __('curriculum.check_k14', ['week' => $last['number'], 'count' => count(array_filter($last['subtopics'], 'filled'))]), (int) $last['number']);
        }
    }

    /** @param array<string, mixed> $record */
    private function assessments(array $record): void
    {
        $tasks = collect($record['assessments']);
        $total = $this->sum($tasks, 'weight');
        if (! $this->same($total, 100)) {
            $this->add('K15', self::ERROR, 'assessment', __('curriculum.check_k15', ['total' => $this->show($total)]));
        }
        foreach ($tasks as $i => $a) {
            $missing = [];
            foreach (['outcomes' => $a['outcome_ids'] !== [], 'length' => filled($a['length']), 'weight' => (float) $a['weight'] > 0, 'due' => filled($a['due']), 'aided' => filled($a['aided']), 'details' => filled($a['details'])] as $part => $present) {
                if (! $present) {
                    $missing[] = __('curriculum.part_'.$part);
                }
            }
            if ($missing !== []) {
                $this->add('K16', self::ERROR, 'assessment', __('curriculum.check_k16', ['task' => $a['task'] ?: $i + 1, 'list' => implode(', ', $missing)]));
            }
        }
        if ($tasks->pluck('type')->filter()->map(fn ($t) => mb_strtolower(trim((string) $t)))->unique()->count() < 2) {
            $this->add('K17', self::WARNING, 'assessment', __('curriculum.check_k17'));
        }
    }

    /** @param array<string, mixed> $record */
    private function texts(array $record, array $limits): void
    {
        $texts = collect($record['texts']);
        $core = $texts->where('kind', 'core')->count();
        if ($core < $limits['core_texts_min'] || $core > $limits['core_texts_max']) {
            $this->add('K18', self::WARNING, 'texts', __('curriculum.check_k18_core', ['count' => $core, 'min' => $limits['core_texts_min'], 'max' => $limits['core_texts_max']]));
        }
        $supplementary = $texts->where('kind', 'supplementary')->count();
        if ($supplementary > $limits['supplementary_max']) {
            $this->add('K18', self::WARNING, 'texts', __('curriculum.check_k18_supplementary', ['count' => $supplementary, 'max' => $limits['supplementary_max']]));
        }
        if ($limits['dhivehi_text'] && ! $texts->contains(fn ($t) => preg_match('/\p{Thaana}/u', (string) $t['title'].' '.(string) $t['author']))) {
            $this->add('K18', self::WARNING, 'texts', __('curriculum.check_k18_dhivehi'));
        }
        $oldest = (int) now()->year - $limits['text_age_years'];
        foreach ($texts as $t) {
            if (blank($t['author']) || blank($t['title']) || blank($t['year'])) {
                $this->add('K19', self::WARNING, 'texts', __('curriculum.check_k19_missing', ['title' => $t['title'] ?: '—']));
            } elseif ((int) $t['year'] < $oldest && blank($t['edition_note'])) {
                $this->add('K19', self::WARNING, 'texts', __('curriculum.check_k19_old', ['title' => $t['title'], 'year' => $t['year'], 'years' => $limits['text_age_years']]));
            }
        }
    }

    /** @param array<string, ?string> $clauses */
    private function clauses(array $clauses): void
    {
        $lines = array_filter(array_map('trim', preg_split('/\R/', (string) ($clauses['pass_rule'] ?? '')) ?: []), 'filled');
        if (count($lines) < 3) {
            $this->add('K20', self::ERROR, 'clauses', __('curriculum.check_k20_pass', ['count' => count($lines)]));
        }
        foreach (['late', 'honesty'] as $key) {
            if (blank($clauses[$key] ?? null)) {
                $this->add('K20', self::ERROR, 'clauses', __('curriculum.check_k20_clause', ['clause' => __('curriculum.clause_'.$key)]));
            }
        }
    }

    /**
     * K21: a CoC outline says *subject*, never *module*; the MQA fields say
     * *module*, never *subject*.
     *
     * @param  array<string, mixed>  $record
     */
    private function wording(array $record, bool $mqa): void
    {
        $s = $record['subject'];
        $coc = [$s['name'], $s['synopsis'], $s['lecturer_requirement']];
        foreach ($record['outcomes'] as $o) {
            $coc[] = $o['text'];
        }
        foreach ($record['weeks'] as $w) {
            array_push($coc, $w['topic'], ...$w['subtopics'], ...$w['objectives']);
        }
        foreach ($record['assessments'] as $a) {
            array_push($coc, $a['task'], $a['details']);
        }
        if (preg_match('/\bmodules?\b/iu', implode("\n", array_map('strval', array_filter($coc))))) {
            $this->add('K21', self::WARNING, 'details', __('curriculum.check_k21_module'));
        }
        if ($mqa && preg_match('/\bsubjects?\b/iu', implode("\n", array_map('strval', array_filter((array) $s['mqa']))))) {
            $this->add('K21', self::WARNING, 'details', __('curriculum.check_k21_subject'));
        }
    }

    private function level(CurriculumCourse $course): ?int
    {
        if ($course->mnqf_level !== null) {
            return (int) $course->mnqf_level;
        }
        $q = app(ReadFrameworkAction::class)->current()['data']['qualifications'][$course->qualification_type ?? ''] ?? null;

        return $q === null ? null : (int) $q['level'];
    }

    /**
     * A semester's or a course's credits: every core subject, and one
     * subject's worth from each elective group (a student takes one).
     */
    private function credits(\Illuminate\Support\Collection $rows): int
    {
        $core = $rows->where('kind', 'core')->sum('credits');
        $electives = $rows->where('kind', 'elective')->groupBy(fn ($r) => (string) $r['elective_group'])->sum(fn ($group) => (int) collect($group)->max('credits'));

        return (int) ($core + $electives);
    }

    private function placeholder(?string $code): bool
    {
        $code = trim((string) $code);

        return $code === '' || (bool) preg_match('/^(x+\d*|\w*xxx\w*|tb[acd]|\?+|0+)$/i', $code);
    }

    /** @param array{code: ?string, name: string} $s */
    private function label(array $s): string
    {
        return filled($s['code']) ? $s['code'].' '.$s['name'] : $s['name'];
    }

    private function sum(\Illuminate\Support\Collection $rows, string $key): float
    {
        return round((float) $rows->sum(fn ($r) => (float) ($r[$key] ?? 0)), 2);
    }

    private function same(float|int|string|null $a, float|int|string|null $b): bool
    {
        return abs((float) $a - (float) $b) < self::EPSILON;
    }

    private function show(float $n): string
    {
        return rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.');
    }

    private function add(string $id, string $severity, string $tab, string $message, ?int $week = null, ?int $subjectId = null): void
    {
        $this->found[] = ['id' => $id, 'severity' => $severity, 'tab' => $tab, 'week' => $week, 'subject_id' => $subjectId, 'message' => $message];
    }

    /** @return array{findings: list<array<string, mixed>>, counts: array{error: int, warning: int, note: int}} */
    private function result(): array
    {
        $order = [self::ERROR => 0, self::WARNING => 1, self::NOTE => 2];
        $found = $this->found;
        usort($found, fn ($a, $b) => [$order[$a['severity']], $a['id']] <=> [$order[$b['severity']], $b['id']]);
        $counts = [self::ERROR => 0, self::WARNING => 0, self::NOTE => 0];
        foreach ($found as $f) {
            $counts[$f['severity']]++;
        }

        return ['findings' => $found, 'counts' => $counts];
    }
}
