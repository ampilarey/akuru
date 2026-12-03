<?php

use App\Domains\Commerce\Actions\CreditWalletAction;
use App\Domains\Curriculum\Contracts\WritingAssistant;
use App\Domains\Curriculum\DTOs\AssistantAnswer;
use App\Domains\Curriculum\DTOs\AssistantRequest;
use App\Domains\Curriculum\Models\CurriculumAssistantRun;
use App\Domains\Curriculum\Models\CurriculumDocument;
use App\Domains\Curriculum\Models\CurriculumEntitlement;
use App\Domains\Curriculum\Models\CurriculumMember;
use App\Domains\Curriculum\Models\CurriculumWorkspace;
use App\Domains\Finance\Contracts\PaymentProviderInterface;
use App\Domains\Finance\Events\PaymentConfirmed;
use App\Domains\Finance\Events\PaymentRefunded;
use App\Domains\Finance\Models\Payment;
use App\Domains\Finance\Models\PaymentRefund;
use App\Domains\Finance\Services\Payment\PaymentInitiationResult;
use App\Domains\Finance\Services\Payment\PaymentVerificationResult;
use App\Domains\Identity\Models\User;
use App\Support\Contracts\PdfConverterInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Akuru Curriculum S10 (CURRICULUM_BUILD_SPEC §12): free to fill and
 * preview; a paying workspace pays per course per year for final documents,
 * with an assistant allowance and top-ups. Off until the office sets prices;
 * Akuru's own workspaces never pay; a card unlocks only on the webhook.
 */
uses(RefreshDatabase::class);

function s10Bank(): void
{
    app()->instance(PaymentProviderInterface::class, new class implements PaymentProviderInterface
    {
        public function initiate(Payment $payment, array $context = []): PaymentInitiationResult
        {
            return new PaymentInitiationResult(true, 'https://bml.test/pay/'.$payment->id);
        }

        public function verifyCallback(\Illuminate\Http\Request $request): PaymentVerificationResult
        {
            return new PaymentVerificationResult(verified: false, merchantReference: '', providerReference: null, status: 'failed', rawPayload: [], isConfirmed: false);
        }

        public function queryStatus(string $merchantReference): ?PaymentVerificationResult
        {
            return null;
        }
    });
}

function s10Prices(array $more = []): void
{
    config(['curriculum.billing' => $more + ['enabled' => true, 'currency' => 'MVR', 'price_course_year' => 1500, 'allowance_tokens' => 1000, 'topup_price' => 200, 'topup_tokens' => 500, 'signup_enabled' => false]]);
}

function s10Paying(CurriculumWorkspace $workspace): void
{
    $workspace->update(['settings' => ['billing' => 'paying'] + (array) $workspace->settings]);
}

function s10DocXml(CurriculumDocument $document): string
{
    $path = tempnam(sys_get_temp_dir(), 's10');
    file_put_contents($path, Storage::disk('local')->get($document->path));
    $zip = new ZipArchive;
    $zip->open($path);
    $xml = (string) $zip->getFromName('word/document.xml').(string) $zip->getFromName('word/footer1.xml');
    $zip->close();

    return $xml;
}

it('charges nothing and locks nothing while billing is off, without prices, or for an exempt workspace', function () {
    Storage::fake('local');
    [$workspace, $owner] = curWorkspace();
    $course = curCleanCourse($owner);
    $subject = $course->subjects()->first();

    // Off by default; on without a price is still off; on with a price, an office-opened workspace is exempt.
    foreach ([null, ['enabled' => true, 'price_course_year' => 0], 'prices'] as $state) {
        $state === 'prices' ? s10Prices() : ($state !== null ? config(['curriculum.billing' => $state]) : null);
        curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/documents", ['format' => 'docx'])->assertSessionHasNoErrors();
        $document = CurriculumDocument::query()->latest('id')->first();
        expect($document->checks_snapshot['preview'])->toBeFalse()->and(s10DocXml($document))->not->toContain('PREVIEW');
    }
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/documents", ['format' => 'zip'])->assertSessionHasNoErrors();
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/buy", ['wallet' => true])->assertSessionHasErrors('billing');
    curWeb()->actingAs($owner)->get('/curriculum/usage')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Curriculum/Usage')->where('applies', false)->where('tokens_left', null));
    expect(CurriculumEntitlement::query()->count())->toBe(0);
});

