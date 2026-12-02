<?php

namespace App\Domains\Curriculum\Http\Controllers;

use App\Domains\Curriculum\Actions\ResolveCurriculumScopeAction;
use App\Domains\Curriculum\Actions\SignUpWorkspaceAction;
use App\Domains\Curriculum\Support\Billing;
use App\Http\Controllers\Controller;
use App\Support\Inertia\Phrases;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * `/curriculum` for everyone (S10): a member sees their workspace's home;
 * anyone else — a guest, or someone in no workspace — sees what the tool
 * is, and may open a workspace while the office has sign-up switched on.
 */
class PublicCurriculumController extends Controller
{
    public function show(Request $request): Response
    {
        if ($request->user() !== null && app(ResolveCurriculumScopeAction::class)->execute((int) $request->user()->id) !== null) {
            return app(WorkspaceController::class)->home($request);
        }

        return Inertia::render('Curriculum/Public', [
            'signed_in' => $request->user() !== null,
            'signup_open' => Billing::signupOn(),
            'price' => Billing::charging() ? ['course_year' => Billing::courseYearPrice(), 'currency' => Billing::currency()] : null,
            't' => Phrases::once('curriculum'),
        ]);
    }

    public function start(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'min:3', 'max:160'], 'own' => ['accepted']]);
        app(SignUpWorkspaceAction::class)->execute((int) $request->user()->id, (string) $request->user()->email, $data['name']);

        return redirect('/curriculum')->with('success', __('curriculum.signup_done'));
    }
}
