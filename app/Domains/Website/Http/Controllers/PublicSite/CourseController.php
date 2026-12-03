<?php

namespace App\Domains\Website\Http\Controllers\PublicSite;

use App\Domains\Courses\Actions\ComposeCourseConversionSignalsAction;
use App\Domains\Courses\Actions\ComposeCoursePageCtaAction;
use App\Domains\Courses\Actions\ComposeCourseSeoAction;
use App\Domains\Courses\Actions\ListPublicCoursesAction;
use App\Domains\Courses\Actions\PresentCourseLearningOutcomesAction;
use App\Domains\Courses\Models\Course;
use App\Domains\Website\Actions\CaptureCourseLeadAction;
use App\Domains\Website\Actions\ComposeFaqPageJsonLdAction;
use App\Domains\Website\Actions\JoinCourseWaitlistAction;
use App\Domains\Website\Actions\ListCoursePageFaqsAction;
use App\Domains\Website\Actions\ListCoursePageTestimonialsAction;
use App\Domains\Website\Actions\RecordFunnelEventAction;
use App\Domains\Website\Enums\LeadSource;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CourseController extends Controller
{
    public function index(Request $request)
    {

        $listing = app(ListPublicCoursesAction::class);
        $courses = $listing->paginate($request->all());
        $this->attachConversion($courses->getCollection());

        $categories = $listing->categories();

        // Get featured courses for sidebar
        $featuredCourses = $listing->featured();
        $this->attachConversion($featuredCourses);

        return view('public.courses.index', compact('courses', 'categories', 'featuredCourses'));
    }

    public function show(Course $course)
    {

        // The listing filtered on `status` and never on `workflow_status`; this
        // page filtered on nothing at all. A course being written was readable
        // at its own URL by anybody who knew the slug, whatever state it was
        // in. Publication is what decides whether the public may see it.
        abort_unless($course->isPublished(), 404);

        $course->load('category', 'admissionApplications', 'instructors');

        // Related courses from the same category, featured courses and recent courses, for the sidebars.
        $listing = app(ListPublicCoursesAction::class);
        ['relatedCourses' => $relatedCourses, 'recentCourses' => $recentCourses] = $listing->besides($course);
        $featuredCourses = $listing->featured((int) $course->id);

        $this->attachConversion(collect([$course, ...$relatedCourses, ...$featuredCourses, ...$recentCourses]));

        $id = (int) $course->id;
        $faqs = app(ListCoursePageFaqsAction::class)->execute();
        app(RecordFunnelEventAction::class)->execute($id, 'course_view');

        return view('public.courses.show', [
            'course' => $course,
            'relatedCourses' => $relatedCourses,
            'featuredCourses' => $featuredCourses,
            'recentCourses' => $recentCourses,
            'outcomes' => app(PresentCourseLearningOutcomesAction::class)->execute($id, app()->getLocale()),
            'testimonials' => app(ListCoursePageTestimonialsAction::class)->execute($id),
            'cta' => app(ComposeCoursePageCtaAction::class)->execute($id),
            'seo' => app(ComposeCourseSeoAction::class)->execute($id),
            'faqs' => $faqs,
            'faqJsonLd' => app(ComposeFaqPageJsonLdAction::class)->execute($faqs),
        ]);
    }

    public function syllabus(Request $request, Course $course): RedirectResponse
    {
        if ($request->filled('website')) {
            return back()->with('success', __('public.Syllabus is on its way.'));
        }

        // The form printed only the course's refusal, under a form the page no
        // longer shows once the syllabus is gone, and not the fields' at all:
        // the layout says it, once (slice WB1).
        $cta = app(ComposeCoursePageCtaAction::class)->execute((int) $course->id);
        if (($cta['syllabus']['url'] ?? null) === null) {
            return back()->withInput()->with('error', __('public.A syllabus is not available for this course.'));
        }

        try {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'mobile' => ['required', 'string', 'max:30'],
                'email' => ['nullable', 'email', 'max:255'],
            ]);
        } catch (ValidationException $e) {
            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }

        app(CaptureCourseLeadAction::class)->execute((int) $course->id, LeadSource::Syllabus, $data);

        return back()
            ->with('success', __('public.Syllabus is ready — download the PDF below.'))
            ->with('syllabus_url', $cta['syllabus']['url']);
    }

    public function waitlist(Request $request, Course $course): RedirectResponse
    {
        if ($request->filled('website')) {
            return back()->with('success', __('public.Thanks — we will contact you if a seat opens.'));
        }

        // The form sits twice on the course page and goes once the course is
        // no longer full, so a refusal under it was said twice or nowhere: the
        // layout says it, once (slice WB1).
        try {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'phone' => ['required', 'string', 'max:30'],
                'email' => ['nullable', 'email', 'max:255'],
            ]);

            app(JoinCourseWaitlistAction::class)->execute((int) $course->id, [
                ...$data,
                'message' => 'Waiting list for '.$course->title,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        } catch (ValidationException $e) {
            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }

        return back()->with('success', __('public.You are on the waiting list. We will contact you if a seat opens.'));
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Course>  $courses
     */
    private function attachConversion(\Illuminate\Support\Collection $courses): void
    {
        $signals = app(ComposeCourseConversionSignalsAction::class)->forCourses($courses->unique('id')->values());
        foreach ($courses as $course) {
            $course->setAttribute('conversion', $signals[$course->id] ?? null);
        }
    }
}
