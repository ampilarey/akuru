<?php

namespace App\Domains\HR\Actions;

use App\Domains\HR\Models\Instructor;
use Illuminate\Support\Collection;

/**
 * Active instructors, for the public About page (NEXT_WORK_PLAN H7c): how
 * many there are, and the first few in their set order.
 */
class ListActiveInstructorsAction
{
    public function count(): int
    {
        return Instructor::where('is_active', true)->count();
    }

    public function first(int $take): Collection
    {
        return Instructor::where('is_active', true)
            ->orderBy('sort_order')
            ->take($take)
            ->get();
    }
}
