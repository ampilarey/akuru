<?php

namespace App\Domains\Website\Actions;

use App\Domains\Website\Models\Event;
use App\Domains\Website\Support\ListingInput;

/**
 * The public events page (moved from PublicSite\EventController::index,
 * NEXT_WORK_PLAN H6b; the same queries): published public events filtered
 * and sorted as asked, twelve a page, with the sidebar's featured upcoming
 * three and the types and locations the filters offer.
 *
 * @param  array<string, mixed>  $input  the request's input
 * @return array{events: mixed, featuredEvents: mixed, eventTypes: mixed, locations: mixed}
 */
class ListPublicEventsAction
{
    public function execute(array $input): array
    {
        $in = new ListingInput($input);
        $query = Event::published()->public();

        if ($in->filled('type')) {
            $query->byType($in->get('type'));
        }
        if ($in->filled('location')) {
            $query->byLocation($in->get('location'));
        }
        if ($in->filled('date_from')) {
            $query->where('start_date', '>=', $in->get('date_from'));
        }
        if ($in->filled('date_to')) {
            $query->where('start_date', '<=', $in->get('date_to'));
        }
        if ($in->filled('registration') && in_array($in->get('registration'), ['required', 'optional', 'none'], true)) {
            $query->where('registration_type', $in->get('registration'));
        }
        if ($in->filled('featured')) {
            $query->featured();
        }
        if ($in->filled('search')) {
            $searchTerm = $in->get('search');
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'like', "%{$searchTerm}%")
                    ->orWhere('description', 'like', "%{$searchTerm}%")
                    ->orWhere('location', 'like', "%{$searchTerm}%");
            });
        }

        match ($in->get('sort', 'start_date')) {
            'title' => $query->orderBy('title'),
            'type' => $query->orderBy('type')->orderBy('start_date'),
            'location' => $query->orderBy('location')->orderBy('start_date'),
            'featured' => $query->orderBy('is_featured', 'desc')->orderBy('start_date'),
            default => $query->orderBy('start_date'),
        };

        return [
            'events' => $query->paginate(12)->withQueryString(),
            'featuredEvents' => Event::published()->public()->featured()->upcoming()->take(3)->get(),
            'eventTypes' => Event::published()->public()->select('type')->distinct()->pluck('type')->sort(),
            'locations' => Event::published()->public()->select('location')->distinct()->pluck('location')->sort(),
        ];
    }
}