it('gives a paying workspace PDF previews only, and refuses Word and the zip, until the course is paid for', function () {
    Storage::fake('local');
    s10Prices();
    [$workspace, $owner] = curWorkspace();
    s10Paying($workspace);
    $course = curCleanCourse($owner);
    $subject = $course->subjects()->first();

    // A preview is a PDF only: in Word the mark could be deleted by hand.
    $printed = new ArrayObject;
    app()->instance(PdfConverterInterface::class, new class($printed) implements PdfConverterInterface
    {
        public function __construct(private ArrayObject $printed) {}

        public function enabled(): bool
        {
            return true;
        }

        public function fromHtml(string $html): string
        {
            $this->printed[] = $html;

            return '%PDF-1.4 synthetic';
        }
    });
    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/documents", ['format' => 'docx'])->assertSessionHasErrors(['document' => __('curriculum.billing_preview_pdf_only')]);
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/documents", ['format' => 'docx'])->assertSessionHasErrors('document');
    expect(CurriculumDocument::query()->count())->toBe(0);

    curWeb()->actingAs($owner)->post("/curriculum/subjects/{$subject->id}/documents", ['format' => 'pdf'])->assertSessionHasNoErrors();
    $document = CurriculumDocument::query()->sole();
    expect($document->checks_snapshot['preview'])->toBeTrue()->and($document->format)->toBe('pdf')->and($printed[0])->toContain('PREVIEW — not for submission')
        ->toContain('class="preview-mark"')->toContain('.preview-mark { position: fixed;'); // on every printed page
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/documents", ['format' => 'pdf'])->assertSessionHasNoErrors();
    expect(CurriculumDocument::query()->latest('id')->first()->checks_snapshot['preview'])->toBeTrue()->and($printed[1])->toContain('PREVIEW — not for submission');
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/documents", ['format' => 'zip'])->assertSessionHasErrors(['document' => __('curriculum.billing_pay_for_zip')]);
    curWeb()->actingAs($owner)->get("/curriculum/subjects/{$subject->id}")->assertInertia(fn (Assert $p) => $p->where('billing.final', false));
});

it('unlocks a card purchase only on the bank\'s webhook event, once, and locks it again on a full refund', function () {
    Storage::fake('local');
    s10Bank();
    s10Prices();
    [$workspace, $owner, $editor] = curWorkspace();
    s10Paying($workspace);
    $course = curCleanCourse($owner);

    curWeb()->actingAs($editor)->post("/curriculum/courses/{$course->id}/buy", ['wallet' => false])->assertForbidden(); // only the owner buys
    $response = curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/buy", ['wallet' => false]);
    $payment = Payment::query()->sole();
    $response->assertRedirect('https://bml.test/pay/'.$payment->id);
    $entitlement = CurriculumEntitlement::query()->sole();
    expect($entitlement->status)->toBe('pending')->and((float) $payment->amount)->toBe(1500.0)->and($payment->getRawOriginal('payable_type'))->toBe('curriculum_entitlement');

    // Coming back from the bank changes nothing: still previews.
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/documents", ['format' => 'zip'])->assertSessionHasErrors('document');

    event(new PaymentConfirmed($payment->fresh()));
    event(new PaymentConfirmed($payment->fresh()));
    $entitlement->refresh();
    expect($entitlement->status)->toBe('paid')->and($entitlement->ends_on->format('Y-m-d'))->toBe(now()->addYear()->subDay()->format('Y-m-d'));
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/documents", ['format' => 'zip'])->assertSessionHasNoErrors();
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/buy", ['wallet' => false])->assertSessionHasErrors('course');
    curWeb()->actingAs($owner)->get('/curriculum/usage')->assertInertia(fn (Assert $p) => $p->where('courses.0.until', $entitlement->ends_on->format('Y-m-d'))->where('tokens_left', 1000));

    // Another payable's confirmation never touches it.
    event(new PaymentRefunded($payment->fresh(), new PaymentRefund(['amount' => 1500]), false));
    expect($entitlement->fresh()->status)->toBe('paid');
    event(new PaymentRefunded($payment->fresh(), new PaymentRefund(['amount' => 1500]), true));
    expect($entitlement->fresh()->status)->toBe('refunded');
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/documents", ['format' => 'zip'])->assertSessionHasErrors('document');
});

it('pays from the wallet at once, through Commerce, and refuses a short wallet without opening anything', function () {
    s10Prices();
    [$workspace, $owner] = curWorkspace();
    s10Paying($workspace);
    $course = curCourse($owner);

    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/buy", ['wallet' => true])->assertSessionHasErrors();
    expect(CurriculumEntitlement::query()->count())->toBe(0);

    app(CreditWalletAction::class)->execute($owner->id, 2000, 'adjustment', null, 'test');
    curWeb()->actingAs($owner)->post("/curriculum/courses/{$course->id}/buy", ['wallet' => true])->assertSessionHasNoErrors();
    expect(CurriculumEntitlement::query()->sole()->status)->toBe('paid')->and(Payment::query()->count())->toBe(0);
    curWeb()->actingAs($owner)->post('/curriculum/topup', ['wallet' => true])->assertSessionHasNoErrors();
    curWeb()->actingAs($owner)->get('/curriculum/usage')->assertInertia(fn (Assert $p) => $p->where('tokens_left', 1500)->has('entitlements', 2));
});

