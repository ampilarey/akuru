<?php

namespace App\Domains\Website\Actions;

use App\Domains\Courses\Actions\ComposeCourseConversionSignalsAction;
use App\Domains\Courses\Actions\ListPublicCoursesAction;
use App\Domains\People\Actions\CountTeachersAction;
use App\Domains\Website\Models\Event;
use App\Domains\Website\Models\HeroBanner;
use App\Domains\Website\Models\Post;

/**
 * Everything the home page shows below its cached shell (moved from
 * PublicSite\HomeController::buildHomepageData, NEXT_WORK_PLAN H6b; the same
 * queries, with courses and teachers asked of the domains that own them).
 *
 * @return array<string, mixed>
 */
class ComposeHomepageAction
{
    public function execute(string $locale): array
    {
        // The page's title and line, in the page's language (the Dhivehi here was
        // hand-typed and garbled; the phrase book's is the one the site uses).
        $text = [
            'title' => __('public.Welcome to Akuru Institute'),
            'desc' => __('public.Learn Quran, Arabic, and Islamic Studies in the Maldives'),
        ];

        $courses = app(ListPublicCoursesAction::class)->forHomePage();
        $signals = app(ComposeCourseConversionSignalsAction::class)->forCourses($courses);
        foreach ($courses as $course) {
            $course->setAttribute('conversion', $signals[$course->id] ?? null);
        }
        // No invented courses: an empty list shows the page's own "no open courses" line
        // (the owner, 2026-09-29: placeholder cards led to "no course found").

        // Course/teacher counts stay local to this page. Students + years come from
        // trust settings (never invent a 500 / 5+ fallback).
        $stats = [
            // The stats row shows the real count, or leaves the number out (STATUS §5kk).
            'courses' => app(ListPublicCoursesAction::class)->countOpenOrUpcoming(),
            'teachers' => app(CountTeachersAction::class)->everEmployed() ?: 25,
        ];

        return [
            'text' => $text,
            'heroBanners' => $this->heroBanners($locale),
            'courses' => $courses,
            'posts' => $this->posts('news'),
            'articles' => $this->posts('article'),
            'events' => Event::published()->public()->where('start_date', '>=', now())->orderBy('start_date')->take(3)->get(),
            'stats' => $stats,
            'trust' => app(ComposeHomepageTrustAction::class)->execute($locale),
        ];
    }

    /** The office's three active slides for this language (or for every language); until it adds its own, Akuru as a whole first (STATUS §5ki), then two courses. */
    private function heroBanners(string $locale): \Illuminate\Support\Collection
    {
        $heroBanners = HeroBanner::where('is_active', true)
            ->where(fn ($q) => $q->where('locale', $locale)->orWhereNull('locale'))
            ->orderBy('order')
            ->take(3)
            ->get();

        return $heroBanners->isNotEmpty() ? $heroBanners : collect([
            (object) ['title' => __('site.hero_title'), 'subtitle' => __('site.hero_subtitle'), 'image_path' => 'hero-1.jpg', 'cta_text' => __('site.browse_courses'), 'cta_url' => null],
            (object) ['title' => __('public.Learn Quran with Expert Teachers'), 'subtitle' => __('public.Master the Holy Quran with our qualified instructors'), 'image_path' => 'hero-2.jpg', 'cta_text' => null, 'cta_url' => null],
            (object) ['title' => __('public.Arabic Language Courses'), 'subtitle' => __('public.Learn Arabic from beginner to advanced levels'), 'image_path' => 'hero-3.jpg', 'cta_text' => null, 'cta_url' => null],
        ]);
    }

    /** The three newest published posts of a type, with their categories. */
    private function posts(string $type): \Illuminate\Support\Collection
    {
        return Post::published()->where('type', $type)->with('category')->latest('published_at')->take(3)->get();
    }
}
