<?php

namespace App\Domains\Curriculum\Http\Controllers;

use App\Domains\Curriculum\Actions\Office\BillingOfficeAction;
use App\Domains\Curriculum\Actions\Office\CurriculumOfficeAction;
use App\Domains\Curriculum\Enums\WorkspaceStatus;
use App\Http\Controllers\Controller;
use App\Support\Csv;
use App\Support\Inertia\Phrases;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Akuru's office over the curriculum workspaces (`role:super_admin` on the route; S1). */
class AdminCurriculumController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Curriculum/Office', [
            'workspaces' => app(CurriculumOfficeAction::class)->list(),
            't' => Phrases::once('curriculum'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'owner' => ['required', 'string', 'max:190'],
        ]);
        app(CurriculumOfficeAction::class)->create($data['name'], $data['owner'], (int) $request->user()->id);

        return back()->with('success', __('curriculum.workspace_created'));
    }

    public function status(Request $request, int $workspace): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(WorkspaceStatus::class)]]);
        app(CurriculumOfficeAction::class)->setStatus($workspace, WorkspaceStatus::from($data['status']));

        return back()->with('success', __('curriculum.workspace_status_saved'));
    }

    public function billing(): Response
    {
        return Inertia::render('Curriculum/Billing', app(BillingOfficeAction::class)->present() + ['t' => Phrases::once('curriculum')]);
    }

    public function paying(Request $request, int $workspace): RedirectResponse
    {
        $data = $request->validate(['paying' => ['required', 'boolean']]);
        app(BillingOfficeAction::class)->setPaying($workspace, (bool) $data['paying']);

        return back()->with('success', __('curriculum.saved'));
    }

    public function refund(int $entitlement): RedirectResponse
    {
        app(BillingOfficeAction::class)->refundWallet($entitlement);

        return back()->with('success', __('curriculum.billing_refunded'));
    }

    public function export(): StreamedResponse
    {
        $rows = app(CurriculumOfficeAction::class)->list();

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            $columns = ['name', 'slug', 'owner', 'owner_contact', 'members', 'status', 'created_at'];
            Csv::put($out, $columns);
            foreach ($rows as $r) {
                Csv::put($out, array_map(fn (string $c) => $r[$c] ?? '', $columns));
            }
            fclose($out);
        }, 'curriculum-workspaces.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
