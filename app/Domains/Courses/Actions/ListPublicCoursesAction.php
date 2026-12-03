<?php

namespace App\Domains\Courses\Actions;

use App\Domains\Courses\Models\Course;
use App\Domains\Courses\Models\CourseCategory;

/**
 * The public website's course listing and a course page's sidebars (moved
 * from Website's PublicSite\CourseController, NEXT_WORK_PLAN H6b; the same
 * queries). Courses owns them, so the website asks here.
 */
class ListPublicCoursesAction
{
    /**
     * Courses filtered and sorted as asked, twelve a page.
     *
     * @param  array<string, mixed>  $input  the request's input
     */
    public function paginate(array $input): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $filled = fn (string $k) => array_key_exists($k, $input) && $input[$k] !== null && (is_bool($input[$k]) || is_array($input[$k]) || trim((string) $input[$k]) !== '');
        $query = Course::with('category');

        if ($filled('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $input['category']));
        }
        $filled('status') ? $query->where('status', $input['status']) : $query->openForPublicListing();
        if ($filled('language')) {
            $query->byLanguage($input['language']);
        }
        if ($filled('level')) {
            $query->byLevel($input['level']);
        }
        if ($filled('featured')) {
            $query->featured();
        }
        if ($filled('enrollment')) {
            match ($input['enrollment']) {
                'open' => $query->available(),
                'upcoming' => $query->upcoming(),
                default => null,
            };
        }
        if ($filled('search')) {
            $searchTerm = $input['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'like', "%{$searchTerm}%")
                    ->orWhere('short_desc', 'like', "%{$searchTerm}%")
                    ->orWhere('body', 'like', "%{$searchTerm}%");
            });
        }

        match (array_key_exists('sort', $input) ? $input['sort'] : 'default') {
            'title' => $query->orderBy('title'),
            'fee_low' => $query->orderBy('fee', 'asc'),
            'fee_high' => $query->orderBy('fee', 'desc'),
            'start_date' => $query->orderBy('start_date', 'asc'),
            'featured' => $query->orderBy('is_featured', 'desc')->orderBy('title'),
            default => $query->ordered(),
        };

        if (($input['status'] ?? null) === 'open') {
            $query->where(function ($q) {
                $q->whereNull('enrollment_deadline')
                    ->orWhereDate('enrollment_deadline', '>=', now()->timezone(config('app.timezone'))->toDateString());
            });
        }

        return $query->paginate(12)->withQueryString();
    }

    public function categories(): \Illuminate\Support\Collection
    {
        return CourseCategory::ordered()->get();
    }

    /** Up to three featured courses open for the public listing, leaving one out. */
    public function featured(?int $exceptId = null): \Illuminate\Support\Collection
    {
        return Course::featured()
            ->when($exceptId !== null, fn ($q) => $q->where('id', '!=', $exceptId))
            ->openForPublicListing()
            ->take(3)
            ->get();
    }

    /**
     * A course page's other two sidebars: up to three from its category, and the three newest.
     *
     * @return array{relatedCourses: \Illuminate\Support\Collection, recentCourses: \Illuminate\Support\Collection}
     */
    public function besides(object $course): array
    {
        return [
            'relatedCourses' => Course::where('course_category_id', $course->course_category_id)
                ->where('id', '!=', $course->id)
                ->openForPublicListing()
                ->take(3)
                ->get(),
            'recentCourses' => Course::where('id', '!=', $course->id)
                ->openForPublicListing()
                ->orderBy('created_at', 'desc')
                ->take(3)
                ->get(),
        ];
    }

    /** The home page's open courses: six, open for the public listing, by sort order then title (an expired deadline hides one). */
    public function forHomePage(): \Illuminate\Support\Collection
    {
        return Course::openForPublicListing()
            ->with('category')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->take(6)
            ->get();
    }

    /** How many courses are open or upcoming, for the home page's numbers. */
    public function countOpenOrUpcoming(): int
    {
        return Course::whereIn('status', ['open', 'upcoming'])->count();
    }
}
