<?php

namespace App\Domains\Admissions\Http\Controllers;

use App\Domains\Admissions\Actions\AnnounceFreeEnrollmentsAction;
use App\Domains\Admissions\Actions\BuildRegistrationPrefillAction;
use App\Domains\Admissions\Actions\ConsumeRegistrationResumeLinkAction;
use App\Domains\Admissions\Actions\EnrollFromRegistrationAction;
use App\Domains\Admissions\Actions\IssueRegistrationResumeLinkAction;
use App\Domains\Admissions\Actions\LearnerIdCardAction;
use App\Domains\Admissions\Actions\RefuseDuplicateEnrollmentAction;
use App\Domains\Admissions\Models\RegistrationFlow;
use App\Domains\Admissions\Services\Enrollment\EnrollmentService;
use App\Domains\Admissions\Support\EnrollmentDetailsValidator;
use App\Domains\Admissions\Support\EnrollmentStatusLabel;
use App\Domains\Admissions\Support\RegistrationPerson;
use App\Domains\Courses\Actions\FindLiveEnrollmentAction;
use App\Domains\Courses\Models\Course;
use App\Domains\Finance\Actions\FindPaymentByReferenceAction;
use App\Domains\Finance\Actions\FindWaitingEnrollmentPaymentAction;
use App\Domains\Finance\Actions\RetryCoursePaymentAction;
use App\Domains\Finance\Services\Payment\PaymentService;
use App\Domains\Identity\Actions\ClaimAccountWithPasswordAction;
use App\Domains\Identity\Actions\CreateRegisteredAccountAction;
use App\Domains\Identity\Actions\FindUserContactAction;
use App\Domains\Identity\Services\AccountResolverService;
use App\Domains\Identity\Services\ContactNormalizer;
use App\Domains\Identity\Services\OtpService;
use App\Domains\Website\Actions\RecordFunnelEventAction;
use App\Http\Requests\Registration\SetPasswordRequest;
use App\Http\Requests\Registration\StartRegistrationRequest;
use App\Http\Requests\Registration\VerifyOtpRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CourseRegistrationController extends PublicRegistrationController
{
    public function __construct(
        protected AccountResolverService $accountResolver,
        protected OtpService $otpService,
        protected ContactNormalizer $normalizer,
        protected EnrollmentService $enrollmentService,
        protected PaymentService $paymentService
    ) {}

    /** New checkout start page — replaces the old register form. */
    public function checkout(Course $course): View|\Illuminate\Http\RedirectResponse
    {
        if (! $course->is_enrollment_open) {
            return view('courses.register', [
                'course' => $course,
                'fee' => $course->getRegistrationFeeAmount(),
                'closed' => true,
            ]);
        }

        app(RecordFunnelEventAction::class)->execute((int) $course->id, 'registration_started');

        // If the user is already logged in, skip the login/register step entirely
        if (auth()->check() && auth()->user()->hasVerifiedContact()) {
            session([
                'pending_selected_course_ids' => [$course->id],
                'pending_term_id' => null,
                'checkout_flow' => 'adult',
            ]);

            return redirect()->route('courses.register.continue');
        }

        return view('courses.checkout', [
            'course' => $course,
            'fee' => $course->getRegistrationFeeAmount(),
        ]);
    }

    /** Password login at checkout — for returning users who know their password. */
    public function checkoutLogin(Request $request, Course $course): RedirectResponse
    {

        $this->ensureEnrollmentOpen($course);
        $request->validate([
            'login_contact' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        // Brute-force protection: max 10 attempts per contact+IP per 15 minutes
        $throttleKey = 'checkout-login:'.sha1($request->input('login_contact').'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            return back()
                ->withInput($request->only('login_contact'))
                ->withErrors(['login_contact' => trans_choice('register.error_too_many_logins', $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60), ['minutes' => $minutes])]);
        }

        $raw = trim($request->input('login_contact'));
        $type = str_contains($raw, '@') ? 'email' : 'mobile';
        $user = app(FindUserContactAction::class)->byValue($type, $this->normalizer->normalize($type, $raw))?->user;

        // Generic error — never reveal whether account exists
        if (! $user || ! $user->password || ! Hash::check($request->input('password'), $user->password)) {
            RateLimiter::hit($throttleKey, 15 * 60);

            return back()->withInput($request->only('login_contact'))->withErrors(['login_contact' => __('register.error_wrong_login')]);
        }

        RateLimiter::clear($throttleKey);
        // The password is the proof; the terms step will not ask for a code too.
        $this->signInProven($user);

        // Carry course into session for the continue form
        session(['pending_course_id' => $course->id, 'pending_selected_course_ids' => [$course->id], 'pending_term_id' => null]);

        // Pre-select flow based on existing profile
        $flow = $user->student ? 'adult' : ($user->courseStudents()->exists() ? 'parent' : null);
        if ($flow) {
            session(['checkout_flow' => $flow]);
        }

        return redirect()->route('courses.register.continue');
    }

    /** A closed course's checkout says so and has no login to continue (slice RG1a). */
    private function ensureEnrollmentOpen(Course $course): void
    {
        if (! $course->is_enrollment_open) {
            throw new HttpResponseException(redirect()->route('courses.checkout.show', $course));
        }
    }

    /** Legacy entry point — kept for backward compatibility. */
    public function show(Course $course): View
    {
        return view('courses.register', [
            'course' => $course,
            'fee' => $course->getRegistrationFeeAmount(),
        ]);
    }

    public function start(StartRegistrationRequest $request): RedirectResponse
    {

        $type = $request->input('contact_type');
        $value = $request->input('contact_value');

        $normalized = $this->normalizer->normalize($type, $value);

        // If this contact already exists + verified → ask the user to log in.
        // An account with no password of its own yet (made by a code, as the
        // phone sign-in makes one) has none to log in with: the code box sends
        // it a code instead, as the phone sign-in does (slice SI1). The new
        // registration's form still goes back, as the contact is taken.
        $existing = app(FindUserContactAction::class)->byValue($type, $normalized, verifiedOnly: true);

        if ($existing && ($request->filled('first_name') || ! $existing->user?->force_password_change)) {
            $course = Course::find($request->input('course_id'));

            return redirect()
                ->route('courses.checkout.show', $course ?? abort(404))
                ->with('existing_account', $value)
                ->withInput(['login_contact' => $value]);
        }

        // ── NEW REGISTRATION path (form includes personal info + password) ──
        if ($request->filled('first_name')) {
            return $this->startNewRegistration($request, $type, $normalized);
        }

        // ── RETURNING USER / OTP LOGIN path ──
        [$user, $contact, $isNew] = $this->accountResolver->resolveOrCreateByContact($type, $normalized);

        $this->otpService->send($contact, 'verify_contact');

        session([
            'pending_contact_id' => $contact->id,
            'pending_user_id' => $user->id,
            'pending_course_id' => $request->input('course_id'),
            'pending_selected_course_ids' => $request->input('course_id') ? [(int) $request->input('course_id')] : [],
            'pending_term_id' => $request->input('term_id'),
            'checkout_flow' => $request->input('flow_type'),
        ]);

        return redirect()->route('courses.register.otp')
            ->with('success', __($type === 'mobile' ? 'register.flash_code_sent_phone' : 'register.flash_code_sent_email'));
    }

    /**
     * A new person's registration: their details checked, held in the
     * session with no account made yet, and a code sent to the contact
     * (part of `start`, split out with NEXT_WORK_PLAN H6a; unchanged).
     */
    private function startNewRegistration(StartRegistrationRequest $request, string $type, string $normalized): RedirectResponse
    {
        $request->validate(RegistrationPerson::ACCOUNT_RULES);

        if ($missing = RegistrationPerson::missingIdDocument($request->all())) {
            return back()->withErrors($missing)->withInput();
        }

        $flowType = $request->input('flow_type') ?: 'adult';
        if ($flowType === 'adult' && \Carbon\Carbon::parse($request->dob)->age < 18) {
            return back()->withInput()
                ->withErrors(['dob' => __('register.error_adult_or_parent')]);
        }

        $emailNorm = $request->filled('email') ? $this->normalizer->normalizeEmail($request->email) : null;

        // Store full registration data in session — NO account created yet
        session([
            'reg_pending_data' => RegistrationPerson::pending($request->all(), $type, $normalized, $emailNorm, $flowType, Hash::make($request->password)),
            'pending_course_id' => $request->input('course_id'),
            'pending_selected_course_ids' => $request->input('course_id') ? [(int) $request->input('course_id')] : [],
            'pending_term_id' => $request->input('term_id'),
            'checkout_flow' => $flowType,
        ]);

        $startedCourseId = (int) $request->input('course_id');
        if ($startedCourseId > 0) {
            app(RecordFunnelEventAction::class)->execute($startedCourseId, 'registration_started');
        }

        // Send OTP via cache — no UserContact created yet
        $this->otpService->sendForNewRegistration($type, $normalized);

        return redirect()->route('courses.register.otp')
            ->with('success', __($type === 'mobile' ? 'register.flash_code_sent_phone' : 'register.flash_code_sent_email'));
    }

    public function otpForm(Request $request): View|RedirectResponse
    {
        $pendingReg = session('reg_pending_data');

        if ($pendingReg) {
            return view('courses.register-otp', [
                'contact' => null,
                'contactType' => $pendingReg['contact_type'],
                'contactDisplay' => $this->maskContact($pendingReg['contact_type'], $pendingReg['contact_value']),
                'isNewReg' => true,
            ]);
        }

        if (! session('pending_contact_id')) {
            return redirect()->route('public.courses.index')->with('error', __('register.error_session_restart'));
        }

        $contact = app(FindUserContactAction::class)->byId(session('pending_contact_id'));
        if (! $contact) {
            return redirect()->route('public.courses.index')->with('error', __('register.error_session'));
        }

        return view('courses.register-otp', [
            'contact' => $contact,
            'contactType' => $contact->type,
            'contactDisplay' => $this->maskContact($contact->type, $contact->value),
            'isNewReg' => false,
        ]);
    }

    public function verify(VerifyOtpRequest $request): RedirectResponse
    {

        $pendingReg = session('reg_pending_data');

        if ($pendingReg) {
            // ── New registration: verify cache OTP then create account ──
            $this->otpService->verifyForNewRegistration($pendingReg['contact_type'], $pendingReg['contact_value'], $request->input('code'));

            $user = app(CreateRegisteredAccountAction::class)->execute($pendingReg);

            session()->forget('reg_pending_data');
            session(['checkout_flow' => $pendingReg['flow_type'] ?? 'adult']);

            $this->signInProven($user);
            $this->notifyAdminNewRegistration($user);

            return redirect()->route('courses.register.continue');
        }

        // ── Returning user / OTP login ──
        $contactId = session('pending_contact_id');
        if (! $contactId) {
            return redirect()->route('public.courses.index')->with('error', __('register.error_session'));
        }

        $contact = app(FindUserContactAction::class)->byIdOrFail($contactId);
        $this->otpService->verify($contact, 'verify_contact', $request->input('code'));

        $contact->update(['verified_at' => now()]);

        $user = $contact->user;

        if ($user->force_password_change) {
            return $this->sendToSetPassword($user);
        }

        $this->signInProven($user);

        return redirect()->route('courses.register.continue');
    }

    public function resendNewRegistrationOtp(Request $request): RedirectResponse
    {
        $pendingReg = session('reg_pending_data');
        if (! $pendingReg) {
            return redirect()->route('public.courses.index')->with('error', __('register.error_session_restart'));
        }

        $this->otpService->sendForNewRegistration($pendingReg['contact_type'], $pendingReg['contact_value']);

        return back()->with('success', __('register.flash_code_resent'));
    }

    private function maskContact(string $type, string $value): string
    {
        if ($type === 'mobile') {
            return '****'.substr($value, -4);
        }
        $parts = explode('@', $value);
        $name = $parts[0] ?? '';
        $domain = $parts[1] ?? '';

        return substr($name, 0, 2).str_repeat('*', max(2, strlen($name) - 2)).'@'.$domain;
    }

    public function passwordForm(Request $request): View|RedirectResponse
    {
        if (! session('pending_contact_id') || ! session('pending_user_id')) {
            return redirect()->route('public.courses.index')->with('error', __('register.error_session'));
        }

        if (! $this->otpWasVerifiedFor((int) session('pending_user_id'))) {
            return redirect()->route('courses.register.otp')
                ->with('error', __('register.error_code_first'));
        }

        return view('courses.register-set-password');
    }

    public function setPassword(SetPasswordRequest $request): RedirectResponse
    {

        $userId = session('pending_user_id');
        if (! $userId) {
            return redirect()->route('public.courses.index')->with('error', __('register.error_session'));
        }

        // Knowing a phone number is not authentication. `pending_user_id` says
        // *which* account the funnel is about; it does not say anybody proved
        // they own it, because `start` sets it when the code is sent rather
        // than when it is entered.
        if (! $this->otpWasVerifiedFor((int) $userId)) {
            return redirect()->route('courses.register.otp')
                ->with('error', __('register.error_code_first'));
        }

        $request->validate(RegistrationPerson::ACCOUNT_RULES);

        if ($missing = RegistrationPerson::missingIdDocument($request->all())) {
            return back()->withErrors($missing)->withInput();
        }

        // If a course is pending AND this is an adult self-enrollment, we already have
        // all student data from the profile form — skip register-continue.
        // For parent/guardian flow the child's details are NOT on this form,
        // so we must always send them to register-continue to fill in the child's data.
        $courseIds = session('pending_selected_course_ids', []);
        // session('checkout_flow') is often "" (empty string) because the hidden input
        // is never populated on new-account checkout — treat falsy as 'adult'.
        $selfEnrolling = ! empty($courseIds) && (session('checkout_flow') ?: 'adult') === 'adult';

        // Refused before the account is claimed (slice RG1b). The claim spends
        // the code, so a refusal after it left the account made and signed in
        // behind a form whose next send could only go back to the code page:
        // a mistyped year of birth could not be corrected.
        if ($selfEnrolling && ($refusal = app(RefuseDuplicateEnrollmentAction::class)->forSelfEnrolment($request->all(), $courseIds)) !== null) {
            return back()->withInput()->withErrors($refusal);
        }

        $user = app(ClaimAccountWithPasswordAction::class)->execute((int) $userId, $request->all());

        // Spent. One verification authorises one password write, so a second
        // POST cannot reuse it.
        session()->forget('otp_verified_user_id');

        Auth::login($user);

        // Notify super admins via SMS about new registration
        $this->notifyAdminNewRegistration($user);

        if ($selfEnrolling) {
            return $this->stageSelfEnrolment($request, $user, $courseIds);
        }

        // Parent flow (or adult with no pending courses) → must fill in enrollment form
        return redirect()->route('courses.register.continue');
    }

    /**
     * An adult who just claimed their account and is enrolling themselves:
     * their details held for the enrolment, and on to the terms and the
     * code (part of `setPassword`, split out with NEXT_WORK_PLAN H6a;
     * unchanged).
     *
     * @param  list<int>  $courseIds
     */
    private function stageSelfEnrolment(SetPasswordRequest $request, object $user, array $courseIds): RedirectResponse
    {
        session([
            'enroll_pending_data' => RegistrationPerson::studentData($request->all()),
            'enroll_pending_flow' => 'adult',
            'enroll_pending_course_ids' => $courseIds,
            'enroll_pending_term_id' => session('pending_term_id'),
            'enroll_pending_email' => $request->filled('email') ? $this->normalizer->normalizeEmail($request->email) : '',
            'enroll_pending_student_mode' => 'new',
        ]);

        // Store contact for OTP — do NOT send yet; user reads T&C first then clicks "Send OTP"
        $mobileContact = $user->contacts()->where('type', 'mobile')->whereNotNull('verified_at')->first();
        if ($mobileContact) {
            session(['enroll_otp_contact_id' => $mobileContact->id]);
        }
        session()->forget('enroll_otp_sent');

        return redirect()->route('courses.register.enroll.otp')
            ->with('success', __('register.flash_account_ready'));
    }

    protected function notifyAdminNewRegistration(\App\Domains\Identity\Models\User $user): void
    {
        try {
            $admins = \App\Domains\Identity\Models\User::role(['super_admin', 'admin'])->get();
            $mobile = $user->contacts()->where('type', 'mobile')->value('value')
                ?? $user->phone ?? 'N/A';
            $name = $user->name ?? 'Unknown';
            $id = $user->national_id ?? $user->passport ?? 'N/A';
            $time = now()->format('d M Y, g:i A');

            $message = "[Akuru] New registration: {$name} ({$mobile})";

            foreach ($admins as $admin) {
                $adminMobile = $admin->contacts()->where('type', 'mobile')->value('value')
                    ?? $admin->phone ?? null;
                if ($adminMobile) {
                    app(\App\Domains\Notifications\Contracts\SmsSenderInterface::class)->sendSms($adminMobile, $message);
                }
            }
        } catch (\Throwable) {
            // non-critical — never block registration
        }
    }

    public function continueForm(Request $request): View|RedirectResponse
    {

        $user = $request->user() ?: $this->verifiedPendingUser();
        if (! $user) {
            return redirect()->route('public.courses.index')->with('error', __('register.error_session'));
        }

        if (! $user->hasVerifiedContact()) {
            return redirect()->route('public.courses.index')->with('error', __('register.error_verify_first'));
        }

        if (! $request->user()) {
            Auth::login($user);
        }

        $courseIds = session('pending_selected_course_ids', []);
        $courses = Course::whereIn('id', $courseIds)->get();
        if ($courses->isEmpty() && session('pending_course_id')) {
            $course = Course::find(session('pending_course_id'));
            if ($course) {
                $courses = collect([$course]);
                $courseIds = [$course->id];
            }
        }

        if ($courses->isEmpty()) {
            return redirect()->route('public.courses.index')->with('error', __('register.error_no_course'));
        }

        return view('courses.register-continue', [
            'user' => $user,
            'courses' => $courses,
            'courseIds' => $courseIds,
            'termId' => session('pending_term_id'),
            // Pre-filled from the learner profile (unified Student first), the children, and the flow chosen at checkout.
            ...app(BuildRegistrationPrefillAction::class)->execute($user, session('checkout_flow')),
            // Whether confirming here goes straight on, or one code is still asked (STATUS §5oc).
            'proven' => $this->contactRecentlyProven((int) $user->id),
        ]);
    }

    public function enroll(Request $request): RedirectResponse
    {

        $user = $this->registrant($request, 'register.error_session_restart');
        if ($user instanceof RedirectResponse) {
            return $user;
        }
        if (! $request->user()) {
            Auth::login($user);
        }

        $flow = $request->input('flow', 'adult');

        // One code per registration (STATUS §5oc). Someone who proved their
        // contact or password in this session a moment ago accepts the terms
        // on this form and goes straight on; asking for a second code to
        // confirm what they just proved was the funnel's second OTP round.
        $proven = $this->contactRecentlyProven((int) $user->id);
        if ($proven && ! $request->boolean('terms_accepted')) {
            return back()->withInput()->withErrors(['terms_accepted' => __('register.error_terms')]);
        }

        $chosen = $this->chosenCourses($request);
        if ($chosen instanceof RedirectResponse) {
            return $chosen;
        }
        [$courseIds, $termId] = $chosen;

        // ── Validate student data fields FIRST ───────────────────────────────
        $data = $this->enrollmentDetails($request, $flow);
        if ($data instanceof RedirectResponse) {
            return $data;
        }

        // ── ALL duplicate checks happen here, before OTP is ever sent ─────────
        $refusal = app(RefuseDuplicateEnrollmentAction::class)->forEnrollment((int) $user->id, $user->student?->id, $flow, $request->input('student_mode'), $data, $courseIds);
        if ($refusal !== null) {
            return back()->withInput()->withErrors($refusal);
        }

        if ($stop = $this->waitingPayment($user, $courseIds) ?? $this->stashIdCard($request, $user, $flow, $data)) {
            return $stop;
        }

        $this->stageEnrollment($request, $flow, $data, $courseIds, $termId);

        if ($proven) {
            return $this->processEnrollmentFromSession($user, viaCode: false);
        }

        return $this->awaitEnrollmentCode($user);
    }

    /**
     * Guard: an un-confirmed payment already waiting for these courses
     * (deferred enrolment) — no second payment record for the same user and
     * courses; on to the last page, which says so. Part of `enroll`, split
     * out with NEXT_WORK_PLAN H6a; unchanged.
     *
     * @param  list<int>  $courseIds
     */
    private function waitingPayment(object $user, array $courseIds): ?RedirectResponse
    {
        if (! $waiting = app(FindWaitingEnrollmentPaymentAction::class)->execute((int) $user->id, $courseIds)) {
            return null;
        }
        session(['pending_payment_ref' => $waiting]);
        $this->clearEnrollPendingSession();

        return redirect()->route('courses.register.complete')->with('info', __('register.info_payment_waiting'));
    }

    /**
     * COMMERCE_PARITY_PLAN P3: the learner's ID card, both sides (a child's
     * own), kept for the enrolment; a bad file sends the form back, a
     * missing one never holds the enrolment up. Part of `enroll`, split out
     * with NEXT_WORK_PLAN H6a; unchanged.
     *
     * @param  array<string, mixed>  $data
     */
    private function stashIdCard(Request $request, object $user, string $flow, array $data): ?RedirectResponse
    {
        $learnerId = $flow === 'adult' ? $user->student?->id : ($request->input('student_mode') === 'existing' ? (int) ($data['student_id'] ?? 0) : null);
        $idErrors = app(LearnerIdCardAction::class)->stash((int) $user->id, $learnerId ?: null, $request->file('id_front'), $request->file('id_back'));

        return $idErrors ? back()->withInput()->withErrors($idErrors) : null;
    }

    /**
     * The person on the enrolment form: signed in, or the account the code
     * just proved, with a verified contact; else back to the courses with
     * why. The caller signs a proved account in (the session register names
     * `enroll`). Part of `enroll`, split out with NEXT_WORK_PLAN
     * H6a; unchanged.
     */
    private function registrant(Request $request, string $sessionError): object
    {
        $user = $request->user() ?: $this->verifiedPendingUser();
        if (! $user) {
            return redirect()->route('public.courses.index')->with('error', __($sessionError));
        }
        if (! $user->hasVerifiedContact()) {
            return redirect()->route('public.courses.index')->with('error', __('register.error_verify_first'));
        }

        return $user;
    }

    /**
     * Signed in a while ago: one code confirms it is still them. The code is
     * not sent yet — they read the terms and press *Send* (part of `enroll`,
     * NEXT_WORK_PLAN H6a; unchanged).
     */
    private function awaitEnrollmentCode(object $user): RedirectResponse
    {
        $mobileContact = $user->contacts()->where('type', 'mobile')->whereNotNull('verified_at')->first();
        if ($mobileContact) {
            session(['enroll_otp_contact_id' => $mobileContact->id]);
        }
        session()->forget('enroll_otp_sent');

        return redirect()->route('courses.register.enroll.otp');
    }

    /**
     * The courses and term the enrolment form names, checked: real courses,
     * a real term, and enrolment still open in each — posted by hand or
     * closed since the form opened, nothing is enrolled (slice RG1a). Part
     * of `enroll`, split out with NEXT_WORK_PLAN H6a; unchanged.
     *
     * @return array{0: list<int>, 1: ?int}|RedirectResponse
     */
    private function chosenCourses(Request $request): array|RedirectResponse
    {
        $courseValidator = Validator::make($request->all(), [
            'course_ids' => ['required', 'array', 'min:1'],
            'course_ids.*' => ['integer', 'exists:courses,id'],
            'term_id' => ['nullable', 'integer', 'exists:terms,id'],
        ]);
        if ($courseValidator->fails()) {
            return back()->withErrors($courseValidator)->withInput();
        }
        $courseIds = $courseValidator->validated()['course_ids'];
        if (($closed = app(FindLiveEnrollmentAction::class)->firstClosedTitle($courseIds)) !== null) {
            return back()->withInput()->withErrors(['course_ids' => __('register.error_closed_named', ['course' => $closed])]);
        }
        $termId = ($request->input('term_id') !== '' && $request->input('term_id') !== null)
            ? (int) $request->input('term_id') : null;

        return [$courseIds, $termId];
    }

    /**
     * The learner's details on the enrolment form, validated; a failure goes
     * back to the form with what was typed (part of `enroll`, NEXT_WORK_PLAN
     * H6a; the rules are EnrollmentDetailsValidator's).
     *
     * @return array<string, mixed>|RedirectResponse
     */
    private function enrollmentDetails(Request $request, string $flow): array|RedirectResponse
    {
        $validator = EnrollmentDetailsValidator::make($request->all(), $flow);

        return $validator->fails() ? back()->withErrors($validator)->withInput() : $validator->validated();
    }

    /**
     * What the enrolment form said, held in the session until the terms are
     * accepted and, where asked, the code entered. Part of `enroll`, split
     * out with NEXT_WORK_PLAN H6a; unchanged.
     *
     * @param  array<string, mixed>  $data
     * @param  list<int>  $courseIds
     */
    private function stageEnrollment(Request $request, string $flow, array $data, array $courseIds, ?int $termId): void
    {
        session([
            'enroll_pending_data' => $data,
            'enroll_pending_flow' => $flow,
            'enroll_pending_course_ids' => $courseIds,
            'enroll_pending_term_id' => $termId,
            'enroll_pending_email' => trim((string) $request->input('email', '')),
            'enroll_pending_student_mode' => $request->input('student_mode'),
            'enroll_pending_child_password' => $flow === 'parent' && $request->input('student_mode') === 'new'
                                               ? $request->input('child_password')
                                               : null,
        ]);

        if ($request->boolean('terms_accepted')) {
            session(['enroll_terms_accepted' => true]);
        }
    }

    /** Show enrollment consent OTP page */
    public function enrollOtpForm(Request $request): View|RedirectResponse
    {
        if (! session('enroll_pending_course_ids')) {
            return redirect()->route('public.courses.index')->with('error', __('register.error_session_restart'));
        }

        $user = $request->user();
        $courseIds = session('enroll_pending_course_ids', []);
        $courses = Course::whereIn('id', $courseIds)->get();
        $totalFee = $courses->sum(fn ($c) => $c->fee ?? 0);

        // All verified contacts the user can receive an OTP on
        $availableContacts = $user
            ? $user->contacts()->whereNotNull('verified_at')->get()
            : collect();

        // Ensure session contact is one of the available contacts; default to mobile → email
        $currentContactId = session('enroll_otp_contact_id');
        if (! $currentContactId || ! $availableContacts->contains('id', $currentContactId)) {
            $preferred = $availableContacts->firstWhere('type', 'mobile')
                      ?? $availableContacts->first();
            if ($preferred) {
                session(['enroll_otp_contact_id' => $preferred->id]);
                $currentContactId = $preferred->id;
            }
        }

        $contact = $availableContacts->firstWhere('id', $currentContactId);

        $maskedContact = $contact
            ? $this->maskContact($contact->type, $contact->value)
            : __('register.your_contact');

        // Pre-compute masked values for all contacts so the view doesn't need controller methods
        $contactsForDisplay = $availableContacts->map(fn ($c) => (object) [
            'id' => $c->id,
            'type' => $c->type,
            'masked' => $this->maskContact($c->type, $c->value),
        ]);

        $otpSent = (bool) session('enroll_otp_sent');

        return view('courses.register-enroll-confirm', compact(
            'courses', 'totalFee', 'maskedContact', 'otpSent',
            'availableContacts', 'currentContactId', 'contactsForDisplay'
        ) + ['termsAccepted' => (bool) session('enroll_terms_accepted')]);
    }

    /** Verify enrollment consent OTP + T&C → process enrollment */
    public function enrollConfirm(Request $request): RedirectResponse
    {
        $request->validate([
            'otp_code' => ['required', 'string', 'size:6'],
            'terms_accepted' => ['accepted'],
        ], [
            'terms_accepted.accepted' => __('register.error_terms'),
        ]);

        if (! session('enroll_pending_course_ids')) {
            return redirect()->route('public.courses.index')->with('error', __('register.error_session_restart'));
        }

        // OTP verification is always required
        $contactId = session('enroll_otp_contact_id');
        if (! $contactId) {
            return redirect()->route('public.courses.index')
                ->with('error', __('register.error_session_restart'));
        }
        $contact = app(FindUserContactAction::class)->byId($contactId);
        if (! $contact) {
            return redirect()->route('public.courses.index')
                ->with('error', __('register.error_contact_missing'));
        }
        try {
            $this->otpService->verify($contact, 'login', $request->otp_code);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        $user = $request->user();
        if (! $user) {
            return redirect()->route('public.courses.index')->with('error', __('register.error_session'));
        }

        return $this->processEnrollmentFromSession($user);
    }

    /** Send (or resend) enrollment OTP — triggered by user clicking "Send OTP" button */
    public function enrollResendOtp(Request $request): RedirectResponse
    {

        // Allow switching contact before or after OTP is sent
        if ($request->filled('contact_id')) {
            $chosen = $request->user()?->contacts()
                ->whereNotNull('verified_at')
                ->where('id', (int) $request->input('contact_id'))
                ->first();
            if ($chosen) {
                session(['enroll_otp_contact_id' => $chosen->id, 'enroll_otp_sent' => false]);
                session()->forget('enroll_otp_sent_before');
            }
        }

        $contactId = session('enroll_otp_contact_id');

        // Session expired — redirect to enrollment form, not homepage
        if (! $contactId) {
            return redirect()->route('courses.register.continue')->with('error', __('register.error_session_form'));
        }

        $contact = app(FindUserContactAction::class)->byId($contactId);
        if (! $contact) {
            $this->clearEnrollPendingSession();

            return redirect()->route('courses.register.continue')->with('error', __('register.error_contact_missing'));
        }

        try {
            $this->otpService->send($contact, 'login');
            session(['enroll_otp_sent' => true]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        $isResend = session('enroll_otp_sent_before');
        session(['enroll_otp_sent_before' => true]);

        $msg = $isResend
            ? __('register.flash_code_resent')
            : __($contact->type === 'email' ? 'register.flash_code_sent_email' : 'register.flash_code_sent_phone');

        return redirect()->route('courses.register.enroll.otp')->with('success', $msg);
    }

    /** Process enrollment from session data (called after OTP consent) */
    protected function processEnrollmentFromSession(\App\Domains\Identity\Models\User $user, bool $viaCode = true): RedirectResponse
    {

        $this->saveOptionalEmail($user, (string) session('enroll_pending_email', ''));

        // P4.2: enroll FIRST for free and paid alike — EnrollmentService creates
        // pending enrollments (payment_status pending when a fee applies) plus one
        // consolidated Payment with PaymentItem rows, the same shape the engine
        // checkout uses. The BML webhook activates them through the
        // PaymentConfirmed listener; nothing is created inside the webhook.
        try {
            $result = app(EnrollFromRegistrationAction::class)->execute(
                $user, session('enroll_pending_flow', 'adult'), session('enroll_pending_student_mode'), session('enroll_pending_data', []),
                session('enroll_pending_course_ids', []), session('enroll_pending_term_id'), session('enroll_pending_child_password'),
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            if (! $viaCode) {
                // Straight from the form: back to it, with what they typed.
                return back()->withInput()->withErrors($e->errors());
            }
            $this->resendEnrollCode();

            return redirect()->route('courses.register.enroll.otp')
                ->withErrors($e->errors())
                ->with('info', __('register.flash_new_code_below'));
        }

        if (empty($result->createdEnrollments) && ! $result->hasPaymentsPending()) {
            return $this->alreadyEnrolled($result);
        }

        // COMMERCE_PARITY_PLAN P3: file the stashed ID card against the learner the enrolment made.
        app(LearnerIdCardAction::class)->attach((int) $user->id, $result->createdEnrollments[0]->unified_student_id ?? null);
        // Free enrollments announce now; paid ones announce from the webhook
        // once the money is real (rule 12 — never announce before
        // confirmation). Which enrollments qualify, and telling anyone about
        // them, both belong in the Action: §41 says enrollment code must not
        // call notification classes, and rule 5 says a controller does not hold
        // the rule either.
        app(AnnounceFreeEnrollmentsAction::class)->execute((int) $user->id, $result->createdEnrollments);

        // Paid courses: redirect to BML for the consolidated payment.
        if ($result->hasPaymentsPending()) {
            return $this->goToPayment($result->getConsolidatedPayment());
        }

        $this->clearEnrollPendingSession();
        $this->clearPendingSession();

        return redirect()->route('courses.register.complete')->with('enrollments', $result->allEnrollments());
    }

    /** The optional email given on the form, kept as an unverified contact if the account has none (part of `processEnrollmentFromSession`, NEXT_WORK_PLAN H6a; unchanged). */
    private function saveOptionalEmail(object $user, string $emailInput): void
    {
        if ($emailInput && filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
            $normalized = $this->normalizer->normalize('email', $emailInput);
            if (! $user->contacts()->where('type', 'email')->exists()) {
                $user->contacts()->create(['type' => 'email', 'value' => $normalized, 'is_primary' => false, 'verified_at' => null]);
            }
        }
    }

    /** Nothing new was enrolled and nothing waits on a payment: say what they already have (part of `processEnrollmentFromSession`, NEXT_WORK_PLAN H6a; unchanged). */
    private function alreadyEnrolled(\App\Domains\Admissions\Services\Enrollment\EnrollmentResult $result): RedirectResponse
    {
        $this->clearEnrollPendingSession();
        $this->clearPendingSession();

        $msg = __('register.error_already_enrolled_any');
        if (! empty($result->existingEnrollments)) {
            $e = $result->existingEnrollments[0];
            $e->loadMissing('course');
            $courseTitle = $e->course?->title ?? '';
            $status = EnrollmentStatusLabel::for((string) $e->status, $e->payment_status);
            $msg = $courseTitle ? __('register.error_already_enrolled', ['course' => $courseTitle, 'status' => $status]) : __('register.error_already_enrolled_status', ['status' => $status]);
        }

        return redirect()->route('my.enrollments')->with('info', $msg);
    }

    /** The bank, for the enrolment's one payment; if it cannot be reached, the complete page says so (part of `processEnrollmentFromSession`, NEXT_WORK_PLAN H6a; unchanged). */
    private function goToPayment(object $payment): RedirectResponse
    {
        $init = $this->paymentService->initiatePayment($payment, [
            'return_url' => route('payments.bml.return').'?ref='.$payment->merchant_reference,
        ]);

        \Illuminate\Support\Facades\Log::info('BML enroll-first initiation', [
            'payment_id' => $payment->id,
            'success' => $init->success,
            'has_redirect_url' => ! empty($init->redirectUrl),
            'error' => $init->error ?? null,
        ]);

        session(['pending_payment_ref' => $payment->merchant_reference]);
        $this->clearEnrollPendingSession();

        if ($init->success && $init->redirectUrl) {
            return redirect()->away($init->redirectUrl);
        }

        // BML initiation failed — enrollment + payment exist, no redirect available
        $this->clearPendingSession();
        session(['pending_payment_ref' => $payment->merchant_reference]);

        return redirect()->route('courses.register.complete')
            ->with('error', __('register.error_gateway', ['button' => __('register.proceed_to_payment')]));
    }

    protected function notifyAdminNewEnrollment(\App\Domains\Identity\Models\User $user, $enrollments): void
    {
        try {
            $admins = \App\Domains\Identity\Models\User::role(['super_admin', 'admin'])->get();
            foreach (collect($enrollments)->filter() as $enrollment) {
                $enrollment->loadMissing('course');
                $courseName = $enrollment->course?->title ?? 'Unknown';
                $fee = $enrollment->course?->fee ?? 0;
                $name = $user->name ?? 'Unknown';
                $mobile = $user->contacts()->where('type', 'mobile')->value('value') ?? 'N/A';
                $feeText = $fee > 0 ? " MVR {$fee}" : ' Free';
                $message = "[Akuru] Enrollment: {$name} → {$courseName} ({$feeText})";
                foreach ($admins as $admin) {
                    $adminMobile = $admin->contacts()->where('type', 'mobile')->value('value') ?? $admin->phone ?? null;
                    if ($adminMobile) {
                        app(\App\Domains\Notifications\Contracts\SmsSenderInterface::class)->sendSms($adminMobile, $message);
                    }
                }
            }
        } catch (\Throwable) {
        }
    }

    protected function clearEnrollPendingSession(): void
    {
        session()->forget(['enroll_pending_data', 'enroll_pending_flow', 'enroll_pending_course_ids', 'enroll_pending_term_id', 'enroll_pending_email', 'enroll_pending_student_mode', 'enroll_pending_child_password', 'enroll_otp_contact_id', 'enroll_otp_sent', 'enroll_otp_sent_before', 'enroll_terms_accepted']);
    }

    public function complete(Request $request): View|RedirectResponse
    {
        $enrollments = session('enrollments');
        $paymentRef = session('pending_payment_ref');

        if (! $enrollments && ! $paymentRef) {
            return redirect()->route('public.courses.index')->with('error', __('register.error_no_enrollment'));
        }

        $enrollments = $enrollments ?? [];
        $paymentIdForStatus = null;
        $showProceedToPayment = false;
        if ($paymentRef) {
            $payment = app(FindPaymentByReferenceAction::class)->execute((string) $paymentRef);
            if ($payment) {
                $paymentIdForStatus = $payment->id;
                $showProceedToPayment = ! in_array($payment->status ?? '', ['confirmed', 'paid'], true);
                foreach ($payment->items as $item) {
                    $enrollments[] = $item->enrollment;
                }
            } else {
                $showProceedToPayment = true;
            }
        }

        $this->clearPendingSession();

        $enrollments = collect($enrollments)->filter()->unique('id')->values();

        return view('courses.register-complete', [
            'enrollments' => $enrollments,
            // KNOWN_ISSUES: what happens next is the course's own — an office approval only where the course asks for one.
            'needsApproval' => Course::query()->whereIn('id', $enrollments->pluck('course_id'))->where('requires_admin_approval', true)->exists(),
            'paymentRef' => $paymentRef,
            'paymentIdForStatus' => $paymentIdForStatus,
            // Pulled, not read: the page says it with its button, and the layout would say it again (slice RG1c).
            'paymentError' => session()->pull('error'),
            'showProceedToPayment' => $showProceedToPayment,
        ]);
    }

    /**
     * Resume a registration that may have lost session state.
     * Accepts ?flow=<uuid> or finds the latest active flow for the authenticated user.
     */
    /**
     * Send a link to finish later (C16 slice N5). Offered on the continue
     * form, to a person who has proved their contact in this session or is
     * signed in; goes to their verified contact, mobile first.
     */
    public function sendResumeLink(Request $request): RedirectResponse
    {
        $user = $request->user() ?: $this->verifiedPendingUser();
        if (! $user) {
            return redirect()->route('public.courses.index')->with('error', __('register.error_session_restart'));
        }
        $courseIds = array_values(array_filter(array_map('intval', (array) session('pending_selected_course_ids', []))));
        if ($courseIds === [] && session('pending_course_id')) {
            $courseIds = [(int) session('pending_course_id')];
        }
        if ($courseIds === []) {
            return back()->with('error', __('register.error_no_course'));
        }
        $contact = $user->contacts()->whereNotNull('verified_at')->orderByRaw("CASE WHEN type = 'mobile' THEN 0 ELSE 1 END")->first();
        if (! $contact) {
            return back()->with('error', __('register.error_verify_first'));
        }

        app(IssueRegistrationResumeLinkAction::class)->execute((int) $user->id, (int) $contact->id, (string) $contact->type, (string) $contact->value, [
            'course_ids' => $courseIds,
            'term_id' => session('pending_term_id'),
            'checkout_flow' => session('checkout_flow'),
            'course_titles' => Course::whereIn('id', $courseIds)->pluck('title')->all(),
        ]);

        return back()->with('success', __('register.flash_link_sent', ['contact' => $contact->value]));
    }

    /**
     * Open a resume link (C16 slice N5): single-use and good for a day. The
     * flow's courses come back into the session and a fresh code is sent to
     * the contact the link went to; the person then verifies as a returning
     * user does. The link itself signs nobody in, so a forwarded or leaked
     * link is worth nothing without the phone or inbox it was sent to.
     */
    public function resume(Request $request): RedirectResponse
    {
        $flow = app(ConsumeRegistrationResumeLinkAction::class)->execute($request->query('flow'), $request->query('t'));

        if (! $flow || ! $flow->contact_id || ! $flow->user_id) {
            return redirect()->route('public.courses.index')
                ->with('error', __('register.error_link_used'));
        }

        $payload = $flow->payload ?? [];
        session([
            'pending_selected_course_ids' => array_values(array_map('intval', $payload['course_ids'] ?? [])),
            'pending_course_id' => $payload['course_ids'][0] ?? null,
            'pending_term_id' => $payload['term_id'] ?? null,
            'checkout_flow' => $payload['checkout_flow'] ?? null,
            'pending_contact_id' => $flow->contact_id,
            'pending_user_id' => $flow->user_id,
        ]);
        session()->forget('otp_verified_user_id');

        $contact = app(FindUserContactAction::class)->byId($flow->contact_id);
        if ($contact) {
            try {
                $this->otpService->send($contact, 'verify_contact');
            } catch (ValidationException $e) {
                // Rate-limited: the form still opens, and says how long to wait.
                return redirect()->route('courses.register.otp')->withErrors($e->errors());
            }
        }

        return redirect()->route('courses.register.otp')
            ->with('info', __('register.flash_welcome_back'));
    }

    /**
     * Retry payment for an existing enrollment whose payment failed or expired.
     * Accepts ?ref=<merchant_reference> or ?flow=<uuid>.
     */
    public function retryPayment(Request $request): RedirectResponse
    {

        $user = $request->user();
        if (! $user) {
            return redirect()->route('public.courses.index')->with('error', __('register.error_login_to_pay'));
        }

        // By reference, else through the registration flow's payment.
        $flowUuid = $request->query('flow');
        $ref = $request->query('ref');
        $sessionRef = session('pending_payment_ref');
        $retry = app(RetryCoursePaymentAction::class)->execute(
            is_string($ref) ? $ref : null,
            is_string($flowUuid) && $flowUuid !== '' ? fn () => RegistrationFlow::findResumable($flowUuid, $user->id)?->payment_id : null,
            (int) $user->id,
            is_string($sessionRef) ? $sessionRef : null,
        );

        return match ($retry['state']) {
            'missing' => redirect()->route('public.courses.index')->with('error', __('register.error_payment_missing')),
            // If already confirmed, go straight to complete
            'confirmed' => redirect()->route('courses.register.complete')->with('success', __('register.flash_already_paid')),
            'redirect' => tap(redirect()->away($retry['url']), fn () => session(['pending_payment_ref' => $retry['reference']])),
            default => redirect()->route('public.courses.index')->with('error', $retry['error'] ?? __('register.error_payment_start')),
        };
    }

    /**
     * Hand the funnel to the set-password screen, recording that the code was
     * actually entered for this account.
     *
     * **The only place `otp_verified_user_id` is ever written.** `setPassword`
     * writes a password, a name, a date of birth and a national ID onto
     * `pending_user_id` — and `start` puts an existing account's id there the
     * moment the code is *sent*, on a public route, from a phone number in the
     * request body. Without this, anyone who knew the number of an account
     * whose contact was not yet verified could skip verification and claim it:
     * the code went to the owner and was never needed. Bulk-imported parent
     * accounts are exactly that shape before their first login.
     */
    protected function sendToSetPassword(\App\Domains\Identity\Models\User $user): RedirectResponse
    {
        session(['otp_verified_user_id' => $user->id]);
        $this->markContactProven((int) $user->id);

        return redirect()->route('courses.register.set-password');
    }

    /**
     * The funnel's pending account — but only if *this* session actually
     * entered its code.
     *
     * `enroll` and `continueForm` both used to do `Auth::login()` straight off
     * `session('pending_user_id')`, which `start` writes when the code is
     * **sent**, from a phone number in a public request body. So two POSTs and
     * somebody else's mobile number produced a signed-in session as them: the
     * `hasVerifiedContact()` check that follows fired afterwards and returned a
     * redirect, which does not undo a login.
     *
     * Returns the user without signing them in. Deciding to start a session is
     * the caller's, after its own checks.
     */
    protected function verifiedPendingUser(): ?\App\Domains\Identity\Models\User
    {
        $userId = (int) session('pending_user_id');

        if ($userId === 0 || ! $this->otpWasVerifiedFor($userId)) {
            return null;
        }

        return \App\Domains\Identity\Models\User::find($userId);
    }

    /**
     * Did *this* session enter the code for *this* account?
     *
     * Compared against the user id rather than read as a boolean, so a flag
     * left over from verifying one account cannot authorise writing to
     * another.
     */
    protected function otpWasVerifiedFor(int $userId): bool
    {
        return (int) session('otp_verified_user_id') === $userId;
    }

    /** How long a proof made in this session spares the terms step a second code. */
    public const PROOF_MINUTES = 30;

    /** A learner's name, Maldivian style: first, middle (optional), last (C17 slice R4). */
    public const NAME_RULES = RegistrationPerson::NAME_RULES;

    /**
     * Record that *this* session just proved it is this person — a code
     * entered for their contact, or their password at checkout. Keyed to the
     * user id, like `otp_verified_user_id`, so a proof for one account never
     * stands for another; and timed, so a session left open does not enrol
     * anyone tomorrow without asking (STATUS §5oc).
     */
    /** Sign in someone this session has just proved is them, and remember the proof. */
    protected function signInProven(\App\Domains\Identity\Models\User $user): void
    {
        Auth::login($user);
        $this->markContactProven((int) $user->id);
    }

    /** The enrolment failed after the code was spent: send a fresh one, quietly. */
    private function resendEnrollCode(): void
    {
        session()->forget('enroll_otp_sent');
        $contact = app(FindUserContactAction::class)->byId((int) session('enroll_otp_contact_id'));
        if ($contact === null) {
            return;
        }
        try {
            $this->otpService->send($contact, 'login');
            session(['enroll_otp_sent' => true]);
        } catch (\Throwable) {
            // The page says a code was sent; Resend is there if it was not.
        }
    }

    protected function markContactProven(int $userId): void
    {
        session(['registration_proven' => ['user_id' => $userId, 'at' => now()->getTimestamp()]]);
    }

    protected function contactRecentlyProven(int $userId): bool
    {
        $proof = session('registration_proven');

        return is_array($proof)
            && (int) ($proof['user_id'] ?? 0) === $userId
            && $userId > 0
            && (int) ($proof['at'] ?? 0) >= now()->subMinutes(self::PROOF_MINUTES)->getTimestamp();
    }

    protected function clearPendingSession(): void
    {
        session()->forget([
            'pending_contact_id', 'pending_user_id', 'pending_course_id',
            'pending_selected_course_ids', 'pending_term_id', 'pending_flow',
            'pending_payment_ref', 'enrollments',
            // Proof of one verification must not outlive the funnel run it
            // belongs to.
            'otp_verified_user_id',
        ]);
    }
}
