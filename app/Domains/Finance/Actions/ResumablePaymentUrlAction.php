<?php

namespace App\Domains\Finance\Actions;

use App\Domains\Finance\Models\Payment;

/**
 * The bank's address of a payment the payer can still finish, or null: a
 * payable that would otherwise open a second payment for the same thing
 * (a second press of *Pay by card*) sends the payer back to the first.
 * Only a payment still waiting on the payer counts — not one paid, failed,
 * cancelled, expired, or older than the window.
 */
class ResumablePaymentUrlAction
{
    public function execute(int $paymentId, int $userId, int $withinMinutes = 30): ?string
    {
        $payment = Payment::query()->whereKey($paymentId)->where('user_id', $userId)->where('created_at', '>=', now()->subMinutes($withinMinutes))->first();
        if ($payment === null || ! in_array($payment->status, ['initiated', 'pending', 'pending_redirect'], true)) {
            return null;
        }
        $url = (string) ($payment->payment_url ?? '');

        return $url !== '' && str_starts_with($url, 'https://') ? $url : null;
    }
}
