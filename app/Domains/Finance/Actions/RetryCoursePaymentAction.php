<?php

namespace App\Domains\Finance\Actions;

use App\Domains\Finance\Models\Payment;
use App\Domains\Finance\Services\Payment\PaymentService;

/**
 * Starting a course registration's payment again (moved out of
 * CourseRegistrationController::retryPayment, NEXT_WORK_PLAN H6a;
 * unchanged): the payment found by its reference (merchant reference or
 * local id), else by id; already confirmed, nothing to do; otherwise asked of
 * the bank again.
 *
 * @return array{state: 'missing'}|array{state: 'confirmed'}|array{state: 'redirect', url: string, reference: string}|array{state: 'failed', error: ?string}
 */
class RetryCoursePaymentAction
{
    public function __construct(private PaymentService $payments) {}

    /**
     * A payment found by its reference is restarted only for its payer, or in
     * the session that started it (`$sessionReference`) — KNOWN_ISSUES #43:
     * the reference alone used to be enough, for anyone signed in.
     */
    public function execute(?string $reference, ?\Closure $fallbackPaymentId = null, ?int $payerId = null, ?string $sessionReference = null): array
    {
        $payment = null;
        if ($reference) {
            $payment = Payment::where('merchant_reference', $reference)->orWhere('local_id', $reference)->first();
            $theirs = $payment !== null && $payerId !== null && (int) $payment->user_id === $payerId;
            $started = $payment !== null && $sessionReference !== null && $sessionReference !== '' && $payment->merchant_reference === $sessionReference;
            if (! $theirs && ! $started) {
                $payment = null;
            }
        }
        if (! $payment && $fallbackPaymentId !== null && ($paymentId = $fallbackPaymentId())) {
            $payment = Payment::find($paymentId);
        }
        if (! $payment) {
            return ['state' => 'missing'];
        }
        if ($payment->isConfirmed()) {
            return ['state' => 'confirmed'];
        }
        $init = $this->payments->initiatePayment($payment, [
            'return_url' => route('payments.bml.return').'?ref='.$payment->merchant_reference,
        ]);
        if ($init->success && $init->redirectUrl) {
            return ['state' => 'redirect', 'url' => $init->redirectUrl, 'reference' => (string) $payment->merchant_reference];
        }

        return ['state' => 'failed', 'error' => $init->error ?? null];
    }
}
