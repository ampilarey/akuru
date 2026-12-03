<?php

use App\Domains\Commerce\Actions\CreditWalletAction;
use App\Domains\Curriculum\Actions\Workspace\BillingAction;
use App\Domains\Curriculum\Jobs\AskAssistantJob;
use App\Domains\Curriculum\Models\CurriculumAssistantRun;
use App\Domains\Curriculum\Models\CurriculumEntitlement;
use App\Domains\Curriculum\Models\CurriculumImport;
use App\Domains\Curriculum\Models\CurriculumMember;
use App\Domains\Curriculum\Models\CurriculumOutcome;
use App\Domains\Curriculum\Models\CurriculumSubject;
use App\Domains\Curriculum\Models\CurriculumWorkspace;
use App\Domains\Curriculum\Support\OutlineText;
use App\Domains\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\MaxAttemptsExceededException;

/*
 * Akuru Curriculum, the review after S11 (STATUS §5vv): defects found by
 * reading S7–S10 again, each pinned here before it was fixed.
 */
uses(RefreshDatabase::class);

function reviewImport(CurriculumWorkspace $workspace, User $owner, int $courseId): CurriculumImport
{
    return CurriculumImport::query()->create([
        'workspace_id' => $workspace->id, 'course_id' => $courseId, 'path' => 'curriculum/x.docx', 'original_name' => 'old.docx',
        'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'status' => 'proposed', 'confirmed_own' => true, 'created_by' => $owner->id, 'proposal' => [],
    ]);
}

function reviewPrices(): void
{
    config(['curriculum.billing' => ['enabled' => true, 'currency' => 'MVR', 'price_course_year' => 1500, 'allowance_tokens' => 1000, 'topup_price' => 200, 'topup_tokens' => 500, 'signup_enabled' => true]]);
}

it('saves an accepted import whose outline has a sixteenth week or overlong values, instead of failing', function () {
    [$workspace, $owner] = curWorkspace();
    $course = curCourse($owner);
    $import = reviewImport($workspace, $owner, $course->id);

    curWeb()->actingAs($owner)->post("/curriculum/imports/{$import->id}/accept", [
        'subject' => ['name' => 'Imported subject', 'code' => 'IMP101', 'credits' => '15'],
        'weeks' => [
            ['number' => 1, 'topic' => 'Topic 1', 'pedagogy' => str_repeat('Lecture and discussion. ', 20), 'credits' => '1', 'learning_hours' => '10', 'contact_hours' => '99999'],
            ['number' => 16, 'topic' => 'Examination week'],
        ],
        'assessments' => [['task' => str_repeat('A very long task name ', 30), 'weight' => '40%']],
        'texts' => [['title' => str_repeat('A very long title ', 60), 'author' => str_repeat('Author ', 80), 'year' => '2025']],
    ])->assertRedirect();

    $subject = CurriculumSubject::query()->where('code', 'IMP101')->sole();
    expect($import->fresh()->status)->toBe('saved')
        ->and(mb_strlen((string) $subject->weeks()->where('number', 1)->value('pedagogy')))->toBeLessThanOrEqual(200)
        ->and($subject->weeks()->count())->toBe(15);
});

it('refuses to accept an emptied suggestion rather than wiping the field or every outcome', function () {
    [$workspace, $owner] = curWorkspace();
    $subject = curCleanSubject($owner, curCourse($owner));
    $run = fn (string $field) => CurriculumAssistantRun::query()->create(['workspace_id' => $workspace->id, 'user_id' => $owner->id, 'feature' => 'improve', 'provider' => 'claude', 'status' => 'done', 'ok' => true, 'context' => ['subject_id' => $subject->id, 'field' => $field]]);

    curWeb()->actingAs($owner)->post('/curriculum/assist/runs/'.$run('synopsis')->id.'/accept', ['text' => '   '])->assertSessionHasErrors('run');
    curWeb()->actingAs($owner)->post('/curriculum/assist/runs/'.$run('outcomes')->id.'/accept', ['items' => []])->assertSessionHasErrors('run');
    expect($subject->fresh()->synopsis)->not->toBe('')->and(CurriculumOutcome::query()->where('subject_id', $subject->id)->count())->toBe(4);
});

