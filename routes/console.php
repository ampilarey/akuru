<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Reconcile pending BML payments every 10 minutes (webhook is primary; this is fallback)
Schedule::command('payments:reconcile', ['--older-than' => 5, '--not-updated-in' => 2])->everyTenMinutes();

// Prune expired OTPs and stale draft/pending enrollments once per hour
Schedule::command('akuru:prune-expired')->hourly();

// BOOKSHOP_PLAN B2: unpaid checkouts let their reserved stock go.
Schedule::command('bookshop:expire-checkouts')->everyTenMinutes();
// BOOKSHOP_PLAN B6: earnings mature after the return window; Akuru's
// commission tax invoices go out on the first of the month.
Schedule::command('bookshop:mature-earnings')->dailyAt('03:10')->timezone('Indian/Maldives');
// STATUS §5lm: rewards for orders past their return window (nothing while the office has them off).
Schedule::command('bookshop:award-rewards')->dailyAt('03:15')->timezone('Indian/Maldives');
Schedule::command('bookshop:issue-commission-invoices')->monthlyOn(1, '03:20')->timezone('Indian/Maldives');
// BOOKSHOP_PLAN B9c: one reminder for a signed-in customer's cart left for a day.
Schedule::command('bookshop:remind-abandoned-carts')->hourly();
// NAME_TAGS_PLAN §7.2 (D13): print drafts nobody ordered in 30 days go, with their proof files.
Schedule::command('print:prune-drafts')->dailyAt('03:25')->timezone('Indian/Maldives');
// COMMERCE_PARITY_PLAN P8d: buyers and shops told when a pre-order's release date comes.
Schedule::command('bookshop:release-preorders')->dailyAt('07:05')->timezone('Indian/Maldives');
// B11 (LIBRARY_PLAN §41): the continue-reading nudge, once a day, in-app.
// Akuru Curriculum: old uploaded outlines, and documents past a workspace's keeping (NEXT_WORK_PLAN C5).
Schedule::command('curriculum:prune')->dailyAt('03:40')->timezone('Indian/Maldives');
Schedule::command('library:remind-readers')->dailyAt('09:00')->timezone('Indian/Maldives');
// RESEARCH_ARTICLES_PLAN R3b: peer-review reports due in three days, or today.
Schedule::command('library:remind-reviewers')->dailyAt('08:30')->timezone('Indian/Maldives');
// BLOG_PLAN BL7: a student blogger who turned 18 becomes a full writer.
Schedule::command('library:blogs-growing-up')->dailyAt('02:15')->timezone('Indian/Maldives');
// LENDING_AND_USED_BOOKS_PLAN L2: lending reminders — two days before, on the day, every day overdue; to both sides.
Schedule::command('lending:remind')->dailyAt('08:45')->timezone('Indian/Maldives');
// BOOKSHOP_PLAN B9e: the catalogue to the search server, only while one is chosen.
Schedule::command('bookshop:search-sync')->hourly()->when(fn () => config('bookshop.search.driver') === 'meilisearch');

// SPEC "Backups" (BK1, docs/deployment.md): the database and the uploaded
// files, encrypted, every night, here and off-site; 7 daily, 4 weekly, 6 monthly kept.
Schedule::command('akuru:backup')->dailyAt((string) config('backup.at', '03:00'))->timezone('Indian/Maldives')
    ->withoutOverlapping(120)->when(fn () => (bool) config('backup.enabled', true));

// Scheduler heartbeat — used to verify cron is running
Schedule::command('akuru:scheduler-heartbeat')->everyMinute();

Schedule::command('registers:generate-expected')->dailyAt('01:15');
Schedule::command('registers:lock-overdue')->dailyAt('01:30');
Schedule::command('invoices:mark-overdue')->dailyAt('01:45');
Schedule::command('invoices:send-reminders')->dailyAt('02:00');
Schedule::command('invoices:mark-defaulted-plans')->dailyAt('02:15');
Schedule::command('hr:notify-expiring-documents')->dailyAt('02:30');
Schedule::command('daily-content:publish-due')->dailyAt('00:05')->timezone('Indian/Maldives');
Schedule::command('daily-content:deliver')->everyFifteenMinutes()->timezone('Indian/Maldives');
Schedule::command('prayer:run-daily')->everyFifteenMinutes()->timezone('Indian/Maldives');
Schedule::command('prayer:run-change-only')->dailyAt('20:00')->timezone('Indian/Maldives');

// S2 end-of-day nudges — school-local time, after the last lesson but before
// staff leave. Both are once-per-recipient-per-day internally.
Schedule::command('registers:notify-unfilled')->dailyAt('17:00')->timezone('Indian/Maldives');
Schedule::command('school:notify-daily-digest')->dailyAt('17:30')->timezone('Indian/Maldives');

// E22b family digest — 19:00 school-local, when a parent can still act on
// "tomorrow". Later than the staff nudges on purpose: tomorrow's registers and
// homework must be settled before families are told what is coming.
Schedule::command('family:notify-daily-digest')->dailyAt('19:00')->timezone('Indian/Maldives');
