<?php

namespace App\Domains\Academics\Actions;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\ClassRoom;

/**
 * Every class and every academic year as id and name, for other domains'
 * pickers (NEXT_WORK_PLAN H7b).
 */
class ListClassAndYearOptionsAction
{
    /** @return list<array{id: int, name: string}> */
    public function classes(): array
    {
        return ClassRoom::orderBy('name')->get()
            ->map(fn (ClassRoom $row): array => ['id' => (int) $row->id, 'name' => (string) $row->name])
            ->values()
            ->all();
    }

    /** @return list<array{id: int, name: string}> */
    public function years(): array
    {
        return AcademicYear::orderByDesc('start_date')->get()
            ->map(fn (AcademicYear $row): array => ['id' => (int) $row->id, 'name' => (string) $row->name])
            ->values()
            ->all();
    }
}
