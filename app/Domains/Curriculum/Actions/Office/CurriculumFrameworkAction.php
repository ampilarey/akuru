<?php

namespace App\Domains\Curriculum\Actions\Office;

use App\Domains\Curriculum\Actions\ReadFrameworkAction;
use App\Domains\Curriculum\Models\CurriculumFramework;
use Illuminate\Support\Facades\DB;

/**
 * The office's versions of the framework data (CURRICULUM_BUILD_SPEC §9):
 * every save is a new version made current, so a check run last month can
 * still say which minimums it read.
 */
class CurriculumFrameworkAction
{
    /**
     * @return array{current: array<string, mixed>, versions: list<array{version: int, note: ?string, is_current: bool, created_at: string}>}
     */
    public function present(): array
    {
        return [
            'current' => app(ReadFrameworkAction::class)->current(),
            'versions' => CurriculumFramework::query()->orderByDesc('version')->limit(20)->get()
                ->map(fn (CurriculumFramework $f) => ['version' => (int) $f->version, 'note' => $f->note, 'is_current' => (bool) $f->is_current, 'created_at' => $f->created_at?->format('Y-m-d H:i') ?? ''])
                ->values()->all(),
        ];
    }

    /**
     * @param  array<string, array{min_credits: int|string}>  $qualifications
     * @param  array<string, array{entry: ?string}>  $levels
     */
    public function save(array $qualifications, array $levels, ?string $note, int $userId): int
    {
        $current = app(ReadFrameworkAction::class)->current()['data'];
        foreach ($current['qualifications'] as $key => $q) {
            if (isset($qualifications[$key]['min_credits'])) {
                $current['qualifications'][$key]['min_credits'] = (int) $qualifications[$key]['min_credits'];
            }
        }
        foreach ($current['levels'] as $key => $level) {
            if (array_key_exists($key, $levels)) {
                $current['levels'][$key]['entry'] = trim((string) ($levels[$key]['entry'] ?? ''));
            }
        }

        return DB::transaction(function () use ($current, $note, $userId): int {
            $version = (int) CurriculumFramework::query()->lockForUpdate()->max('version') + 1;
            CurriculumFramework::query()->where('is_current', true)->update(['is_current' => false]);
            CurriculumFramework::query()->create(['version' => $version, 'data' => $current, 'is_current' => true, 'note' => $note, 'created_by' => $userId]);

            return $version;
        });
    }
}
