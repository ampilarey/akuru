<?php

namespace App\Domains\Portal\Providers;

use App\Domains\Portal\Contracts\QuranProgressCounter;
use Illuminate\Support\ServiceProvider;

class PortalServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Hifz binds the real count; without it the dashboard shows 0.
        $this->app->bindIf(QuranProgressCounter::class, fn () => new class implements QuranProgressCounter
        {
            public function recordedToday(): int
            {
                return 0;
            }
        });
    }

    public function boot(): void
    {
        //
    }
}