it('gives a renewed course-year its whole allowance: last year\'s use is not charged to it', function () {
    reviewPrices();
    [$workspace, $owner] = curWorkspace();
    $workspace->update(['settings' => ['billing' => 'paying']]);
    $course = curCourse($owner);
    $grant = fn (string $kind, int $tokens, string $from, ?string $to, ?string $paidAt = null) => CurriculumEntitlement::query()->create(['workspace_id' => $workspace->id, 'course_id' => $kind === 'topup' ? null : $course->id, 'kind' => $kind, 'status' => 'paid', 'amount' => 1, 'currency' => 'MVR', 'method' => 'wallet', 'tokens' => $tokens, 'starts_on' => $from, 'ends_on' => $to, 'paid_at' => $paidAt ?? $from, 'created_by' => $owner->id]);
    $use = function (int $tokens, string $on) use ($workspace, $owner): void {
        $run = CurriculumAssistantRun::query()->create(['workspace_id' => $workspace->id, 'user_id' => $owner->id, 'feature' => 'check', 'provider' => 'claude', 'status' => 'done', 'input_tokens' => $tokens, 'output_tokens' => 0]);
        CurriculumAssistantRun::query()->whereKey($run->id)->update(['created_at' => $on]);
    };
    $left = fn () => app(BillingAction::class)->tokensLeft(curScope($workspace, $owner));

    // Last year: 1000 granted, 900 used; that year has ended.
    $grant('course_year', 1000, now()->subYear()->subDays(10)->toDateString(), now()->subDays(11)->toDateString());
    $use(900, now()->subMonths(6)->toDateTimeString());
    expect($left())->toBe(0);
    // Renewed today: the new 1000 are all there.
    $grant('course_year', 1000, now()->toDateString(), now()->addYear()->subDay()->toDateString());
    expect($left())->toBe(1000);
    // A top-up does not expire; use draws on the course-year first, which ends sooner.
    $grant('topup', 500, now()->toDateString(), null);
    $use(300, now()->toDateTimeString());
    expect($left())->toBe(1200);
    // Use beyond what was held at the time is not carried as a debt.
    $use(5000, now()->toDateTimeString());
    expect($left())->toBe(0);
    // ... so a top-up bought after running out, the same day, is whole.
    $this->travel(1)->minutes();
    $grant('topup', 500, now()->toDateString(), null, now()->toDateTimeString());
    expect($left())->toBe(500);
});

it('charges the wallet once when the same course is bought twice in a row', function () {
    reviewPrices();
    [$workspace, $owner] = curWorkspace();
    $workspace->update(['settings' => ['billing' => 'paying']]);
    $course = curCourse($owner);
    app(CreditWalletAction::class)->execute($owner->id, 5000, 'adjustment', null, 'test');

    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/buy", ['wallet' => true])->assertSessionHasNoErrors();
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/buy", ['wallet' => true])->assertSessionHasErrors('course');
    expect(CurriculumEntitlement::query()->where('status', 'paid')->count())->toBe(1);
});

it('lets a person with no email address open a workspace by sign-up', function () {
    reviewPrices();
    $user = User::factory()->create(['email' => null]);

    curWeb()->actingAs($user)->post('/curriculum/start', ['name' => 'Phone-only Institute', 'own' => true])->assertRedirect('/curriculum');
    $workspace = CurriculumWorkspace::query()->sole();
    expect((int) $workspace->owner_user_id)->toBe($user->id)
        ->and(CurriculumMember::query()->where('workspace_id', $workspace->id)->where('user_id', $user->id)->exists())->toBeTrue();
});

it('does not mark a call failed because the queue offered it a second time while it was still running', function () {
    [$workspace, $owner] = curWorkspace();
    $run = CurriculumAssistantRun::query()->create(['workspace_id' => $workspace->id, 'user_id' => $owner->id, 'feature' => 'check', 'provider' => 'claude', 'status' => 'running']);
    $job = new AskAssistantJob((int) $run->id, new App\Domains\Curriculum\DTOs\AssistantRequest('check', 'i', 'x', []));

    $job->failed(new MaxAttemptsExceededException('attempted too many times'));
    expect($run->fresh()->status)->toBe('running');
    // A real failure, or a run nobody is working on any more, is still recorded.
    $job->failed(new RuntimeException('boom'));
    expect($run->fresh()->status)->toBe('failed');
});

it('refuses a Word file whose text would unpack to more than the reader allows', function () {
    $path = tempnam(sys_get_temp_dir(), 'bomb');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>'.str_repeat('a', OutlineText::MAX_XML_BYTES + 10).'</w:t></w:r></w:p></w:body></w:document>');
    $zip->close();

    expect(OutlineText::fromDocx($path))->toBeNull();
    @unlink($path);
});

