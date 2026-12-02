<?php

namespace App\Domains\Curriculum\Listeners;

use App\Domains\Curriculum\Actions\GrantEntitlementAction;
use App\Domains\Curriculum\Models\CurriculumEntitlement;
use App\Domains\Finance\Events\PaymentConfirmed;

/**
 * A card purchase of a course-year or a top-up becomes paid here, and only
 * here: on Finance's PaymentConfirmed, fired from the bank's verified
 * webhook — never the return address (rule 12, ADR-053).
 */
class GrantEntitlementOnPaymentConfirmed
{
    public function handle(PaymentConfirmed $event): void
    {
        $payment = $event->payment;
        if ($payment->getRawOriginal('payable_type') !== 'curriculum_entitlement' || $payment->payable_id === null) {
            return;
        }
        $entitlement = CurriculumEntitlement::query()->whereKey($payment->payable_id)->where('payment_id', $payment->id)->first();
        if ($entitlement !== null && in_array($entitlement->status, ['pending', 'failed'], true)) {
            app(GrantEntitlementAction::class)->execute($entitlement);
        }
    }
}
