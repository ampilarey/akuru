<?php

namespace App\Domains\People\Actions;

use App\Domains\People\Models\Student;
use App\Domains\People\Models\Teacher;
use Illuminate\Support\Collection;

/**
 * Student and teacher records, each with its account, for the server-rendered
 * screens of other domains that draw them (NEXT_WORK_PLAN H7b) — so those
 * domains ask People rather than naming its models.
 */
class ListPeopleRecordsAction
{
    public function students(bool $byFirstName = false): Collection
    {
        return Student::with('user')
            ->when($byFirstName, fn ($query) => $query->orderBy('first_name'))
            ->get();
    }

    /**
     * @param  iterable<int>|null  $ids  only these, when given
     */
    public function teachers(?iterable $ids = null, bool $byFirstName = false): Collection
    {
        return Teacher::query()
            ->when($ids !== null, fn ($query) => $query->whereIn('id', $ids))
            ->with('user')
            ->when($byFirstName, fn ($query) => $query->orderBy('first_name'))
            ->get();
    }

    /**
     * Records as id and full name, for pickers.
     *
     * @return list<array{id: int, name: string}>
     */
    public function options(Collection $records): array
    {
        return $records
            ->map(fn (Student|Teacher $row): array => ['id' => (int) $row->id, 'name' => (string) $row->full_name])
            ->values()
            ->all();
    }
}
