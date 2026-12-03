<?php

namespace App\Domains\Curriculum\Actions\Workspace;

use App\Domains\Commerce\Actions\DebitWalletAction;
use App\Domains\Curriculum\Actions\GrantEntitlementAction;
use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Models\CurriculumAssistantRun;
use App\Domains\Curriculum\Models\CurriculumCourse;
use App\Domains\Curriculum\Models\CurriculumEntitlement;
use App\Domains\Curriculum\Models\CurriculumWorkspace;
use App\Domains\Curriculum\Support\Billing;
use App\Domains\Finance\Actions\InitiatePayablePaymentAction;
use App\Domains\Finance\Actions\ResumablePaymentUrlAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * What a workspace may download and how much assistant it has left, and
 * buying more (CURRICULUM_BUILD_SPEC §12 S10).
 *
 * Free to fill and preview; a paying workspace pays per course per year to
 * download its final documents, and the course-year carries an assistant
 * allowance, topped up separately. A card purchase becomes paid only when
 * the bank's webhook confirms it (rule 12: `PaymentConfirmed`, never the
 * return address); the wallet pays at once through Commerce. Exempt
 * workspaces (Akuru's) and every workspace while charging is off are never
 * locked.
 */
class BillingAction
{
    /** Does this workspace have to pay at all? */
    public function applies(CurriculumScope $scope): bool
    {
        return Billing::charging() && Billing::paying($this->settings($scope));
    }

    /** May this course's final (unwatermarked) documents be made? */
    public function mayFinalise(CurriculumScope $scope, int $courseId): bool
    {
        return ! $this->applies($scope) || $this->activeCourse($scope, $courseId) !== null;
    }

    /**
     * Assistant tokens left, or null for no limit.
     *
     * Each paid grant is its own allowance: a course-year's lasts its year,
     * a top-up's does not expire. Use is drawn, call by call, from what was
     * held at that moment — the allowance that ends soonest first — so a
     * renewed year starts whole, and use beyond what was held is not
     * carried forward as a debt.
     */
    public function tokensLeft(CurriculumScope $scope): ?int
    {
        if (! $this->applies($scope)) {
            return null;
        }
        $grants = CurriculumEntitlement::query()->where('workspace_id', $scope->workspaceId)->where('status', 'paid')->where('tokens', '>', 0)
            ->get(['paid_at', 'created_at', 'ends_on', 'tokens'])
            ->map(fn (CurriculumEntitlement $e) => [
                'from' => ($e->paid_at ?? $e->created_at)->format('Y-m-d H:i:s'),
                'to' => $e->ends_on === null ? '9999-12-31 23:59:59' : $e->ends_on->format('Y-m-d').' 23:59:59',
                'left' => (int) $e->tokens,
            ])->sortBy('to')->values()->all();
        if ($grants === []) {
            return 0;
        }
        $runs = CurriculumAssistantRun::query()->where('workspace_id', $scope->workspaceId)
            ->whereRaw('coalesce(input_tokens, 0) + coalesce(output_tokens, 0) > 0')->orderBy('created_at')->orderBy('id')
            ->selectRaw('created_at, coalesce(input_tokens, 0) + coalesce(output_tokens, 0) as used')->toBase()->get();
        foreach ($runs as $run) {
            $at = (string) $run->created_at;
            $used = (int) $run->used;
            foreach ($grants as $i => $g) {
                if ($used <= 0) {
                    break;
                }
                if ($g['from'] <= $at && $at <= $g['to'] && $g['left'] > 0) {
                    $take = min($g['left'], $used);
                    $grants[$i]['left'] -= $take;
                    $used -= $take;
                }
            }
        }
        $now = now()->format('Y-m-d H:i:s');

        return (int) array_sum(array_map(fn (array $g) => $g['from'] <= $now && $now <= $g['to'] ? $g['left'] : 0, $grants));
    }

    /** @return array<string, mixed> the usage page */
    public function present(CurriculumScope $scope): array
    {
        $courses = CurriculumCourse::query()->where('workspace_id', $scope->workspaceId)->orderBy('title')->get(['id', 'title']);

        return [
            'applies' => $this->applies($scope),
            'charging' => Billing::charging(),
            'paying' => Billing::paying($this->settings($scope)),
            'prices' => ['course_year' => Billing::courseYearPrice(), 'topup' => Billing::topupPrice(), 'allowance' => Billing::allowance(), 'topup_tokens' => Billing::topupTokens(), 'currency' => Billing::currency()],
            'tokens_left' => $this->tokensLeft($scope),
            'tokens_used' => (int) CurriculumAssistantRun::query()->where('workspace_id', $scope->workspaceId)->selectRaw('coalesce(sum(input_tokens + output_tokens), 0) as used')->value('used'),
            'courses' => $courses->map(fn (CurriculumCourse $c) => ['id' => (int) $c->id, 'title' => (string) $c->title, 'until' => $this->activeCourse($scope, (int) $c->id)?->ends_on?->format('Y-m-d')])->values()->all(),
            'entitlements' => CurriculumEntitlement::query()->where('workspace_id', $scope->workspaceId)->latest('id')->limit(50)->get()
                ->map(fn (CurriculumEntitlement $e) => [
                    'id' => (int) $e->id, 'kind' => (string) $e->kind, 'status' => (string) $e->status, 'amount' => (float) $e->amount, 'currency' => (string) $e->currency,
                    'method' => (string) $e->method, 'course' => $courses->firstWhere('id', $e->course_id)?->title, 'tokens' => (int) $e->tokens,
                    'ends_on' => $e->ends_on?->format('Y-m-d'), 'created_at' => $e->created_at?->format('Y-m-d') ?? '',
                ])->values()->all(),
            'can_buy' => $scope->canManageMembers(),
        ];
    }

    /**
     * Buy a course for a year. Returns the bank's address to go to, or null
     * when the wallet paid.
     */
    public function buyCourse(CurriculumScope $scope, int $courseId, bool $wallet, ?string $returnUrl): ?string
    {
        $this->mayBuy($scope);
        CurriculumCourse::query()->where('workspace_id', $scope->workspaceId)->findOrFail($courseId);
        if ($this->activeCourse($scope, $courseId) !== null) {
            throw ValidationException::withMessages(['course' => __('curriculum.billing_already_paid')]);
        }

        return $this->buy($scope, 'course_year', $courseId, Billing::courseYearPrice(), Billing::allowance(), $wallet, $returnUrl);
    }

    public function buyTopup(CurriculumScope $scope, bool $wallet, ?string $returnUrl): ?string
    {
        $this->mayBuy($scope);
        if (Billing::topupPrice() <= 0 || Billing::topupTokens() <= 0) {
            throw ValidationException::withMessages(['topup' => __('curriculum.billing_not_for_sale')]);
        }

        return $this->buy($scope, 'topup', null, Billing::topupPrice(), Billing::topupTokens(), $wallet, $returnUrl);
    }

    private function buy(CurriculumScope $scope, string $kind, ?int $courseId, float $price, int $tokens, bool $wallet, ?string $returnUrl): ?string
    {
        if ($wallet) {
            DB::transaction(function () use ($scope, $kind, $courseId, $price, $tokens): void {
                // One purchase at a time for a workspace: two presses must not pay for the same course twice.
                CurriculumWorkspace::query()->whereKey($scope->workspaceId)->lockForUpdate()->first();
                if ($kind === 'course_year' && $this->activeCourse($scope, (int) $courseId) !== null) {
                    throw ValidationException::withMessages(['course' => __('curriculum.billing_already_paid')]);
                }
                $entitlement = $this->open($scope, $kind, $courseId, $price, $tokens, 'wallet');
                app(DebitWalletAction::class)->execute($scope->userId, $price, 'purchase', (int) $entitlement->id, 'Curriculum: '.$kind);
                app(GrantEntitlementAction::class)->execute($entitlement);
            });

            return null;
        }
        // A second press while the first payment still waits on the payer goes back to that payment, not a new one.
        $waiting = CurriculumEntitlement::query()->where('workspace_id', $scope->workspaceId)->where('kind', $kind)->where('course_id', $courseId)
            ->where('method', 'bml')->where('status', 'pending')->whereNotNull('payment_id')->where('created_at', '>=', now()->subMinutes(30))->latest('id')->first();
        if ($waiting !== null && ($resume = app(ResumablePaymentUrlAction::class)->execute((int) $waiting->payment_id, $scope->userId)) !== null) {
            return $resume;
        }
        $entitlement = $this->open($scope, $kind, $courseId, $price, $tokens, 'bml');
        $started = app(InitiatePayablePaymentAction::class)->execute('curriculum_entitlement', (int) $entitlement->id, $scope->userId, $price, Billing::currency(), $returnUrl);
        $entitlement->update(['payment_id' => $started['payment']->id]);
        if ($started['redirect_url'] === null) {
            $entitlement->update(['status' => 'failed']);
            throw ValidationException::withMessages(['payment' => (string) ($started['error'] ?? __('curriculum.billing_payment_failed'))]);
        }

        return (string) $started['redirect_url'];
    }

    private function open(CurriculumScope $scope, string $kind, ?int $courseId, float $price, int $tokens, string $method): CurriculumEntitlement
    {
        if ($price <= 0) {
            throw ValidationException::withMessages(['price' => __('curriculum.billing_not_for_sale')]);
        }

        return CurriculumEntitlement::query()->create([
            'workspace_id' => $scope->workspaceId, 'course_id' => $courseId, 'kind' => $kind, 'status' => 'pending',
            'amount' => $price, 'currency' => Billing::currency(), 'method' => $method, 'tokens' => $tokens, 'created_by' => $scope->userId,
        ]);
    }

    private function activeCourse(CurriculumScope $scope, int $courseId): ?CurriculumEntitlement
    {
        return CurriculumEntitlement::query()->where('workspace_id', $scope->workspaceId)->where('course_id', $courseId)
            ->where('kind', 'course_year')->where('status', 'paid')->where('ends_on', '>=', now()->toDateString())->latest('ends_on')->first();
    }

    private function mayBuy(CurriculumScope $scope): void
    {
        if (! $scope->canManageMembers()) {
            throw new AuthorizationException(__('curriculum.error_owner_only'));
        }
        if (! $this->applies($scope)) {
            throw ValidationException::withMessages(['billing' => __('curriculum.billing_nothing_to_pay')]);
        }
    }

    /** @return array<string, mixed> */
    private function settings(CurriculumScope $scope): array
    {
        return (array) (CurriculumWorkspace::query()->whereKey($scope->workspaceId)->first()?->settings ?? []);
    }
}
