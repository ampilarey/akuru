<?php

namespace App\Domains\Website\Http\Controllers\PublicSite;

use App\Domains\Website\Actions\ComposeHomepageAction;
use App\Domains\Website\Actions\ComposeHomepageDailyAction;
use App\Domains\Website\Actions\ComposeHomepageProductsAction;
use App\Domains\Website\Actions\ForgetHomePageCacheAction;
use App\Domains\Website\Models\GalleryAlbum;
use App\Domains\Website\Models\Testimonial;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $locale = app()->getLocale();

        // Cache courses/posts/events/stats for 10 minutes; gallery+testimonials are fetched fresh
        $cached = Cache::remember(ForgetHomePageCacheAction::key($locale), 600, function () use ($locale) {
            return $this->buildHomepageData($locale);
        });

        // These are always fetched fresh so they never appear missing due to stale cache
        $galleryPhotos = GalleryAlbum::with(['items' => fn ($q) => $q->where('file_type', 'image')->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get()
            ->flatMap(fn ($album) => $album->items)
            ->take(12)
            ->values();

        $testimonials = Testimonial::where('is_public', true)
            ->whereNull('course_id')
            ->orderBy('order')
            ->take(8)
            ->get();

        $daily = app(ComposeHomepageDailyAction::class)->execute();
        // The Digital Library's and the Bookstore's newest, for their rows (STATUS §5ki).
        $shelves = app(ComposeHomepageProductsAction::class)->execute($locale);

        return view('public.home', array_merge($cached, compact('galleryPhotos', 'testimonials', 'daily', 'shelves')));
    }

    private function buildHomepageData(string $locale): array
    {
        return app(ComposeHomepageAction::class)->execute($locale);
    }
}
