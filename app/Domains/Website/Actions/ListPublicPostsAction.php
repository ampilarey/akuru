<?php

namespace App\Domains\Website\Actions;

use App\Domains\Website\Models\Post;
use App\Domains\Website\Models\PostCategory;
use App\Domains\Website\Support\ListingInput;

/**
 * The public posts listing (moved from PublicSite\PostController::index,
 * NEXT_WORK_PLAN H6b; the same queries): published posts filtered and sorted
 * as asked, twelve a page, with the categories, the sidebars and the ten
 * most used tags.
 *
 * @param  array<string, mixed>  $input
 * @return array{posts: mixed, categories: mixed, featuredPosts: mixed, recentPosts: mixed, popularTags: mixed}
 */
class ListPublicPostsAction
{
    public function execute(array $input): array
    {
        $in = new ListingInput($input);
        $query = Post::published()->with(['author', 'category']);

        if ($in->filled('category')) {
            $query->byCategory($in->get('category'));
        }
        if ($in->filled('featured')) {
            $query->featured();
        }
        if ($in->filled('pinned')) {
            $query->pinned();
        }
        if ($in->filled('tag')) {
            $query->byTag($in->get('tag'));
        }
        if ($in->filled('search')) {
            $query->search($in->get('search'));
        }

        match ($in->get('sort', 'recent')) {
            'popular' => $query->popular(),
            'title' => $query->orderBy('title'),
            'featured' => $query->orderBy('is_featured', 'desc')->orderBy('published_at', 'desc'),
            'pinned' => $query->orderBy('is_pinned', 'desc')->orderBy('published_at', 'desc'),
            default => $query->recent(),
        };

        return [
            'posts' => $query->paginate(12)->withQueryString(),
            'categories' => PostCategory::active()->ordered()->withCount('publishedPosts')->get(),
            'featuredPosts' => Post::published()->featured()->with('author', 'category')->take(5)->get(),
            'recentPosts' => Post::published()->with('author', 'category')->recent()->take(5)->get(),
            'popularTags' => Post::published()->whereNotNull('tags')->get()->pluck('tags')->flatten()->countBy()->sortDesc()->take(10)->keys(),
        ];
    }
}
