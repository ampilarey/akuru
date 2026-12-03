<?php

namespace App\Domains\Notifications\Actions;

use App\Domains\Notifications\Notifications\OtpEmailNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Email a one-time code to an address (NEXT_WORK_PLAN H7f), so Identity's
 * OTP service asks Notifications rather than naming its notification.
 */
class SendOtpEmailAction
{
    public function execute(string $email, string $code, string $purpose, int $minutes): void
    {
        Notification::route('mail', $email)
            ->notify(new OtpEmailNotification($code, $purpose, $minutes));
    }
}
