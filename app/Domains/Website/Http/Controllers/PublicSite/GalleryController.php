<?php

namespace App\Domains\Website\Http\Controllers\PublicSite;

use App\Domains\Website\Actions\ListPublicGalleriesAction;
use App\Domains\Website\Models\GalleryAlbum;
use App\Domains\Website\Models\GalleryItem;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    public function index(Request $request)
    {

        return view('public.gallery.index', app(ListPublicGalleriesAction::class)->index($request->all()));
    }

    public function show(GalleryAlbum $gallery)
    {
        // Ensure album is published and public
        if ($gallery->status !== 'published' || ! $gallery->is_public) {
            abort(404);
        }

        // Load items with pagination
        $items = $gallery->publicItems()
            ->ordered()
            ->paginate(20)
            ->withQueryString();

        // Get featured items for sidebar
        $featuredItems = GalleryItem::public()
            ->featured()
            ->where('gallery_album_id', '!=', $gallery->id)
            ->with('album')
            ->take(6)
            ->get();

        // Get recent albums for sidebar
        $recentAlbums = GalleryAlbum::published()
            ->public()
            ->where('id', '!=', $gallery->id)
            ->with(['items' => function ($q) {
                $q->public()->ordered()->limit(1);
            }])
            ->orderBy('created_at', 'desc')
            ->take(6)
            ->get();

        return view('public.gallery.show', compact('gallery', 'items', 'featuredItems', 'recentAlbums'));
    }

    public function item(GalleryItem $item)
    {
        // Ensure item is public
        if (! $item->is_public) {
            abort(404);
        }

        // Load album
        $item->load('album');

        // Increment view count
        $item->incrementViewCount();

        // Get related items from the same album
        $relatedItems = $item->getRelatedItems(8);

        // Get featured items for sidebar
        $featuredItems = GalleryItem::public()
            ->featured()
            ->where('id', '!=', $item->id)
            ->with('album')
            ->take(6)
            ->get();

        // Get recent albums for sidebar
        $recentAlbums = GalleryAlbum::published()
            ->public()
            ->with(['items' => function ($q) {
                $q->public()->ordered()->limit(1);
            }])
            ->orderBy('created_at', 'desc')
            ->take(6)
            ->get();

        return view('public.gallery.item', compact('item', 'relatedItems', 'featuredItems', 'recentAlbums'));
    }

    public function download(GalleryItem $item)
    {
        // Ensure item is public
        if (! $item->is_public) {
            abort(404);
        }

        // Increment download count
        $item->incrementDownloadCount();

        // Return file download
        $filePath = storage_path('app/public/'.$item->file_path);

        if (! file_exists($filePath)) {
            abort(404, 'File not found');
        }

        return response()->download($filePath, $item->title.'.'.pathinfo($item->file_path, PATHINFO_EXTENSION));
    }

    public function search(Request $request)
    {

        $query = $request->get('q');

        if (! $query) {
            return redirect()->route('public.gallery.index');
        }

        return view('public.gallery.search', ['query' => $query, ...app(ListPublicGalleriesAction::class)->search($query)]);
    }
}
