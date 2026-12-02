<?php

use App\Domains\Curriculum\Actions\Office\CurriculumOfficeAction;
use App\Domains\Curriculum\Models\CurriculumMember;
use App\Domains\Curriculum\Models\CurriculumWorkspace;
use App\Domains\Identity\Models\User;
use App\Support\Navigation\ResolveWorkspacesAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Akuru Curriculum S1 (CURRICULUM_BUILD_SPEC §12, ADR-049): a workspace is
 * reached only through its membership rows. The office opens one and names
 * its owner; the owner adds and removes people; nobody reaches another
 * workspace's rows; a suspended workspace is closed to its members.
 */
uses(RefreshDatabase::class);

function s1Web()
{
    return test()->withoutLocalizationMiddleware();
}

/** A workspace with its owner, opened by the office. */
function s1Workspace(string $name = 'Faculty of Sample Studies'): array
{
    static $n = 0;
    $owner = User::factory()->create(['email' => 'owner'.(++$n).'@s1.example.test']);
    $workspace = app(CurriculumOfficeAction::class)->create($name, $owner->email, actingSystemAdmin()->id);

    return [$workspace, $owner];
}

it('lets the office open a workspace naming its owner, who then holds Curriculum', function () {
    $office = actingSystemAdmin();
    $owner = User::factory()->create(['email' => 'owner@example.test']);

    s1Web()->actingAs($office)->get('/admin/curriculum')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Curriculum/Office')->has('workspaces', 0)->has('t.office_title'));
    s1Web()->actingAs($office)->post('/admin/curriculum', ['name' => 'Faculty of Sample Studies', 'owner' => 'owner@example.test'])->assertSessionHasNoErrors();
    s1Web()->actingAs($office)->post('/admin/curriculum', ['name' => 'Faculty of Sample Studies', 'owner' => 'nobody@example.test'])->assertSessionHasErrors('owner');

    $workspace = CurriculumWorkspace::query()->sole();
    expect($workspace->slug)->toBe('faculty-of-sample-studies')
        ->and(CurriculumMember::query()->sole()->only('user_id', 'workspace_id'))->toBe(['user_id' => $owner->id, 'workspace_id' => $workspace->id])
        ->and(CurriculumMember::query()->sole()->role->value)->toBe('owner');

    $switcher = app(ResolveWorkspacesAction::class)->execute($owner->fresh());
    expect(array_column($switcher['list'], 'key'))->toContain('curriculum');
    expect(collect($switcher['list'])->firstWhere('key', 'curriculum')['href'])->toBe('/curriculum');

    $csv = s1Web()->actingAs($office)->get('/admin/curriculum/export')->assertOk()->streamedContent();
    expect($csv)->toContain('Faculty of Sample Studies')->toContain('owner@example.test');

    // Nobody but the system admin opens the office.
    s1Web()->actingAs($owner)->get('/admin/curriculum')->assertForbidden();
    s1Web()->actingAs($owner)->post('/admin/curriculum', ['name' => 'Mine', 'owner' => 'owner@example.test'])->assertForbidden();
});

it('shows a member their workspace and role, and shows everyone else, the system admin included, only the public page', function () {
    [$workspace, $owner] = s1Workspace();

    s1Web()->actingAs($owner)->get('/curriculum')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Curriculum/Home')
            ->where('workspace.name', 'Faculty of Sample Studies')->where('workspace.role', 'owner')->where('workspace.members', 1)
            ->where('workspace.can_manage_members', true)->has('t.home_intro'));

    $stranger = User::factory()->create();
    s1Web()->actingAs($stranger)->get('/curriculum')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Curriculum/Public'));
    s1Web()->actingAs($stranger)->get('/curriculum/members')->assertForbidden();
    s1Web()->actingAs(actingSystemAdmin())->get('/curriculum')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Curriculum/Public'));
    expect(array_column(app(ResolveWorkspacesAction::class)->execute($stranger)['list'], 'key'))->not->toContain('curriculum');
    auth()->logout();
    s1Web()->get('/curriculum')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Curriculum/Public'));
});

