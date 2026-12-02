<?php

namespace App\Domains\Curriculum\Actions;

use App\Domains\Curriculum\Actions\Office\CurriculumOfficeAction;
use App\Domains\Curriculum\Models\CurriculumWorkspace;
use App\Domains\Curriculum\Support\Billing;
use Illuminate\Validation\ValidationException;

/**
 * Public sign-up (S10): a signed-in person opens a workspace of their own
 * institution, which pays (unlike the workspaces the office opens). Only
 * while the office has sign-up switched on; three workspaces a person at most.
 */
class SignUpWorkspaceAction
{
    public const MAX_OWNED = 3;

    public function execute(int $userId, string $email, string $name): CurriculumWorkspace
    {
        if (! Billing::signupOn()) {
            throw ValidationException::withMessages(['name' => __('curriculum.signup_closed')]);
        }
        if (CurriculumWorkspace::query()->where('owner_user_id', $userId)->count() >= self::MAX_OWNED) {
            throw ValidationException::withMessages(['name' => __('curriculum.signup_too_many', ['max' => self::MAX_OWNED])]);
        }
        $workspace = app(CurriculumOfficeAction::class)->create($name, $email, $userId);
        $workspace->update(['settings' => array_merge((array) ($workspace->settings ?? []), ['billing' => 'paying'])]);

        return $workspace;
    }
}
