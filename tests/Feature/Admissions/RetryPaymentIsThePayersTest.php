<?php

use App\Domains\Finance\Models\Payment;
use App\Domains\Finance\Services\Payment\PaymentInitiationResult;
use App\Domains\Finance\Services\Payment\PaymentService;
use App\Domains\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * KNOWN_ISSUES #43: `/courses/register/payment/retry?ref=…` restarted the
 * payment the reference named for whoever was signed in. It is now found
 * only when it is theirs, or the one their own session started.
 */
function retryPaymentFor(int $userId, string $reference): Payment
{
    return Payment::create([
        'user_id' => $userId,
        'amount' => 80,
        'currency' => 'MVR',
        'status' => 'failed',
        'provider' => 'bml',
        'merchant_reference' => $reference,
    ]);
}

beforeEach(function () {
    $this->asked = 0;
    $service = Mockery::mock(PaymentService::class);
    $service->shouldReceive('initiatePayment')->andReturnUsing(function () {
        $this->asked++;

        return new PaymentInitiationResult(true, 'https://bank.example/pay');
    });
    $this->app->instance(PaymentService::class, $service);
});

it('restarts the payer\'s own payment', function () {
    $payer = User::factory()->create();
    retryPaymentFor($payer->id, 'AKURU-RETRY-MINE');

    $this->withoutLocalizationMiddleware()->actingAs($payer)
        ->get(route('courses.register.payment.retry', ['ref' => 'AKURU-RETRY-MINE']))
        ->assertRedirect('https://bank.example/pay')
        ->assertSessionHas('pending_payment_ref', 'AKURU-RETRY-MINE');
    expect($this->asked)->toBe(1);
});

it('does not restart another person\'s payment, and says only that none was found', function () {
    $payer = User::factory()->create();
    retryPaymentFor($payer->id, 'AKURU-RETRY-THEIRS');

    $this->withoutLocalizationMiddleware()->actingAs(User::factory()->create())
        ->get(route('courses.register.payment.retry', ['ref' => 'AKURU-RETRY-THEIRS']))
        ->assertRedirect(route('public.courses.index'))
        ->assertSessionHas('error', __('register.error_payment_missing'))
        ->assertSessionMissing('pending_payment_ref');
    expect($this->asked)->toBe(0);
});

it('restarts a payment under another account only in the session that started it', function () {
    retryPaymentFor(User::factory()->create()->id, 'AKURU-RETRY-STARTED');
    $user = User::factory()->create();

    $this->withoutLocalizationMiddleware()->actingAs($user)
        ->withSession(['pending_payment_ref' => 'AKURU-RETRY-OTHER'])
        ->get(route('courses.register.payment.retry', ['ref' => 'AKURU-RETRY-STARTED']))
        ->assertRedirect(route('public.courses.index'));
    expect($this->asked)->toBe(0);

    $this->withoutLocalizationMiddleware()->actingAs($user)
        ->withSession(['pending_payment_ref' => 'AKURU-RETRY-STARTED'])
        ->get(route('courses.register.payment.retry', ['ref' => 'AKURU-RETRY-STARTED']))
        ->assertRedirect('https://bank.example/pay');
    expect($this->asked)->toBe(1);
});

it('treats a malformed reference as no reference', function () {
    $this->withoutLocalizationMiddleware()->actingAs(User::factory()->create())
        ->get('/courses/register/payment/retry?ref[]=x')
        ->assertRedirect(route('public.courses.index'))
        ->assertSessionHas('error', __('register.error_payment_missing'));
});
