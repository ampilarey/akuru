<?php

namespace App\Domains\Curriculum\Http\Controllers;

use App\Domains\Curriculum\Actions\Office\CurriculumFrameworkAction;
use App\Http\Controllers\Controller;
use App\Support\Inertia\Phrases;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The office's framework data for the checks (`role:super_admin` on the route; S3). */
class AdminFrameworkController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Curriculum/Framework', app(CurriculumFrameworkAction::class)->present() + [
            't' => Phrases::once('curriculum'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'qualifications' => ['required', 'array'],
            'qualifications.*.min_credits' => ['required', 'integer', 'min:1', 'max:1000'],
            'levels' => ['required', 'array'],
            'levels.*.entry' => ['nullable', 'string', 'max:1000'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);
        $version = app(CurriculumFrameworkAction::class)->save($data['qualifications'], $data['levels'], $data['note'] ?? null, (int) $request->user()->id);

        return back()->with('success', __('curriculum.framework_saved', ['version' => $version]));
    }

    public function export(): StreamedResponse
    {
        $data = app(CurriculumFrameworkAction::class)->present()['current'];

        return response()->streamDownload(function () use ($data): void {
            $out = fopen('php://output', 'w');
            \App\Support\Csv::put($out, ['version', 'kind', 'key', 'level', 'min_credits', 'entry']);
            foreach ($data['data']['qualifications'] as $key => $q) {
                \App\Support\Csv::put($out, [$data['version'], 'qualification', $key, $q['level'], $q['min_credits'], '']);
            }
            foreach ($data['data']['levels'] as $level => $l) {
                \App\Support\Csv::put($out, [$data['version'], 'level', $level, $level, '', $l['entry']]);
            }
            fclose($out);
        }, 'curriculum-framework.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
