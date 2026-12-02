<?php

namespace App\Domains\Curriculum\Actions\Office;

use App\Domains\Curriculum\Models\CurriculumEntitlement;
use App\Domains\Curriculum\Models\CurriculumWorkspace;
use App\Domains\Curriculum\Support\Billing;
use Illuminate\Support\Facades\DB;

/** The office's overview of what workspaces bought, and which pay at all (S10). */
class BillingOfficeAction
{
    /** @return array<string, mixed> */
    public function present(): array
    {
        $rows = CurriculumEntitlement::query()->latest('id')->limit(200)->get();
        $workspaces = DB::table('curriculum_workspaces')->whereIn('id', $rows->pluck('workspace_id')->unique())->pluck('name', 'id');
        $courses = DB::table('curriculum_courses')->whereIn('id', $rows->pluck('course_id')->filter()->unique())->pluck('title', 'id');

        return [
            'charging' => Billing::charging(),
            'prices' => ['course_year' => Billing::courseYearPrice(), 'topup' => Billing::topupPrice(), 'allowance' => Billing::allowance(), 'topup_tokens' => Billing::topupTokens(), 'currency' => Billing::currency(), 'signup' => Billing::signupOn()],
            'totals' => [
                'paid' => (float) CurriculumEntitlement::query()->where('status', 'paid')->sum('amount'),
                'this_month' => (float) CurriculumEntitlement::query()->where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('amount'),
                'paying_workspaces' => CurriculumWorkspace::query()->get(['settings'])->filter(fn ($w) => Billing::paying((array) ($w->settings ?? [])))->count(),
            ],
            'entitlements' => $rows->map(fn (CurriculumEntitlement $e) => [
                'id' => (int) $e->id, 'workspace' => (string) ($workspaces[$e->workspace_id] ?? '—'), 'course' => $e->course_id ? ($courses[$e->course_id] ?? '—') : null,
                'kind' => (string) $e->kind, 'status' => (string) $e->status, 'amount' => (float) $e->amount, 'currency' => (string) $e->currency, 'method' => (string) $e->method,
                'ends_on' => $e->ends_on?->format('Y-m-d'), 'created_at' => $e->created_at?->format('Y-m-d H:i') ?? '',
            ])->values()->all(),
        ];
    }

    /** Akuru's own workspaces never pay; one opened by sign-up does unless the office says otherwise. */
    public function setPaying(int $workspaceId, bool $paying): void
    {
        $workspace = CurriculumWorkspace::query()->findOrFail($workspaceId);
        $workspace->update(['settings' => array_merge((array) ($workspace->settings ?? []), ['billing' => $paying ? 'paying' : 'exempt'])]);
    }
}
