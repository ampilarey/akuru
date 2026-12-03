<?php

namespace App\Domains\Curriculum\Http\Controllers;

use App\Domains\Curriculum\Actions\Workspace\MqaAction;
use App\Domains\Curriculum\Support\MqaFields;
use App\Support\Inertia\Phrases;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** MQA's programme document (S11): Part A once per workspace, Part B per course. */
class MqaController extends CurriculumController
{
    public function institution(Request $request): Response
    {
        $scope = $this->authorizeCurriculum($request);
        abort_unless(app(MqaAction::class)->on($scope), 404);

        return Inertia::render('Curriculum/Institution', [
            // Each group's sections with the guideline's numbers, which the document prints too.
            'groups' => array_map(fn ($items) => array_map(fn ($key, $item) => ['key' => $key, 'number' => $item[0]], array_keys($items), $items), array_values(MqaFields::INSTITUTION)),
            'sections' => app(MqaAction::class)->institution($scope),
            'can_edit' => $scope->canEdit(),
            't' => Phrases::once('curriculum'),
        ]);
    }

    public function saveInstitution(Request $request): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        abort_unless(app(MqaAction::class)->on($scope), 404);
        $rules = ['sections' => ['required', 'array']];
        foreach (MqaFields::institutionKeys() as $key) {
            $rules["sections.{$key}"] = ['nullable', 'string', 'max:8000'];
        }
        app(MqaAction::class)->saveInstitution($scope, $request->validate($rules)['sections']);

        return back()->with('success', __('curriculum.saved'));
    }

    public function saveProgramme(Request $request, int $course): RedirectResponse
    {
        $scope = $this->authorizeCurriculum($request, 'edit');
        abort_unless(app(MqaAction::class)->on($scope), 404);
        $rules = ['fields' => ['required', 'array']];
        foreach (array_keys(MqaFields::PROGRAMME) as $key) {
            $rules["fields.{$key}"] = ['nullable', 'string', 'max:8000'];
        }
        app(MqaAction::class)->saveProgramme($scope, $course, $request->validate($rules)['fields']);

        return back()->with('success', __('curriculum.saved'));
    }
}
