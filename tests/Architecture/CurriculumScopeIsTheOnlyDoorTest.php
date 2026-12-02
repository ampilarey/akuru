<?php

use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Domains\Curriculum\Http\Controllers\CurriculumController;

/**
 * ADR-049 (CURRICULUM_BUILD_SPEC §10): a curriculum workspace's rows are
 * reached only through `CurriculumScope`, resolved from the membership row by
 * `ResolveCurriculumScopeAction` — the shop pattern (`VendorScopeIsTheOnlyDoorTest`).
 * The workspace holds an institution's own course documents, and MQA denies
 * accreditation for one institution's work found in another's, so a leak
 * between workspaces is the failure that matters most. This pins it:
 *
 *   1. every public method of a workspace Action takes a `CurriculumScope`
 *      as its first argument;
 *   2. every such Action that queries names the scope's workspace id;
 *   3. the member-side controllers import no model and open every public
 *      method with `authorizeCurriculum()`.
 *
 * Filesystem and reflection only. Behaviour (workspace A cannot touch B's
 * rows) is pinned by `CurriculumWorkspacesTest`.
 */
function curriculumWorkspaceActionClasses(): array
{
    $classes = [];
    foreach (glob(app_path('Domains/Curriculum/Actions/Workspace/*.php')) ?: [] as $file) {
        $classes[$file] = 'App\\Domains\\Curriculum\\Actions\\Workspace\\'.basename($file, '.php');
    }

    return $classes;
}

it('lets a workspace Action in only through a CurriculumScope', function () {
    $classes = curriculumWorkspaceActionClasses();
    expect($classes)->not->toBeEmpty();

    $offenders = [];
    foreach ($classes as $class) {
        foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getDeclaringClass()->getName() !== $class || $method->isConstructor()) {
                continue;
            }
            $type = ($method->getParameters()[0] ?? null)?->getType();
            if (! $type instanceof ReflectionNamedType || $type->getName() !== CurriculumScope::class) {
                $offenders[] = $class.'::'.$method->getName();
            }
        }
    }

    expect($offenders)->toBeEmpty("These workspace Action methods do not take a CurriculumScope first:\n  ".implode("\n  ", $offenders));
});

it('filters every workspace query by the scope\'s workspace', function () {
    $offenders = [];
    foreach (curriculumWorkspaceActionClasses() as $file => $class) {
        $source = (string) file_get_contents($file);
        if (str_contains($source, '::query()') && ! str_contains($source, '$scope->workspaceId')) {
            $offenders[] = $class;
        }
    }

    expect($offenders)->toBeEmpty("These workspace Actions query without naming \$scope->workspaceId:\n  ".implode("\n  ", $offenders));
});

it('keeps models out of the member-side controllers and opens every method with the gate', function () {
    $controllers = [];
    foreach (glob(app_path('Domains/Curriculum/Http/Controllers/*.php')) ?: [] as $file) {
        $class = 'App\\Domains\\Curriculum\\Http\\Controllers\\'.basename($file, '.php');
        if (is_subclass_of($class, CurriculumController::class)) {
            $controllers[] = $class;
        }
    }
    expect($controllers)->not->toBeEmpty();

    $offenders = [];
    foreach ($controllers as $class) {
        $reflection = new ReflectionClass($class);
        $file = (string) $reflection->getFileName();
        if (preg_match('/^use App\\\\Domains\\\\[A-Za-z]+\\\\Models\\\\/m', (string) file_get_contents($file))) {
            $offenders[] = $class.' imports a model';
        }
        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getDeclaringClass()->getName() !== $class) {
                continue;
            }
            $body = implode('', array_slice(file($file), $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1));
            if (! str_contains($body, '$this->authorizeCurriculum(')) {
                $offenders[] = $class.'::'.$method->getName().' does not call authorizeCurriculum()';
            }
        }
    }

    expect($offenders)->toBeEmpty(implode("\n", $offenders));
});
