<?php

namespace App\Domains\Courses\Components\Quran\Actions;

use App\Domains\Courses\Components\Quran\Models\QuranMushaf;
use App\Domains\Courses\Components\Quran\Models\QuranWord;
use App\Domains\Courses\Components\Quran\Models\QuranWordPosition;

/**
 * One mushaf page as the mapping screen draws it: the page, its ayahs, the
 * rectangles already mapped and the words that can be mapped (NEXT_WORK_PLAN
 * H6c, moved out of `QuranPageController::show` unchanged).
 */
class ComposeMushafPageAction
{
    /**
     * @return array<string, mixed>
     */
    public function execute(QuranMushaf $mushaf, int $pageNumber): array
    {
        $page = $mushaf->pages()->where('page_number', $pageNumber)->firstOrFail();

        $ayahs = $mushaf->ayahs()
            ->where('page_number', $pageNumber)
            ->orderBy('surah_number')
            ->orderBy('ayah_number')
            ->get(['id', 'surah_number', 'ayah_number', 'text_uthmani']);

        $positions = $page->wordPositions()->with('word')->get();

        return [
            'mushaf' => ['id' => $mushaf->id, 'name' => $mushaf->name, 'locked' => (bool) $mushaf->locked],
            'page' => [
                'id' => $page->id,
                'page_number' => $page->page_number,
                'image_url' => $page->image_path ? asset('storage/'.$page->image_path) : null,
            ],
            'page_number' => $pageNumber,
            // The last page has no next one; the link led to a 404 (slice CT5b).
            'last_page' => (int) $mushaf->pages()->max('page_number'),
            'ayahs' => $ayahs->map->only(['id', 'surah_number', 'ayah_number', 'text_uthmani'])->all(),
            'positions' => $positions->map(fn (QuranWordPosition $p) => [
                'id' => $p->id,
                'x' => (float) $p->x,
                'y' => (float) $p->y,
                'width' => (float) $p->width,
                'height' => (float) $p->height,
                'word_text' => $p->word?->word_text,
            ])->all(),
            'words' => $this->words($mushaf, $pageNumber),
        ];
    }

    /**
     * @return list<array{id: int, label: string}>
     */
    private function words(QuranMushaf $mushaf, int $pageNumber): array
    {
        return QuranWord::query()
            ->where('quran_mushaf_id', $mushaf->id)
            ->where('page_number', $pageNumber)
            ->orderBy('surah_number')
            ->orderBy('ayah_number')
            ->orderBy('word_number')
            ->get(['id', 'surah_number', 'ayah_number', 'word_number', 'word_text'])
            ->map(fn (QuranWord $w) => [
                'id' => $w->id,
                'label' => "{$w->surah_number}:{$w->ayah_number} #{$w->word_number} {$w->word_text}",
            ])
            ->all();
    }
}
