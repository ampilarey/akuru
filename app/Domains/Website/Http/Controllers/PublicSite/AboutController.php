<?php

namespace App\Domains\Website\Http\Controllers\PublicSite;

use App\Domains\Courses\Actions\ListPublicCoursesAction;
use App\Domains\HR\Actions\ListActiveInstructorsAction;
use App\Domains\Website\Models\Page;
use App\Domains\Website\Models\Testimonial;
use App\Http\Controllers\Controller;

class AboutController extends Controller
{
    public function index()
    {
        $page = Page::where('slug', 'about')->where('is_published', true)->first();

        $courses = app(ListPublicCoursesAction::class);
        $staff = app(ListActiveInstructorsAction::class);
        $stats = [
            'students' => max($courses->countEnrollments(), 500),
            'courses' => max($courses->countListed(), 12),
            'teachers' => max($staff->count(), 8),
            'years' => 5,
        ];

        $instructors = $staff->first(8);

        // Testimonial does not share Instructor's column names — it has
        // `is_public` and `order`, not `is_active` and `sort_order`. The
        // Instructor query shape above was copied onto it, and the resulting
        // "Unknown column 'is_active'" made **the public About page 500 for
        // every visitor**. Use the model's own scopes, as
        // ListCoursePageTestimonialsAction already does.
        $testimonials = Testimonial::query()->public()->ordered()->take(6)->get();

        return view('public.about.index', compact('page', 'stats', 'instructors', 'testimonials'));
    }
}
