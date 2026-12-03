<?php

/*
 * Walk fixture for curriculum-billing.mjs (NEXT_WORK_PLAN C4): plants one
 * paid wallet purchase of a course-year — the wallet credited, then debited
 * through Commerce, as a real purchase is — so the walk can refund it on the
 * office's billing page. Refuses to run outside local or testing: never on
 * production. Prints the purchase's id.
 *
 *   php scripts/smoke/fixtures/curriculum-wallet-purchase.php <course-id>
 */
$root = dirname(__DIR__, 3);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (! app()->environment(['local', 'testing'])) {
    fwrite(STDERR, "Refusing: this fixture runs only on a local or testing site.\n");
    exit(1);
}
$course = App\Domains\Curriculum\Models\CurriculumCourse::query()->findOrFail((int) ($argv[1] ?? 0));
$payer = (int) $course->created_by;
$entitlement = App\Domains\Curriculum\Models\CurriculumEntitlement::query()->create([
    'workspace_id' => $course->workspace_id, 'course_id' => $course->id, 'kind' => 'course_year', 'status' => 'pending',
    'amount' => 1500, 'currency' => 'MVR', 'method' => 'wallet', 'tokens' => 100000, 'created_by' => $payer,
]);
app(App\Domains\Commerce\Actions\CreditWalletAction::class)->execute($payer, 1500, 'admin', null, 'Walk: money for a curriculum purchase');
app(App\Domains\Commerce\Actions\DebitWalletAction::class)->execute($payer, 1500, 'purchase', (int) $entitlement->id, 'Curriculum: course_year');
app(App\Domains\Curriculum\Actions\GrantEntitlementAction::class)->execute($entitlement);
echo $entitlement->id;