it('lets the owner add, re-role and remove members, and nobody else', function () {
    [$workspace, $owner] = s1Workspace();
    $editor = User::factory()->create(['email' => 'editor@example.test']);
    $reviewer = User::factory()->create(['email' => 'reviewer@example.test']);

    s1Web()->actingAs($owner)->post('/curriculum/members', ['identifier' => 'editor@example.test', 'role' => 'editor'])->assertSessionHasNoErrors();
    s1Web()->actingAs($owner)->post('/curriculum/members', ['identifier' => 'reviewer@example.test', 'role' => 'reviewer'])->assertSessionHasNoErrors();
    s1Web()->actingAs($owner)->post('/curriculum/members', ['identifier' => 'editor@example.test', 'role' => 'editor'])->assertSessionHasErrors('identifier');
    s1Web()->actingAs($owner)->post('/curriculum/members', ['identifier' => 'ghost@example.test', 'role' => 'editor'])->assertSessionHasErrors('identifier');
    s1Web()->actingAs($owner)->post('/curriculum/members', ['identifier' => 'x@example.test', 'role' => 'owner'])->assertSessionHasErrors('role');

    s1Web()->actingAs($owner)->get('/curriculum/members')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Curriculum/Members')->has('members', 3)
            ->where('members.0.role', 'owner')->where('members.0.is_you', true)->where('roles', ['editor', 'reviewer']));

    // An editor reads the list but manages no one.
    $editorRow = CurriculumMember::query()->where('user_id', $editor->id)->sole();
    $reviewerRow = CurriculumMember::query()->where('user_id', $reviewer->id)->sole();
    s1Web()->actingAs($editor)->get('/curriculum/members')->assertOk()->assertInertia(fn (Assert $page) => $page->where('workspace.can_manage_members', false));
    s1Web()->actingAs($editor)->post('/curriculum/members', ['identifier' => 'someone@example.test', 'role' => 'editor'])->assertForbidden();
    s1Web()->actingAs($editor)->post("/curriculum/members/{$reviewerRow->id}/remove")->assertForbidden();

    s1Web()->actingAs($owner)->post("/curriculum/members/{$reviewerRow->id}/role", ['role' => 'editor'])->assertSessionHasNoErrors();
    expect($reviewerRow->fresh()->role->value)->toBe('editor');
    s1Web()->actingAs($owner)->post("/curriculum/members/{$editorRow->id}/remove")->assertSessionHasNoErrors();
    expect(CurriculumMember::query()->whereKey($editorRow->id)->exists())->toBeFalse();
    s1Web()->actingAs($editor)->get('/curriculum')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Curriculum/Public'));

    // The owner's own row stays.
    $ownerRow = CurriculumMember::query()->where('user_id', $owner->id)->sole();
    s1Web()->actingAs($owner)->post("/curriculum/members/{$ownerRow->id}/remove")->assertSessionHasErrors('member');
    s1Web()->actingAs($owner)->post("/curriculum/members/{$ownerRow->id}/role", ['role' => 'editor'])->assertSessionHasErrors('member');

    $csv = s1Web()->actingAs($owner)->get('/curriculum/members/export')->assertOk()->streamedContent();
    expect($csv)->toContain('reviewer@example.test')->not->toContain('editor@example.test');
});

it('keeps one workspace\'s members out of another\'s, and lets a person in two choose', function () {
    [$a, $ownerA] = s1Workspace('Workspace A');
    [$b, $ownerB] = s1Workspace('Workspace B');
    $both = User::factory()->create(['email' => 'both@example.test']);
    s1Web()->actingAs($ownerB)->post('/curriculum/members', ['identifier' => 'both@example.test', 'role' => 'editor']);
    $rowInB = CurriculumMember::query()->where('workspace_id', $b->id)->where('user_id', $both->id)->sole();

    // A's owner cannot touch B's member.
    s1Web()->actingAs($ownerA)->post("/curriculum/members/{$rowInB->id}/remove")->assertNotFound();
    s1Web()->actingAs($ownerA)->post("/curriculum/members/{$rowInB->id}/role", ['role' => 'reviewer'])->assertNotFound();
    expect($rowInB->fresh()->role->value)->toBe('editor');
    s1Web()->actingAs($ownerA)->get('/curriculum/members')->assertInertia(fn (Assert $page) => $page->has('members', 1));

    s1Web()->actingAs($ownerA)->post('/curriculum/members', ['identifier' => 'both@example.test', 'role' => 'reviewer']);
    s1Web()->actingAs($both)->get('/curriculum')->assertInertia(fn (Assert $page) => $page->where('workspace.name', 'Workspace B')->has('workspaces', 2));
    s1Web()->actingAs($both)->post("/curriculum/workspace/{$a->id}")->assertRedirect('/curriculum');
    s1Web()->actingAs($both)->get('/curriculum')->assertInertia(fn (Assert $page) => $page->where('workspace.name', 'Workspace A')->where('workspace.role', 'reviewer'));

    // A workspace they are not in cannot be chosen.
    [$c] = s1Workspace('Workspace C');
    s1Web()->actingAs($both)->post("/curriculum/workspace/{$c->id}")->assertNotFound();
});

it('closes a suspended workspace to its members until the office resumes it', function () {
    [$workspace, $owner] = s1Workspace();
    $office = actingSystemAdmin();

    s1Web()->actingAs($office)->post("/admin/curriculum/{$workspace->id}/status", ['status' => 'suspended'])->assertSessionHasNoErrors();
    s1Web()->actingAs($owner)->get('/curriculum')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Curriculum/Public'));
    expect(array_column(app(ResolveWorkspacesAction::class)->execute($owner->fresh())['list'], 'key'))->not->toContain('curriculum');

    s1Web()->actingAs($office)->post("/admin/curriculum/{$workspace->id}/status", ['status' => 'active']);
    s1Web()->actingAs($owner)->get('/curriculum')->assertOk();
});

it('speaks three languages on its screens', function () {
    foreach (['en', 'dv', 'ar'] as $locale) {
        foreach (['home_intro', 'members_title', 'office_title', 'error_no_account', 'role_reviewer_about'] as $key) {
            expect(trans("curriculum.{$key}", [], $locale))->not->toBe("curriculum.{$key}");
        }
        expect(trans('nav.workspace_curriculum', [], $locale))->not->toBe('nav.workspace_curriculum');
    }
});
