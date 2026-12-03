<?php

namespace App\Domains\Website\Http\Controllers\Admin\PublicSite;

use App\Domains\Website\Actions\ComposeCourseFunnelReportAction;
use App\Http\Controllers\Controller;
use App\Support\Csv;
use App\Support\Inertia\Phrases;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The course funnel report (W16, ADR-022). Inertia since C9 slice 6 (STATUS
 * §5jh), with its UI strings keyed for Dhivehi and Arabic; the decision
 * sentence is the domain's, the same on the page and in the CSV.
 * `role:super_admin` on the route group.
 */
class FunnelController extends Controller
{
    public function index(Request $request): Response
    {
        $courseId = $request->filled('course_id') ? (int) $request->input('course_id') : null;

        return Inertia::render('Website/Funnel', [
            'reports' => app(ComposeCourseFunnelReportAction::class)->execute($courseId),
            'course_id' => $courseId,
            't' => Phrases::once('admin'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {

        $courseId = $request->filled('course_id') ? (int) $request->input('course_id') : null;
        $rows = app(ComposeCourseFunnelReportAction::class)->execute($courseId);
        $counts = ['course_view', 'register_click', 'registration_started', 'payment_completed', 'whatsapp_click', 'syllabus_download'];
        $rates = ['view_to_register', 'register_to_started', 'started_to_paid'];

        return Csv::download('funnel.csv', ['course_id', 'course_title', ...$counts, ...$rates, 'decision'], array_map(fn (array $row) => [
            $row['course_id'],
            $row['course_title'],
            ...array_map(fn (string $c) => $row['counts'][$c], $counts),
            ...array_map(fn (string $r) => $row['rates'][$r] ?? '', $rates),
            $row['decision'],
        ], $rows));
    }
}
