<?php

namespace App\Domains\Portal\Contracts;

/**
 * What the supervisor's dashboard counts of today's Qur'an progress. Portal
 * owns the question; the Hifz module answers it (its provider binds an
 * implementation), so Portal names nothing of Hifz (PHASE_0 rule 5,
 * NEXT_WORK_PLAN H5). Without Hifz the count is 0.
 */
interface QuranProgressCounter
{
    public function recordedToday(): int;
}
