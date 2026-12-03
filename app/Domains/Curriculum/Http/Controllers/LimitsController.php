<?php

namespace App\Domains\Curriculum\Http\Controllers;

use App\Domains\Curriculum\Actions\Workspace\WorkspaceLimitsAction;
use App\Domains\Curriculum\Support\WorkspaceLimits;
use App\Support\Inertia\Phrases;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** A workspace's limits for the checks (CURRICULUM_BUILD_SPEC §9 ⚙): every member reads, the owner sets (S3). */
class LimitsController extends CurriculumController
{
    public function show(Request $request): Response
    {
        $scope = $this->authorizeCurriculum($request);

        return Inertia::render('Curriculum/Limits', app(WorkspaceLimitsAction::class)->present($scope) + [
            'can_edit' => $scope->canManageMembers(),
            't' => Phrases::once('curriculum'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'members');
        $rules = ['mqa' => ['boolean']];
        foreach (WorkspaceLimits::DEFAULTS as $key => $default) {
            // C5's keeping rule came after the checks' limits: a form without it keeps what is set.
            $rules[$key] = is_bool($default) ? ['boolean'] : [$key === 'keep_documents_days' ? 'sometimes' : 'required', 'integer', 'min:'.WorkspaceLimits::RANGES[$key][0], 'max:'.WorkspaceLimits::RANGES[$key][1]];
        }
        app(WorkspaceLimitsAction::class)->save($scope, $request->validate($rules));

        return back()->with('success', __('curriculum.limits_saved'));
    }
}