it('removes a deleted subject\'s document files, not only their rows', function () {
    Illuminate\Support\Facades\Storage::fake('local');
    [, $owner] = curWorkspace();
    $subject = curCleanSubject($owner, curCourse($owner));
    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/documents", ['format' => 'docx'])->assertSessionHasNoErrors();
    $path = App\Domains\Curriculum\Models\CurriculumDocument::query()->sole()->path;
    Illuminate\Support\Facades\Storage::disk('local')->assertExists($path);

    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/delete")->assertSessionHasNoErrors();
    Illuminate\Support\Facades\Storage::disk('local')->assertMissing($path);
    expect(App\Domains\Curriculum\Models\CurriculumDocument::query()->count())->toBe(0);
});

it('sends a second press of Pay by card back to the payment still waiting, instead of opening another', function () {
    reviewPrices();
    [$workspace, $owner] = curWorkspace();
    $workspace->update(['settings' => ['billing' => 'paying']]);
    $course = curCourse($owner);
    app()->instance(App\Domains\Finance\Contracts\PaymentProviderInterface::class, new class implements App\Domains\Finance\Contracts\PaymentProviderInterface
    {
        public function initiate(App\Domains\Finance\Models\Payment $payment, array $context = []): App\Domains\Finance\Services\Payment\PaymentInitiationResult
        {
            $url = 'https://bml.test/pay/'.$payment->id;
            $payment->update(['payment_url' => $url, 'status' => 'pending']);    // as the real provider does

            return new App\Domains\Finance\Services\Payment\PaymentInitiationResult(true, $url);
        }

        public function verifyCallback(Illuminate\Http\Request $request): App\Domains\Finance\Services\Payment\PaymentVerificationResult
        {
            return new App\Domains\Finance\Services\Payment\PaymentVerificationResult(verified: false, merchantReference: '', providerReference: null, status: 'failed', rawPayload: [], isConfirmed: false);
        }

        public function queryStatus(string $merchantReference): ?App\Domains\Finance\Services\Payment\PaymentVerificationResult
        {
            return null;
        }
    });

    $first = curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/buy", ['wallet' => false]);
    $payment = App\Domains\Finance\Models\Payment::query()->sole();
    $first->assertRedirect('https://bml.test/pay/'.$payment->id);
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/buy", ['wallet' => false])->assertRedirect('https://bml.test/pay/'.$payment->id);
    expect(CurriculumEntitlement::query()->count())->toBe(1)->and(App\Domains\Finance\Models\Payment::query()->count())->toBe(1);

    // Once that payment has failed, or the half hour has passed, a press opens a new one.
    $payment->update(['status' => 'failed']);
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/buy", ['wallet' => false])->assertRedirect();
    expect(App\Domains\Finance\Models\Payment::query()->count())->toBe(2);
    $this->travel(31)->minutes();
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/buy", ['wallet' => false])->assertRedirect();
    expect(App\Domains\Finance\Models\Payment::query()->count())->toBe(3);
});

