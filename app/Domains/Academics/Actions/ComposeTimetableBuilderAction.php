<?php

namespace App\Domains\Academics\Actions;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\ClassRoom;
use App\Domains\Academics\Models\Period;
use App\Domains\Academics\Models\Room;
use App\Domains\Academics\Models\Subject;
use App\Domains\Academics\Models\SubstitutionRequest;
use App\Domains\Academics\Models\TeacherAbsence;
use App\Domains\Academics\Models\Timetable;

/**
 * The timetable builder's page: the year and class it opens on, the entries
 * for the chosen view with what each clashes with, the pickers' options and
 * the open substitutions (NEXT_WORK_PLAN H6c, moved out of
 * `TimetableBuilderController::index` unchanged).
 */
class ComposeTimetableBuilderAction
{
    /**
     * @param  int  $yearId  0 for "the active year"
     * @param  int  $classId  0 for "the year's first class by name"
     * @return array<string, mixed>
     */
    public function execute(int $yearId, string $view, int $classId, ?int $teacherId, ?int $roomId, array $days): array
    {
        $yearId = $yearId ?: (int) AcademicYear::query()
            ->where('status', 'active')
            ->value('id');

        $classId = $classId ?: (int) ClassRoom::query()
            ->when($yearId, fn ($query) => $query->where('academic_year_id', $yearId))
            ->orderBy('name')
            ->value('id');

        return [
            'yearId' => $yearId ?: null,
            'view' => $view,
            'classId' => $classId ?: null,
            'teacherId' => $teacherId,
            'roomId' => $roomId,
            'days' => $days,
            ...$this->options($yearId),
            'entries' => $this->entries($yearId, $view, $classId, $teacherId, $roomId),
            'substitutions' => $this->substitutions($yearId),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function options(int $yearId): array
    {
        return [
            'years' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name', 'status']),
            'classes' => ClassRoom::query()
                ->when($yearId, fn ($query) => $query->where('academic_year_id', $yearId))
                ->orderBy('name')
                ->get(['id', 'name', 'section', 'academic_year_id']),
            'periods' => Period::query()->orderBy('order')->get(['id', 'name', 'start_time', 'end_time', 'is_break', 'order']),
            'subjects' => Subject::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'rooms' => Room::query()->where('active', true)->orderBy('name')->get(['id', 'name', 'name_arabic', 'name_dhivehi', 'type']),
            'teachers' => app(ListActiveTeachersAction::class)->execute(),
        ];
    }

    private function entries(int $yearId, string $view, int $classId, ?int $teacherId, ?int $roomId): mixed
    {
        $preview = app(PreviewTimetableConflictsAction::class);

        return Timetable::query()
            ->where('academic_year_id', $yearId)
            ->where('is_active', true)
            ->when($view === 'class' && $classId, fn ($query) => $query->where('class_id', $classId))
            ->when($view === 'teacher' && $teacherId, fn ($query) => $query->where('teacher_id', $teacherId))
            ->when($view === 'room' && $roomId, fn ($query) => $query->where('room_id', $roomId))
            ->orderBy('day_of_week')
            ->get()
            ->map(fn (Timetable $row) => $this->entryWithConflicts($row, $preview));
    }

    /**
     * An entry as the builder draws it, with what it clashes with — each kind
     * a code the page names.
     *
     * @return array<string, mixed>
     */
    private function entryWithConflicts(Timetable $row, PreviewTimetableConflictsAction $preview): array
    {
        $entry = $this->serializeEntry($row);
        $entry['conflicts'] = $preview->execute($entry);

        return $entry;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeEntry(Timetable $row): array
    {
        return [
            'id' => $row->id,
            'class_id' => $row->class_id,
            'subject_id' => $row->subject_id,
            'teacher_id' => $row->teacher_id,
            'academic_year_id' => $row->academic_year_id,
            'term_id' => $row->term_id,
            'period_id' => $row->period_id,
            'room_id' => $row->room_id,
            'day_of_week' => $row->day_of_week,
            'start_time' => $row->start_time?->format('H:i'),
            'end_time' => $row->end_time?->format('H:i'),
            'valid_from' => $row->valid_from?->toDateString(),
            'valid_until' => $row->valid_until?->toDateString(),
            'room' => $row->room,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function substitutions(?int $yearId): array
    {
        $absentTeacherIds = TeacherAbsence::query()
            ->where('status', 'approved')
            ->pluck('teacher_id');

        if ($absentTeacherIds->isEmpty()) {
            return [];
        }

        $entryIds = Timetable::query()
            ->when($yearId, fn ($query) => $query->where('academic_year_id', $yearId))
            ->whereIn('teacher_id', $absentTeacherIds)
            ->pluck('id');

        return SubstitutionRequest::query()
            ->with('assignment')
            ->whereIn('timetable_entry_id', $entryIds)
            ->whereIn('status', ['open', 'assigned'])
            ->get()
            ->map(fn (SubstitutionRequest $request) => [
                'timetable_id' => $request->timetable_entry_id,
                'absent_teacher_id' => $request->absent_teacher_id,
                'substitute_teacher_id' => $request->assignment?->substitute_teacher_id,
                'date' => $request->date?->toDateString(),
            ])
            ->all();
    }
}
