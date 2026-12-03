<?php

namespace App\Domains\Website\Actions;

use App\Domains\Website\Models\GalleryAlbum;
use App\Domains\Website\Models\GalleryItem;
use App\Domains\Website\Support\ListingInput;

/**
 * The public gallery's listing and search (moved from
 * PublicSite\GalleryController, NEXT_WORK_PLAN H6b; the same queries).
 */
class ListPublicGalleriesAction
{
    /**
     * Published public albums filtered and sorted as asked, twelve a page,
     * with the sidebars and the types the filter offers.
     *
     * @param  array<string, mixed>  $input
     * @return array{galleries: mixed, featuredAlbums: mixed, recentAlbums: mixed, albumTypes: mixed}
     */
    public function index(array $input): array
    {
        $in = new ListingInput($input);
        $query = GalleryAlbum::published()->public()->with(['items' => fn ($q) => $q->public()->ordered()->limit(4)]);

        if ($in->filled('type')) {
            $query->byType($in->get('type'));
        }
        if ($in->filled('featured')) {
            $query->featured();
        }
        if ($in->filled('search')) {
            $searchTerm = $in->get('search');
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'like', "%{$searchTerm}%")
                    ->orWhere('description', 'like', "%{$searchTerm}%");
            });
        }

        match ($in->get('sort', 'recent')) {
            'title' => $query->orderBy('title'),
            'type' => $query->orderBy('type')->orderBy('title'),
            'featured' => $query->orderBy('is_featured', 'desc')->orderBy('title'),
            'items' => $query->orderBy('item_count', 'desc'),
            default => $query->orderBy('created_at', 'desc'),
        };

        return [
            'galleries' => $query->paginate(12)->withQueryString(),
            ...$this->sidebars(),
            'albumTypes' => GalleryAlbum::published()->public()->select('type')->distinct()->pluck('type')->sort(),
        ];
    }

    /**
     * Albums and items matching a search, with the sidebars.
     *
     * @return array{albums: mixed, items: mixed, featuredAlbums: mixed, recentAlbums: mixed}
     */
    public function search(mixed $query): array
    {
        $albums = GalleryAlbum::published()
            ->public()
            ->where(function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%");
            })
            ->with(['items' => fn ($q) => $q->public()->ordered()->limit(4)])
            ->paginate(12)
            ->withQueryString();

        $items = GalleryItem::public()
            ->where(function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%")
                    ->orWhere('caption', 'like', "%{$query}%");
            })
            ->with('album')
            ->paginate(20)
            ->withQueryString();

        return ['albums' => $albums, 'items' => $items, ...$this->sidebars()];
    }

    /** @return array{featuredAlbums: mixed, recentAlbums: mixed} the six featured and the six newest albums, each with its first item */
    private function sidebars(): array
    {
        return [
            'featuredAlbums' => GalleryAlbum::published()->public()->featured()->with(['items' => fn ($q) => $q->public()->ordered()->limit(1)])->take(6)->get(),
            'recentAlbums' => GalleryAlbum::published()->public()->with(['items' => fn ($q) => $q->public()->ordered()->limit(1)])->orderBy('created_at', 'desc')->take(6)->get(),
        ];
    }
}
