<?php

use App\Domains\Courses\Models\Course;
use App\Domains\Website\Models\DailyContentSubscription;
use App\Domains\Website\Models\FunnelEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * The office's two website CSV exports, pinned for NEXT_WORK_PLAN H6b (their
 * controllers now list columns through Csv::download): the same header and
 * the same cells, in the same order.
 */
uses(RefreshDatabase::class);

function h6bCsv($response): array
{
    return array_map('str_getcsv', array_values(array_filter(explode("\n", $response->streamedContent()), fn ($l) => $l !== '')));
}

it('exports the funnel with its counts, rates and decision per course', function () {
    $course = Course::factory()->create(['title' => 'Pinned Course']);
    foreach (['course_view', 'course_view', 'register_click'] as $name) {
        FunnelEvent::query()->create(['course_id' => $course->id, 'name' => $name, 'source' => 'test']);
    }

    $rows = h6bCsv($this->withoutLocalizationMiddleware()->actingAs(actingSystemAdmin())->get('/admin/public-site/funnel/export')->assertOk());
    expect($rows[0])->toBe(['course_id', 'course_title', 'course_view', 'register_click', 'registration_started', 'payment_completed', 'whatsapp_click', 'syllabus_download', 'view_to_register', 'register_to_started', 'started_to_paid', 'decision'])
        ->and(collect($rows)->firstWhere(0, (string) $course->id))->toHaveCount(12)
        ->and(collect($rows)->firstWhere(0, (string) $course->id)[1])->toBe('Pinned Course')
        ->and(collect($rows)->firstWhere(0, (string) $course->id)[2])->toBe('2')
        ->and(collect($rows)->firstWhere(0, (string) $course->id)[3])->toBe('1');
});

it('exports daily-content subscriptions with every column', function () {
    $user = App\Domains\Identity\Models\User::factory()->create();
    DailyContentSubscription::query()->create(['user_id' => $user->id, 'channel' => 'email', 'content_types' => ['hadith'], 'language' => 'dv', 'send_time' => '06:00', 'status' => 'active', 'unsubscribe_token' => 'tok']);

    $rows = h6bCsv($this->withoutLocalizationMiddleware()->actingAs(actingSystemAdmin(['daily_content.manage']))->get('/admin/public-site/daily-subscriptions/export')->assertOk());
    expect($rows[0])->toBe(['id', 'user_id', 'channel', 'status', 'language', 'content_types', 'send_time', 'email', 'phone', 'unsubscribed_at', 'unsubscribe_reason'])
        ->and($rows)->toHaveCount(2)
        ->and($rows[1])->toHaveCount(11)
        ->and($rows[1][1])->toBe((string) $user->id)->and($rows[1][2])->toBe('email')->and($rows[1][3])->toBe('active')->and($rows[1][4])->toBe('dv');
});
