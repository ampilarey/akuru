<?php

use App\Domains\Hifz\Actions\CountQuranProgressTodayAction;
use App\Domains\Hifz\Models\QuranProgress;
use App\Domains\People\Models\Student;
use App\Domains\Portal\Contracts\QuranProgressCounter;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * NEXT_WORK_PLAN H5: nothing outside Hifz names Hifz. The dashboard's count
 * of today's Qur'an progress comes through a Portal contract Hifz answers,
 * and a pupil's progress page reads Hifz's own query — pinned here.
 */
uses(RefreshDatabase::class);

function h5Student(string $first): Student
{
    return Student::query()->create(['first_name' => $first, 'last_name' => 'Pupil', 'date_of_birth' => now()->subYears(12)->toDateString(), 'gender' => 'male']);
}

function h5Progress(Student $student, string $surah, ?string $createdAt = null): QuranProgress
{
    $row = QuranProgress::query()->create(['student_id' => $student->id, 'teacher_id' => makeTeacherRow()->id, 'surah_name' => $surah, 'surah_name_arabic' => 'الفاتحة', 'surah_number' => 1, 'from_ayah' => 1, 'to_ayah' => 7, 'type' => 'memorization', 'status' => 'in_progress']);
    if ($createdAt) {
        QuranProgress::query()->whereKey($row->id)->update(['created_at' => $createdAt]);
    }

    return $row;
}

it('counts today\'s Qur\'an progress for the dashboard through the contract Hifz answers', function () {
    $a = h5Student('Ahmed');
    h5Progress($a, 'Al-Fatiha');
    h5Progress($a, 'Al-Baqara');
    h5Progress($a, 'Al-Imran', now()->subDay()->toDateTimeString());

    expect(app(QuranProgressCounter::class))->toBeInstanceOf(CountQuranProgressTodayAction::class)
        ->and(app(QuranProgressCounter::class)->recordedToday())->toBe(2);
});

it('shows a pupil\'s progress page with that pupil\'s records only', function () {
    $a = h5Student('Ahmed');
    $b = h5Student('Bilal');
    h5Progress($a, 'Surah-of-Ahmed');
    h5Progress($b, 'Surah-of-Bilal');

    $this->withoutLocalizationMiddleware()->actingAs(actingSystemAdmin())->get("/students/{$a->id}/quran-progress")
        ->assertOk()->assertSee('Surah-of-Ahmed')->assertDontSee('Surah-of-Bilal');
});
