<?php

namespace App\Domains\Curriculum\Http\Controllers;

use App\Domains\Curriculum\Actions\Office\AssistantOfficeAction;
use App\Domains\Curriculum\Support\AssistantSettings;
use App\Http\Controllers\Controller;
use App\Support\Inertia\Phrases;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The office's writing-assistant screen: provider, keys, switches, usage (`role:super_admin` on the route; S7). */
class AdminAssistantController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Curriculum/Assistant', app(AssistantOfficeAction::class)->present() + [
            't' => Phrases::once('curriculum'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'provider' => ['required', Rule::in(AssistantSettings::PROVIDERS)],
            'claude_key' => ['nullable', 'string', 'min:20', 'max:300'],
            'gemini_key' => ['nullable', 'string', 'min:20', 'max:300'],
        ]);
        app(AssistantOfficeAction::class)->save($data['provider'], $data['claude_key'] ?? null, $data['gemini_key'] ?? null);

        return back()->with('success', __('curriculum.assistant_saved'));
    }

    public function forget(Request $request): RedirectResponse
    {
        $data = $request->validate(['provider' => ['required', Rule::in(['claude', 'gemini'])]]);
        app(AssistantOfficeAction::class)->forget($data['provider']);

        return back()->with('success', __('curriculum.assistant_key_forgotten'));
    }

    public function export(): StreamedResponse
    {
        $rows = app(AssistantOfficeAction::class)->present()['runs'];

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            $columns = ['id', 'workspace', 'by', 'feature', 'provider', 'status', 'input_tokens', 'output_tokens', 'error', 'created_at'];
            \App\Support\Csv::put($out, $columns);
            foreach ($rows as $r) {
                \App\Support\Csv::put($out, array_map(fn ($c) => $r[$c] ?? '', $columns));
            }
            fclose($out);
        }, 'curriculum-assistant-usage.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
