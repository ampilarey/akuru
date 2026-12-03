<?php

namespace App\Domains\Finance\Actions;

use App\Domains\Finance\Models\Payment;

/**
 * The payment a merchant reference names, if any (NEXT_WORK_PLAN H7e), so
 * other domains need not name Finance's model to look one up.
 */
class FindPaymentByReferenceAction
{
    public function execute(string $reference): ?Payment
    {
        return Payment::where('merchant_reference', $reference)->first();
    }
}
