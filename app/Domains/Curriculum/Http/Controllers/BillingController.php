<?php

namespace App\Domains\Curriculum\Http\Controllers;

use App\Domains\Curriculum\Actions\Workspace\BillingAction;
use App\Support\Inertia\Phrases;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** A workspace's usage and purchases (S10). Card payments go to the bank and unlock on its webhook only. */
class BillingController extends CurriculumController
{
    public function usage(Request $request): Response
    {
        $scope = $this->authorizeCurriculum($request);

        return Inertia::render('Curriculum/Usage', app(BillingAction::class)->present($scope) + ['t' => Phrases::once('curriculum')]);
    }

    public function buyCourse(Request $request, int $course): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'members');
        $data = $request->validate(['wallet' => ['boolean']]);
        $away = app(BillingAction::class)->buyCourse($scope, $course, (bool) ($data['wallet'] ?? false), url('/curriculum/usage'));

        return $away === null ? back()->with('success', __('curriculum.billing_paid')) : redirect()->away($away);
    }

    public function topup(Request $request): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'members');
        $data = $request->validate(['wallet' => ['boolean']]);
        $away = app(BillingAction::class)->buyTopup($scope, (bool) ($data['wallet'] ?? false), url('/curriculum/usage'));

        return $away === null ? back()->with('success', __('curriculum.billing_paid')) : redirect()->away($away);
    }
}