it('stops offering the assistant when a paying workspace\'s allowance is spent', function () {
    s10Prices();
    [$workspace, $owner] = curWorkspace();
    $subject = curCleanSubject($owner, curCourse($owner));
    app()->instance(WritingAssistant::class, new class implements WritingAssistant
    {
        public function available(): bool
        {
            return true;
        }

        public function ask(AssistantRequest $request): AssistantAnswer
        {
            return new AssistantAnswer(true, ['findings' => []], null, 'stand-in', 1, 1);
        }
    });
    config(['curriculum.assistant.enabled' => true, 'curriculum.assistant.features.check' => true]);

    curWeb()->actingAs($owner)->get("/curriculum/subjects/{$subject->id}")->assertInertia(fn (Assert $p) => $p->where('assistant', ['check']));
    s10Paying($workspace); // paying, nothing bought: no allowance
    curWeb()->actingAs($owner)->get("/curriculum/subjects/{$subject->id}")->assertInertia(fn (Assert $p) => $p->where('assistant', []));
    CurriculumEntitlement::query()->create(['workspace_id' => $workspace->id, 'kind' => 'topup', 'status' => 'paid', 'amount' => 200, 'currency' => 'MVR', 'method' => 'wallet', 'tokens' => 500, 'created_by' => $owner->id]);
    curWeb()->actingAs($owner)->get("/curriculum/subjects/{$subject->id}")->assertInertia(fn (Assert $p) => $p->where('assistant', ['check']));
    CurriculumAssistantRun::query()->create(['workspace_id' => $workspace->id, 'user_id' => $owner->id, 'feature' => 'check', 'provider' => 'claude', 'status' => 'done', 'input_tokens' => 400, 'output_tokens' => 100]);
    curWeb()->actingAs($owner)->get("/curriculum/subjects/{$subject->id}")->assertInertia(fn (Assert $p) => $p->where('assistant', []));
});

it('shows outsiders the public page, and opens a paying workspace by sign-up only while the office allows it', function () {
    $user = User::factory()->create();
    curWeb()->get('/curriculum')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Curriculum/Public')->where('signed_in', false)->where('signup_open', false));
    curWeb()->actingAs($user)->post('/curriculum/start', ['name' => 'Sample Institute', 'own' => true])->assertSessionHasErrors();
    expect(CurriculumWorkspace::query()->count())->toBe(0);

    s10Prices(['signup_enabled' => true]);
    curWeb()->actingAs($user)->get('/curriculum')->assertInertia(fn (Assert $p) => $p->where('signup_open', true)->where('price.course_year', 1500));
    curWeb()->actingAs($user)->post('/curriculum/start', ['name' => 'Sample Institute'])->assertSessionHasErrors('own');
    curWeb()->actingAs($user)->post('/curriculum/start', ['name' => 'Sample Institute', 'own' => true])->assertRedirect('/curriculum');
    $workspace = CurriculumWorkspace::query()->sole();
    expect($workspace->settings['billing'])->toBe('paying')
        ->and(CurriculumMember::query()->where('workspace_id', $workspace->id)->where('user_id', $user->id)->value('role')->value)->toBe('owner');
    curWeb()->actingAs($user)->get('/curriculum')->assertInertia(fn (Assert $p) => $p->component('Curriculum/Home'));
});

it('lets the office see every purchase and make a workspace paying or exempt, and keeps members out', function () {
    s10Prices();
    [$workspace, $owner] = curWorkspace();
    $office = actingSystemAdmin();
    curWeb()->actingAs($office)->post("/admin/curriculum/{$workspace->id}/billing", ['paying' => true])->assertSessionHasNoErrors();
    expect($workspace->fresh()->settings['billing'])->toBe('paying');
    curWeb()->actingAs($office)->get('/admin/curriculum/billing')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Curriculum/Billing')->where('charging', true)->where('totals.paying_workspaces', 1));
    curWeb()->actingAs($office)->post("/admin/curriculum/{$workspace->id}/billing", ['paying' => false]);
    expect($workspace->fresh()->settings['billing'])->toBe('exempt');
    curWeb()->actingAs($owner)->get('/admin/curriculum/billing')->assertForbidden();
    curWeb()->actingAs($owner)->post("/admin/curriculum/{$workspace->id}/billing", ['paying' => false])->assertForbidden();
});

it('speaks three languages about payment', function () {
    foreach (['en', 'dv', 'ar'] as $locale) {
        foreach (['usage_title', 'billing_preview_note', 'billing_preview_pdf_only', 'billing_pay_for_zip', 'public_heading', 'signup_closed', 'billing_status_paid'] as $key) {
            expect(trans("curriculum.{$key}", [], $locale))->not->toBe("curriculum.{$key}");
        }
        expect(trans('knobs.curriculum_price_course_year', [], $locale))->not->toBe('knobs.curriculum_price_course_year');
    }
});

it('marks every page of a preview PDF, and no page of a final one', function () {
    $tree = new App\Domains\Curriculum\Documents\Tree('T', [new App\Domains\Curriculum\Documents\Section([new App\Domains\Curriculum\Documents\Paragraph('Body.')])]);
    $writer = new App\Domains\Curriculum\Documents\HtmlWriter;

    expect($writer->write($tree))->not->toContain('<div class="preview-mark"')
        ->and($writer->write(App\Domains\Curriculum\Documents\Preview::stamp($tree)))->toContain('<div class="preview-mark" aria-hidden="true">PREVIEW — not for submission</div>');
});
