<?php

namespace App\Domains\Hifz\Actions;

use App\Domains\Hifz\Models\QuranProgress;
use App\Domains\Portal\Contracts\QuranProgressCounter;

/** Hifz's answer to the dashboard's count of Qur'an progress recorded today (NEXT_WORK_PLAN H5; the same query the dashboard ran). */
class CountQuranProgressTodayAction implements QuranProgressCounter
{
    public function recordedToday(): int
    {
        return QuranProgress::whereDate('created_at', today())->count();
    }
}
