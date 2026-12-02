<?php

namespace App\Domains\Curriculum\Actions\Workspace;

use App\Domains\Curriculum\Contracts\WritingAssistant;
use App\Domains\Curriculum\DTOs\AssistantRequest;
use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Jobs\AskAssistantJob;
use App\Domains\Curriculum\Models\CurriculumAssistantRun;
use App\Domains\Curriculum\Support\AssistantSettings;
use Illuminate\Validation\ValidationException;

/**
 * The one door to the writing assistant for a workspace (S7): which
 * features a screen may offer, and the queued call with its usage row.
 * The features themselves arrive in S8 and S9; every one goes through here,
 * so a switch off or a missing key stops it in one place.
 */
class AssistantAction
{
    /** @return list<string> features a screen may show a button for — none without a key and the switches */
    public function offered(CurriculumScope $scope): array
    {
        // S10: a paying workspace whose allowance is used up is offered nothing until it tops up.
        if (! $scope->canEdit() || ! app(WritingAssistant::class)->available() || app(BillingAction::class)->tokensLeft($scope) === 0) {
            return [];
        }

        return AssistantSettings::features();
    }

    /** Queue a call; returns its run's id. */
    public function ask(CurriculumScope $scope, AssistantRequest $request, array $context = []): int
    {
        if (! in_array($request->feature, $this->offered($scope), true)) {
            throw ValidationException::withMessages(['assistant' => __('curriculum.assistant_off')]);
        }
        $run = CurriculumAssistantRun::query()->create([
            'workspace_id' => $scope->workspaceId,
            'user_id' => $scope->userId,
            'feature' => $request->feature,
            'provider' => AssistantSettings::provider(),
            'status' => 'queued',
            'context' => $context,
        ]);
        AskAssistantJob::dispatch((int) $run->id, $request);

        return (int) $run->id;
    }

    /** @return array{id: int, status: string, ok: bool, error: ?string, result: ?array} a run of this workspace */
    public function run(CurriculumScope $scope, int $runId): array
    {
        $run = CurriculumAssistantRun::query()->where('workspace_id', $scope->workspaceId)->findOrFail($runId);

        return ['id' => (int) $run->id, 'status' => (string) $run->status, 'ok' => (bool) $run->ok, 'error' => $run->error, 'result' => $run->result];
    }
}