it('lets the office refund a wallet purchase to the wallet, once, which locks the course again', function () {
    reviewPrices();
    [$workspace, $owner] = curWorkspace();
    $workspace->update(['settings' => ['billing' => 'paying']]);
    $course = curCourse($owner);
    app(CreditWalletAction::class)->execute($owner->id, 2000, 'adjustment', null, 'test');
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/buy", ['wallet' => true])->assertSessionHasNoErrors();
    $entitlement = CurriculumEntitlement::query()->sole();
    $balance = fn () => (float) App\Domains\Commerce\Models\Wallet::query()->where('user_id', $owner->id)->value('balance');
    $rows = fn () => App\Domains\Commerce\Models\WalletTransaction::query()->where('user_id', $owner->id)->count();
    expect($balance())->toBe(500.0)->and($rows())->toBe(2)
        ->and(app(BillingAction::class)->mayFinalise(curScope($workspace, $owner), $course->id))->toBeTrue();

    $office = actingSystemAdmin();
    curWeb()->actingAs($owner)->post("/admin/curriculum/billing/{$entitlement->id}/refund")->assertForbidden();
    curWeb()->actingAs($office)->get('/admin/curriculum/billing')->assertInertia(fn (Inertia\Testing\AssertableInertia $p) => $p->where('entitlements.0.refundable', true));
    curWeb()->actingAs($office)->post("/admin/curriculum/billing/{$entitlement->id}/refund")->assertSessionHasNoErrors();

    expect($entitlement->fresh()->status)->toBe('refunded')->and($balance())->toBe(2000.0)
        ->and($rows())->toBe(3)                                                                         // a new credit; nothing removed
        ->and(App\Domains\Commerce\Models\WalletTransaction::query()->where('user_id', $owner->id)->latest('id')->first()->source_type)->toBe('refund')
        ->and(app(BillingAction::class)->mayFinalise(curScope($workspace, $owner), $course->id))->toBeFalse();
    curWeb()->actingAs($office)->post("/admin/curriculum/billing/{$entitlement->id}/refund")->assertSessionHasErrors('refund');
    expect($balance())->toBe(2000.0);
    curWeb()->actingAs($office)->get('/admin/curriculum/billing')->assertInertia(fn (Inertia\Testing\AssertableInertia $p) => $p->where('entitlements.0.refundable', false));

    // A card purchase is not refunded here.
    $card = CurriculumEntitlement::query()->create(['workspace_id' => $workspace->id, 'course_id' => $course->id, 'kind' => 'course_year', 'status' => 'paid', 'amount' => 1500, 'currency' => 'MVR', 'method' => 'bml', 'tokens' => 0, 'created_by' => $owner->id]);
    curWeb()->actingAs($office)->post("/admin/curriculum/billing/{$card->id}/refund")->assertSessionHasErrors('refund');
    expect($card->fresh()->status)->toBe('paid');
});

it('prunes old outlines and, only where a workspace asks, old documents, keeping each newest; and says so dry', function () {
    Illuminate\Support\Facades\Storage::fake('local');
    [$workspace, $owner] = curWorkspace();
    $subject = curCleanSubject($owner, curCourse($owner));
    $disk = Illuminate\Support\Facades\Storage::disk('local');
    $import = function (string $status, int $daysAgo) use ($workspace, $owner, $subject): CurriculumImport {
        $path = 'curriculum/'.$workspace->id.'/imports/'.$status.$daysAgo.'.docx';
        Illuminate\Support\Facades\Storage::disk('local')->put($path, 'x');
        $i = reviewImport($workspace, $owner, (int) $subject->course_id);
        $i->update(['status' => $status, 'path' => $path]);
        CurriculumImport::query()->whereKey($i->id)->update(['updated_at' => now()->subDays($daysAgo)]);

        return $i->fresh();
    };
    $oldSaved = $import('saved', 40);
    $oldFailed = $import('failed', 31);
    $recent = $import('saved', 5);
    $reading = $import('proposed', 90);

    foreach ([1, 2, 3] as $n) {
        curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/documents", ['format' => 'docx'])->assertSessionHasNoErrors();
    }
    $docs = App\Domains\Curriculum\Models\CurriculumDocument::query()->orderBy('id')->get();
    App\Domains\Curriculum\Models\CurriculumDocument::query()->whereIn('id', $docs->pluck('id'))->update(['created_at' => now()->subDays(100)]);

    $this->artisan('curriculum:prune --dry-run')->expectsOutput('Would remove 2 import files and 0 documents.')->assertSuccessful();
    $disk->assertExists($oldSaved->path);

    $this->artisan('curriculum:prune')->expectsOutput('Removed 2 import files and 0 documents.')->assertSuccessful();
    $disk->assertMissing($oldSaved->path);
    $disk->assertMissing($oldFailed->path);
    $disk->assertExists($recent->path);
    $disk->assertExists($reading->path);
    expect($oldSaved->fresh()->path)->toBe('')->and($oldSaved->fresh()->status)->toBe('saved')
        ->and(App\Domains\Curriculum\Models\CurriculumDocument::query()->count())->toBe(3);   // the workspace keeps documents by default

    $workspace->update(['settings' => ['limits' => ['keep_documents_days' => 30]]]);
    $this->artisan('curriculum:prune')->expectsOutput('Removed 0 import files and 2 documents.')->assertSuccessful();
    expect(App\Domains\Curriculum\Models\CurriculumDocument::query()->pluck('id')->all())->toBe([$docs[2]->id]);   // the newest stays
    $disk->assertMissing($docs[0]->path);
    $disk->assertExists($docs[2]->path);
    expect(collect(app(Illuminate\Console\Scheduling\Schedule::class)->events())->contains(fn ($e) => str_contains($e->command ?? '', 'curriculum:prune')))->toBeTrue();
});
