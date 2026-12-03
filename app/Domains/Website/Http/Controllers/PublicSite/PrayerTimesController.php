<?php

namespace App\Domains\Website\Http\Controllers\PublicSite;

use App\Domains\PrayerTimes\Actions\HonorPrayerUnsubscribeKeywordAction;
use App\Domains\PrayerTimes\Actions\ResolvePublicPrayerTimesAction;
use App\Domains\PrayerTimes\Contracts\PrayerTimeProviderInterface;
use App\Domains\Settings\Actions\GetSettingAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PrayerTimesController extends Controller
{
    public function index(Request $request)
    {
        abort_unless((bool) app(GetSettingAction::class)->execute('prayer.public_page_enabled', true), 404);

        $payload = $this->resolve($request);

        return view('public.prayer-times.index', $payload);
    }

    public function json(Request $request): Response
    {
        abort_unless((bool) app(GetSettingAction::class)->execute('prayer.public_page_enabled', true), 404);

        $payload = $this->resolve($request);
        $times = $payload['times'];

        return response()->json([
            'available' => $times['available'] ?? false,
            'island' => $payload['selected'],
            'date' => $payload['date'],
            'hijri' => $payload['hijri'],
            'times' => $times['times'] ?? [],
            'error' => $times['error'] ?? null,
        ]);
    }

    public function islands(): Response
    {
        abort_unless((bool) app(GetSettingAction::class)->execute('prayer.public_page_enabled', true), 404);

        $islands = app(PrayerTimeProviderInterface::class)
            ->listIslands(true)
            ->map(fn ($island) => $island->toArray())
            ->values();

        return response()->json(['islands' => $islands]);
    }

    public function smsOptOut(Request $request): Response
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
            'keyword' => ['required', 'string', 'max:64'],
        ]);

        app(HonorPrayerUnsubscribeKeywordAction::class)->execute($data['phone'], $data['keyword']);

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function resolve(Request $request): array
    {
        return app(ResolvePublicPrayerTimesAction::class)->execute($request->query());
    }
}
