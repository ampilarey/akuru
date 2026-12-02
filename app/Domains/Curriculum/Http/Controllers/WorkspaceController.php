<?php

namespace App\Domains\Curriculum\Http\Controllers;

use App\Domains\Curriculum\Actions\ResolveCurriculumScopeAction;
use App\Domains\Curriculum\Actions\Workspace\ListMembersAction;
use App\Domains\Curriculum\Actions\Workspace\ManageMembersAction;
use App\Domains\Curriculum\Actions\Workspace\PresentWorkspaceHomeAction;
use App\Domains\Curriculum\Enums\MemberRole;
use App\Support\Inertia\Phrases;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Akuru Curriculum S1: a workspace's home and its members (CURRICULUM_BUILD_SPEC §12). */
class WorkspaceController extends CurriculumController
{
    public function home(Request $request): Response
    {
        $scope = $this->authorizeCurriculum($request);

        return Inertia::render('Curriculum/Home', app(PresentWorkspaceHomeAction::class)->execute($scope) + ['t' => Phrases::once('curriculum')]);
    }

    /** Work in another of the person's workspaces. */
    public function choose(Request $request, int $workspace): RedirectResponse
    {
        $this->authorizeCurriculum($request);
        abort_if(app(ResolveCurriculumScopeAction::class)->choose((int) $request->user()->id, $workspace) === null, 404);

        return redirect()->route('curriculum.home');
    }

    public function members(Request $request): Response
    {
        $scope = $this->authorizeCurriculum($request);

        return Inertia::render('Curriculum/Members', [
            'workspace' => ['name' => $scope->workspaceName, 'can_manage_members' => $scope->canManageMembers()],
            'members' => app(ListMembersAction::class)->execute($scope),
            'roles' => [MemberRole::Editor->value, MemberRole::Reviewer->value],
            't' => Phrases::once('curriculum'),
        ]);
    }

    public function exportMembers(Request $request): StreamedResponse
    {
        $scope = $this->authorizeCurriculum($request);

        return $this->csv('curriculum-members.csv', ['name', 'email', 'mobile', 'role', 'added_at'], app(ListMembersAction::class)->execute($scope));
    }

    public function addMember(Request $request): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'members');
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:190'],
            'role' => ['required', Rule::in([MemberRole::Editor->value, MemberRole::Reviewer->value])],
        ]);
        app(ManageMembersAction::class)->add($scope, $data['identifier'], MemberRole::from($data['role']));

        return back()->with('success', __('curriculum.member_added'));
    }

    public function changeRole(Request $request, int $member): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'members');
        $data = $request->validate(['role' => ['required', Rule::in([MemberRole::Editor->value, MemberRole::Reviewer->value])]]);
        app(ManageMembersAction::class)->changeRole($scope, $member, MemberRole::from($data['role']));

        return back()->with('success', __('curriculum.member_changed'));
    }

    public function removeMember(Request $request, int $member): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'members');
        app(ManageMembersAction::class)->remove($scope, $member);

        return back()->with('success', __('curriculum.member_removed'));
    }
}
