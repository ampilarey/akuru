<?php

namespace App\Domains\Curriculum\Listeners;

use App\Domains\Curriculum\Models\CurriculumEntitlement;
use App\Domains\Finance\Events\PaymentRefunded;

/** A refunded course-year or top-up locks again (S10): its final documents and allowance go with it. */
class RevokeEntitlementOnPaymentRefunded
{
    public function handle(PaymentRefunded $event): void
    {
        $payment = $event->payment;
        if (! $event->fullyRefunded || $payment->getRawOriginal('payable_type') !== 'curriculum_entitlement' || $payment->payable_id === null) {
            return;
        }
        CurriculumEntitlement::query()->whereKey($payment->payable_id)->where('payment_id', $payment->id)
            ->update(['status' => 'refunded', 'refunded_at' => now()]);
    }
}
