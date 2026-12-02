<?php

namespace App\Domains\Curriculum\Support;

/**
 * The office's prices for other institutions (S10). Charging is in force
 * only with the switch on *and* a course-year price set: until then nothing
 * is charged and nothing is locked. A workspace the office opened is
 * Akuru's own (`settings.billing = exempt`, the default); one opened by
 * public sign-up pays (`paying`).
 */
final class Billing
{
    public static function charging(): bool
    {
        return (bool) config('curriculum.billing.enabled', false) && self::courseYearPrice() > 0;
    }

    public static function courseYearPrice(): float
    {
        return (float) config('curriculum.billing.price_course_year', 0);
    }

    public static function allowance(): int
    {
        return (int) config('curriculum.billing.allowance_tokens', 0);
    }

    public static function topupPrice(): float
    {
        return (float) config('curriculum.billing.topup_price', 0);
    }

    public static function topupTokens(): int
    {
        return (int) config('curriculum.billing.topup_tokens', 0);
    }

    public static function currency(): string
    {
        return (string) config('curriculum.billing.currency', 'MVR');
    }

    public static function signupOn(): bool
    {
        return (bool) config('curriculum.billing.signup_enabled', false);
    }

    /** @param array<string, mixed> $settings a workspace's settings */
    public static function paying(array $settings): bool
    {
        return ($settings['billing'] ?? 'exempt') === 'paying';
    }
}
