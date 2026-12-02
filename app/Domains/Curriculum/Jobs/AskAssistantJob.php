<?php

namespace App\Domains\Curriculum\Jobs;

use App\Domains\Curriculum\Contracts\WritingAssistant;
use App\Domains\Curriculum\DTOs\AssistantRequest;
use App\Domains\Curriculum\Models\CurriculumAssistantRun;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * One assistant call, off the request (CURRICULUM_BUILD_SPEC §11): the
 * screen waits on its run row. Tried once — a failure becomes the run's
 * one plain sentence, not a retry that bills twice.
 */
class AskAssistantJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public int $runId, public AssistantRequest $request) {}

    public function handle(WritingAssistant $assistant): void
    {
        $run = CurriculumAssistantRun::query()->find($this->runId);
        if ($run === null || $run->status !== 'queued') {
            return;
        }
        $run->update(['status' => 'running']);
        $answer = $assistant->ask($this->request);
        $run->update([
            'status' => $answer->ok ? 'done' : 'failed',
            'ok' => $answer->ok,
            'provider' => $answer->provider,
            'input_tokens' => $answer->inputTokens,
            'output_tokens' => $answer->outputTokens,
            'error' => $answer->error === null ? null : mb_substr($answer->error, 0, 300),
            'result' => $answer->data,
        ]);
    }

    public function failed(\Throwable $e): void
    {
        CurriculumAssistantRun::query()->whereKey($this->runId)->update(['status' => 'failed', 'error' => mb_substr((string) __('curriculum.assistant_error_service'), 0, 300)]);
    }
}
