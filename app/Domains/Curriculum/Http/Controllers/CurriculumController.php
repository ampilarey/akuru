<?php

namespace App\Domains\Curriculum\Http\Controllers;

use App\Domains\Curriculum\Actions\ResolveCurriculumScopeAction;
use App\Domains\Curriculum\DTOs\CurriculumScope;
use App\Http\Controllers\Controller;
use App\Support\Csv;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The base of every member-side curriculum controller (ADR-049): each public
 * method opens with `authorizeCurriculum()`, which resolves the person's
 * workspace from their membership row and refuses anyone without one. The
 * controllers import no model. `CurriculumScopeIsTheOnlyDoorTest` holds
 * them to both.
 */
abstract class CurriculumController extends Controller
{
    /** `edit`: an owner or editor; `members`: the owner. */
    protected function authorizeCurriculum(Request $request, ?string $need = null): CurriculumScope
    {
        $scope = app(ResolveCurriculumScopeAction::class)->execute($request->user()?->id);
        abort_if($scope === null, 403);
        abort_if($need === 'edit' && ! $scope->canEdit(), 403);
        abort_if($need === 'members' && ! $scope->canManageMembers(), 403);

        return $scope;
    }

    /**
     * @param  list<string>  $columns
     * @param  list<array<string, mixed>>  $rows
     */
    protected function csv(string $name, array $columns, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($columns, $rows): void {
            $out = fopen('php://output', 'w');
            Csv::put($out, $columns);
            foreach ($rows as $r) {
                Csv::put($out, array_map(fn (string $c) => is_bool($r[$c] ?? null) ? ($r[$c] ? 'yes' : 'no') : ($r[$c] ?? ''), $columns));
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
