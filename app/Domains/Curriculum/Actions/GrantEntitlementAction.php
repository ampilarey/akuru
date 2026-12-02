<?php

namespace App\Domains\Curriculum\Actions;

use App\Domains\Curriculum\Models\CurriculumEntitlement;

/**
 * A purchase becomes paid (S10, ADR-053): a course-year runs a year from
 * today; a top-up's tokens do not expire. Called by the wallet path in the
 * same transaction as the debit, or by the listener on the bank's verified
 * webhook — never from the return address. Paying twice is paying once.
 */
class GrantEntitlementAction
{
    public function execute(CurriculumEntitlement $entitlement): void
    {
        if ($entitlement->status === 'paid') {
            return;
        }
        $entitlement->update([
            'status' => 'paid', 'paid_at' => now(),
            'starts_on' => now()->toDateString(),
            'ends_on' => $entitlement->kind === 'course_year' ? now()->addYear()->subDay()->toDateString() : null,
        ]);
    }
}
