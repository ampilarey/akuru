<?php

namespace App\Domains\Academics\Http\Controllers;

use App\Domains\Academics\Actions\ComposeTimetableBuilderAction;
use App\Domains\Academics\Actions\CopyTimetableEntriesAction;
use App\Domains\Academics\Actions\PreviewTimetableConflictsAction;
use App\Domains\Academics\Actions\SaveTimetableEntryAction;
use App\Domains\Academics\Exceptions\TimetableConflictException;
use App\Domains\Academics\Models\Timetable;
use App\Http\Controllers\Controller;
use App\Support\Csv;
use App\Support\Inertia\Phrases;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TimetableBuilderController extends Controller
{
    private const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('manage_timetables'), 403);

        return Inertia::render('Academics/Timetable/Builder', app(ComposeTimetableBuilderAction::class)->execute(
            $request->integer('academic_year_id'),
            $request->string('view')->toString() ?: 'class',
            $request->integer('class_id'),
            $request->integer('teacher_id') ?: null,
            $request->integer('room_id') ?: null,
            self::DAYS,
        ) + [
            'canOverride' => (bool) $request->user()?->can('timetables.allow_conflict'),
            't' => Phrases::once('academics'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->persist($request);
    }

    public function update(Request $request, Timetable $timetable): RedirectResponse
    {
        return $this->persist($request, $timetable);
    }

    public function destroy(Request $request, Timetable $timetable): RedirectResponse
    {
        abort_unless($request->user()?->can('manage_timetables'), 403);

        $timetable->delete();

        return redirect()
            ->route('academics.timetable.index', $request->only(['academic_year_id', 'view', 'class_id', 'teacher_id', 'room_id']))
            ->with('success', __('academics.flash_slot_removed'));
    }

    public function preview(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('manage_timetables'), 403);

        $data = $request->validate([
            'id' => ['nullable', 'integer'],
            'class_id' => ['required', 'integer'],
            'teacher_id' => ['required', 'integer'],
            'academic_year_id' => ['required', 'integer'],
            'day_of_week' => ['required', 'string'],
            'period_id' => ['nullable', 'integer'],
            'start_time' => ['nullable', 'string'],
            'end_time' => ['nullable', 'string'],
            'room_id' => ['nullable', 'integer'],
            'term_id' => ['nullable', 'integer'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date'],
        ]);

        return response()->json([
            'conflicts' => app(PreviewTimetableConflictsAction::class)->execute($data),
        ]);
    }

    public function copyFromClass(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('manage_timetables'), 403);

        $data = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'source_class_id' => ['required', 'integer', 'exists:classes,id'],
            'target_class_id' => ['required', 'integer', 'exists:classes,id'],
        ]);

        $result = app(CopyTimetableEntriesAction::class)->fromClass(
            (int) $data['source_class_id'],
            (int) $data['target_class_id'],
            (int) $data['academic_year_id'],
        );

        return redirect()
            ->route('academics.timetable.index', [
                'academic_year_id' => $data['academic_year_id'],
                'class_id' => $data['target_class_id'],
                'view' => 'class',
            ])
            ->with('success', __('academics.flash_copied_from_class', $result));
    }

    public function copyWeek(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('manage_timetables'), 403);

        $data = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'week_start' => ['nullable', 'date'],
        ]);

        $result = app(CopyTimetableEntriesAction::class)->shiftWeek(
            (int) $data['class_id'],
            (int) $data['academic_year_id'],
            $data['week_start'] ?? null,
        );

        return redirect()
            ->route('academics.timetable.index', [
                'academic_year_id' => $data['academic_year_id'],
                'class_id' => $data['class_id'],
                'view' => 'class',
            ])
            ->with('success', __('academics.flash_copied_week', $result));
    }

    public function export(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->can('manage_timetables'), 403);

        $yearId = $request->integer('academic_year_id');
        $rows = Timetable::query()
            ->when($yearId, fn ($query) => $query->where('academic_year_id', $yearId))
            ->orderBy('day_of_week')
            ->get();

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            Csv::put($handle, ['id', 'day', 'period_id', 'start', 'end', 'class_id', 'subject_id', 'teacher_id', 'room_id']);

            foreach ($rows as $row) {
                Csv::put($handle, [
                    $row->id,
                    $row->day_of_week,
                    $row->period_id,
                    $row->start_time?->format('H:i'),
                    $row->end_time?->format('H:i'),
                    $row->class_id,
                    $row->subject_id,
                    $row->teacher_id,
                    $row->room_id,
                ]);
            }

            fclose($handle);
        }, 'timetable.csv', ['Content-Type' => 'text/csv']);
    }

    private function persist(Request $request, ?Timetable $entry = null): RedirectResponse
    {
        abort_unless($request->user()?->can('manage_timetables'), 403);

        $data = $request->validate($this->entryRules());

        try {
            app(SaveTimetableEntryAction::class)->execute(
                $data,
                $entry,
                (bool) $request->user()?->can('timetables.allow_conflict'),
                $request->user()?->id,
            );
        } catch (TimetableConflictException $exception) {
            throw ValidationException::withMessages([
                'conflicts' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('academics.timetable.index', [
                'academic_year_id' => $data['academic_year_id'],
                'class_id' => $data['class_id'],
                'view' => 'class',
            ])
            ->with('success', __($entry ? 'academics.flash_slot_updated' : 'academics.flash_slot_added'));
    }

    /**
     * What a saved slot may carry.
     *
     * @return array<string, mixed>
     */
    private function entryRules(): array
    {
        return [
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['required', 'integer', 'exists:teachers,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_id' => ['nullable', 'integer', 'exists:terms,id'],
            'period_id' => ['nullable', 'integer', 'exists:periods,id'],
            'start_time' => ['nullable', 'string'],
            'end_time' => ['nullable', 'string'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'day_of_week' => ['required', Rule::in(self::DAYS)],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date'],
            'allow_conflict' => ['sometimes', 'boolean'],
            'conflict_reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
