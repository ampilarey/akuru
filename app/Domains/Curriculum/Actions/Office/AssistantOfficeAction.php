<?php

namespace App\Domains\Curriculum\Actions\Office;

use App\Domains\Curriculum\Models\CurriculumAssistantRun;
use App\Domains\Curriculum\Support\AssistantSettings;
use App\Domains\Identity\Actions\SummariseAccountsAction;
use Illuminate\Support\Facades\DB;

/**
 * The office's assistant screen (S7): which provider, its key (shown as its
 * last four characters only), the switches as they stand, and the usage
 * log across every workspace.
 */
class AssistantOfficeAction
{
    /** @return array<string, mixed> */
    public function present(): array
    {
        $runs = CurriculumAssistantRun::query()->latest('id')->limit(50)->get();
        $workspaces = DB::table('curriculum_workspaces')->whereIn('id', $runs->pluck('workspace_id')->unique())->pluck('name', 'id');
        $people = app(SummariseAccountsAction::class)->execute($runs->pluck('user_id')->filter()->unique()->values()->all());

        return [
            'provider' => AssistantSettings::provider(),
            'keys' => ['claude' => AssistantSettings::lastFour('claude'), 'gemini' => AssistantSettings::lastFour('gemini')],
            'on' => AssistantSettings::on(),
            'features' => array_map(fn ($f) => ['key' => $f, 'on' => (bool) config('curriculum.assistant.features.'.$f, false)], AssistantSettings::FEATURES),
            'models' => (array) config('curriculum.assistant.models'),
            'month' => [
                'runs' => CurriculumAssistantRun::query()->where('created_at', '>=', now()->startOfMonth())->count(),
                'input_tokens' => (int) CurriculumAssistantRun::query()->where('created_at', '>=', now()->startOfMonth())->sum('input_tokens'),
                'output_tokens' => (int) CurriculumAssistantRun::query()->where('created_at', '>=', now()->startOfMonth())->sum('output_tokens'),
            ],
            'runs' => $runs->map(fn (CurriculumAssistantRun $r) => [
                'id' => (int) $r->id,
                'workspace' => (string) ($workspaces[$r->workspace_id] ?? '—'),
                'by' => $r->user_id ? ($people[$r->user_id]['name'] ?? '—') : '—',
                'feature' => (string) $r->feature,
                'provider' => (string) $r->provider,
                'status' => (string) $r->status,
                'input_tokens' => (int) $r->input_tokens,
                'output_tokens' => (int) $r->output_tokens,
                'error' => $r->error,
                'created_at' => $r->created_at?->format('Y-m-d H:i') ?? '',
            ])->values()->all(),
        ];
    }

    /** Save the provider, and a key only when one was typed (blank keeps the one stored). */
    public function save(string $provider, ?string $claudeKey, ?string $geminiKey): void
    {
        AssistantSettings::saveProvider($provider);
        foreach (['claude' => $claudeKey, 'gemini' => $geminiKey] as $name => $key) {
            if ($key !== null && trim($key) !== '') {
                AssistantSettings::saveKey($name, trim($key));
            }
        }
    }

    public function forget(string $provider): void
    {
        AssistantSettings::saveKey($provider, null);
    }
}
