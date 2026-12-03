<?php

namespace App\Domains\Curriculum\Actions\Office;

use App\Domains\Curriculum\Enums\MemberRole;
use App\Domains\Curriculum\Enums\WorkspaceStatus;
use App\Domains\Curriculum\Models\CurriculumMember;
use App\Domains\Curriculum\Models\CurriculumWorkspace;
use App\Domains\Identity\Actions\ResolveUserByIdentifierAction;
use App\Domains\Identity\Actions\SummariseAccountsAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Akuru's office over every curriculum workspace (`role:super_admin` on the
 * route): it opens one for an institution and names its owner, and suspends
 * or resumes one. It sees each workspace's name, owner and size — never its
 * courses (CURRICULUM_PLAN §10). Until public sign-up (S10) this is how a
 * workspace begins.
 */
class CurriculumOfficeAction
{
    /**
     * @return list<array{id: int, name: string, slug: string, owner: string, owner_contact: ?string, members: int, status: string, created_at: string}>
     */
    public function list(): array
    {
        $rows = CurriculumWorkspace::query()->withCount('members')->orderByDesc('id')->get();
        $owners = app(SummariseAccountsAction::class)->execute($rows->pluck('owner_user_id')->all());

        return $rows->map(fn (CurriculumWorkspace $w) => [
            'id' => (int) $w->id,
            'name' => (string) $w->name,
            'slug' => (string) $w->slug,
            'owner' => $owners[$w->owner_user_id]['name'] ?? '—',
            'owner_contact' => $owners[$w->owner_user_id]['email'] ?? $owners[$w->owner_user_id]['mobile'] ?? null,
            'members' => (int) $w->members_count,
            'status' => $w->status->value,
            'paying' => \App\Domains\Curriculum\Support\Billing::paying((array) ($w->settings ?? [])),
            'created_at' => $w->created_at?->format('Y-m-d') ?? '',
        ])->values()->all();
    }

    public function create(string $name, string $ownerIdentifier, int $actorId): CurriculumWorkspace
    {
        $owner = app(ResolveUserByIdentifierAction::class)->execute($ownerIdentifier);
        if ($owner === null) {
            throw ValidationException::withMessages(['owner' => __('curriculum.error_no_account')]);
        }

        return $this->createFor($name, (int) $owner->id, $actorId);
    }

    /** Open a workspace owned by this account (sign-up names the signed-in person, who may have no email address). */
    public function createFor(string $name, int $ownerId, int $actorId, array $settings = []): CurriculumWorkspace
    {
        return DB::transaction(function () use ($name, $ownerId, $actorId, $settings) {
            $workspace = CurriculumWorkspace::query()->create([
                'name' => trim($name),
                'slug' => $this->slug($name),
                'owner_user_id' => $ownerId,
                'status' => WorkspaceStatus::Active->value,
                'settings' => $settings === [] ? null : $settings,
                'created_by' => $actorId,
            ]);
            CurriculumMember::query()->create([
                'workspace_id' => $workspace->id,
                'user_id' => $ownerId,
                'role' => MemberRole::Owner->value,
                'added_by' => $actorId,
            ]);

            return $workspace;
        });
    }

    public function setStatus(int $workspaceId, WorkspaceStatus $status): void
    {
        CurriculumWorkspace::query()->findOrFail($workspaceId)->update(['status' => $status->value]);
    }

    private function slug(string $name): string
    {
        $base = Str::slug($name) ?: 'workspace';
        $base = Str::limit($base, 100, '');
        $slug = $base;
        for ($n = 2; CurriculumWorkspace::query()->where('slug', $slug)->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }
}
