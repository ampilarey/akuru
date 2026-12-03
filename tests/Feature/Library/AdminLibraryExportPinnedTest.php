<?php

use App\Domains\Library\Actions\SaveLibraryItemAction;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * The office library listing as a CSV (NEXT_WORK_PLAN H6d): written before
 * the method moved and passing on both sides of it — the header, a row's
 * cells and the content type are what they were.
 */
it('exports the office library listing as it always has', function () {
    $admin = actingSystemAdmin(['library.manage']);
    $item = app(SaveLibraryItemAction::class)->execute([
        'title' => '=Nahw Primer',
        'content_type' => 'article',
        'access_type' => 'free_public',
        'body' => '<p>Text.</p>',
    ]);

    $response = $this->withoutLocalizationMiddleware()
        ->actingAs($admin)
        ->get(route('admin.library.index', ['format' => 'csv']));

    $response->assertOk()->assertHeader('content-type', 'text/csv; charset=utf-8');
    expect(strtolower((string) $response->headers->get('content-disposition')))->toContain('library-admin.csv');

    $lines = array_values(array_filter(explode("\n", $response->streamedContent())));
    expect($lines[0])->toBe('id,title,type,access,status,category,published_at')
        ->and($lines[1])->toBe($item->id.',"'."\t".'=Nahw Primer",article,free_public,draft,,')
        ->and($lines)->toHaveCount(2);
});
