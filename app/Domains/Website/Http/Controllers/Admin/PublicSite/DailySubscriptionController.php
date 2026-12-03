<?php

namespace App\Domains\Website\Http\Controllers\Admin\PublicSite;

use App\Domains\Website\Actions\ListDailyContentSubscriptionsAction;
use App\Http\Controllers\Controller;
use App\Support\Csv;
use App\Support\Inertia\Phrases;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Daily content subscribers (W24). Inertia since C9 slice 7 (STATUS §5ji),
 * with its strings keyed for Dhivehi and Arabic. `role:super_admin` on the
 * route group and `daily_content.manage` here.
 */
class DailySubscriptionController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('daily_content.manage'), 403);

        return Inertia::render('Website/DailySubscriptions', [
            'metrics' => app(ListDailyContentSubscriptionsAction::class)->metrics(),
            't' => Phrases::once('admin'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {

        abort_unless($request->user()?->can('daily_content.manage'), 403);

        $columns = ['id', 'user_id', 'channel', 'status', 'language', 'content_types', 'send_time', 'email', 'phone', 'unsubscribed_at', 'unsubscribe_reason'];
        $rows = app(ListDailyContentSubscriptionsAction::class)->csvRows();

        return Csv::download('daily-subscriptions.csv', $columns, array_map(fn (array $row) => array_map(fn (string $c) => $row[$c], $columns), $rows));
    }
}
