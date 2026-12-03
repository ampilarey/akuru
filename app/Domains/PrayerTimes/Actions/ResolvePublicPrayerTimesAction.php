<?php

namespace App\Domains\PrayerTimes\Actions;

use App\Domains\PrayerTimes\Contracts\PrayerTimeProviderInterface;
use App\Support\Services\IslamicCalendarService;
use Carbon\Carbon;

/**
 * The public prayer-times page and its JSON (moved from Website's
 * PublicSite\PrayerTimesController::resolve, NEXT_WORK_PLAN H6b; unchanged):
 * the island asked for, or the one nearest the given position, or the
 * default; the date asked for, or today; its times, the Hijri date and the
 * prayers' names in the page's language.
 *
 * @param  array<string, mixed>  $query  the request's query string
 * @return array<string, mixed>
 */
class ResolvePublicPrayerTimesAction
{
    public function execute(array $query): array
    {
        $provider = app(PrayerTimeProviderInterface::class);
        $islands = $provider->listIslands(true);
        // Same rule as the dashboard and the importer (rule 11).
        $defaultId = (int) (app(ResolveDefaultPrayerIslandAction::class)->execute() ?? 0);

        $islandId = (int) (array_key_exists('island_id', $query) ? $query['island_id'] : $defaultId);
        $lat = $query['lat'] ?? null;
        $lng = $query['lng'] ?? null;
        if ($lat !== null && $lng !== null && is_numeric($lat) && is_numeric($lng)) {
            $nearest = $provider->findNearestIsland((float) $lat, (float) $lng);
            if ($nearest->id > 0) {
                $islandId = $nearest->id;
            }
        }

        $date = ($query['date'] ?? null)
            ? Carbon::parse((string) $query['date'], config('app.timezone'))
            : now()->timezone(config('app.timezone'));

        $dto = $islandId > 0 ? $provider->resolveForIsland($islandId, $date) : null;
        $selected = $islands->first(fn ($island) => $island->id === $islandId);

        return [
            'islands' => $islands,
            'selected' => $selected?->toArray(),
            'date' => $date->toDateString(),
            'times' => $dto?->toArray() ?? ['available' => false, 'times' => [], 'error' => 'No island selected'],
            'hijri' => IslamicCalendarService::gregorianToHijri($date),
            'labels' => [
                'fajr' => __('public.Fajr'),
                'sunrise' => __('public.Sunrise'),
                'dhuhr' => __('public.Dhuhr'),
                'asr' => __('public.Asr'),
                'maghrib' => __('public.Maghrib'),
                'isha' => __('public.Isha'),
            ],
        ];
    }
}
