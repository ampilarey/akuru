<?php

namespace App\Domains\Library\Http\Controllers;

use App\Domains\HR\Actions\ListPublicInstructorProfilesAction;
use App\Domains\Identity\Actions\IdentityVerificationAction;
use App\Domains\Library\Actions\DecideWriterApplicationAction;
use App\Domains\Library\Actions\DecideWriterPayoutAction;
use App\Domains\Library\Actions\FeatureLibraryItemAction;
use App\Domains\Library\Actions\ListLibraryCategoriesAction;
use App\Domains\Library\Actions\ListLibraryItemsAction;
use App\Domains\Library\Actions\ListLibraryPurchasesAction;
use App\Domains\Library\Actions\ListLibraryReadingAlertsAction;
use App\Domains\Library\Actions\ListWriterPayoutReportAction;
use App\Domains\Library\Actions\ListWriterQueuesAction;
use App\Domains\Library\Actions\ManageReviewerPoolAction;
use App\Domains\Library\Actions\PublishLibraryItemAction;
use App\Domains\Library\Actions\ReadWriterApplicationDocumentAction;
use App\Domains\Library\Actions\ReviewLibraryItemSubmissionAction;
use App\Domains\Library\Actions\ReviewLibraryReadingAlertAction;
use App\Domains\Library\Actions\SaveLibraryCategoryAction;
use App\Domains\Library\Actions\SaveLibraryItemAction;
use App\Domains\Library\Enums\LibraryAccessType;
use App\Domains\Library\Enums\LibraryContentType;
use App\Domains\Library\Enums\LibraryDelivery;
use App\Domains\Library\Models\LibraryCategory;
use App\Domains\Library\Models\LibraryItem;
use App\Domains\Library\Models\LibraryReadingAlert;
use App\Http\Controllers\Controller;
use App\Support\Csv;
use App\Support\Inertia\Phrases;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\OnceProp;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * L1 admin (LIBRARY_PLAN §39.1): upload, edit, publish/unpublish,
 * categories. Inertia — a new admin area, so the new-UI rule applies
 * (the public zone stays Blade). library.manage gated.
 */
class AdminLibraryController extends Controller
{
    public function index(Request $request): Response|StreamedResponse
    {
        abort_unless($request->user()?->can('library.manage'), 403);
        $filters = $request->only(['q', 'content_type', 'category', 'tag']);
        $items = app(ListLibraryItemsAction::class)->execute($filters, publishedOnly: false);

        if ($request->query('format') === 'csv') {
            return $this->exportItems($items);
        }

        return Inertia::render('Library/Admin', [
            'items' => $items,
            'categories' => app(ListLibraryCategoriesAction::class)->execute(activeOnly: false, withCounts: true),
            'sales' => app(ListLibraryPurchasesAction::class)->salesSummary(),
            'queues' => app(ListWriterQueuesAction::class)->execute(),
            'payouts' => app(ListWriterPayoutReportAction::class)->execute(),
            // COMMERCE_PARITY_PLAN P2: writers' identity cards, waiting first.
            'identity_checks' => app(IdentityVerificationAction::class)->list('writer'),
            'filters' => $filters,
            'options' => [
                'content_types' => array_values(array_map(fn ($case) => $case->value, array_filter(LibraryContentType::cases(), fn ($case) => $case !== LibraryContentType::Post))),
                'access_types' => array_map(fn ($case) => $case->value, LibraryAccessType::cases()),
            ] + $this->authoringOptions(),
        ] + $this->phraseBooks());
    }

    /**
     * The listing as a CSV, in its own content type.
     */
    private function exportItems(mixed $items): StreamedResponse
    {
        return response()->streamDownload(function () use ($items): void {
            $out = fopen('php://output', 'w');
            Csv::put($out, ['id', 'title', 'type', 'access', 'status', 'category', 'published_at']);
            foreach ($items as $row) {
                Csv::put($out, [
                    $row['id'],
                    $row['title'],
                    $row['content_type'],
                    $row['access_type'],
                    $row['status'],
                    $row['category']['name'] ?? '',
                    $row['published_at'],
                ]);
            }
            fclose($out);
        }, 'library-admin.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * LT3: the books the office's page reads — its own words (`t`), and the
     * account book's for the identity cards. What it shares with the
     * writer's portal comes in the shell's `common`.
     *
     * @return array{t: OnceProp, id_l: mixed}
     */
    private function phraseBooks(): array
    {
        return ['t' => Phrases::once('admin'), 'id_l' => trans('account')];
    }

    /**
     * R1: the website's teachers, who may be named as authors — asked of HR.
     *
     * @return array{teachers: list<array{id: int, slug: string, name: string}>, reviewers: list<array{email: string, name: string, open: int}>}
     */
    private function authoringOptions(): array
    {
        return [
            'teachers' => array_map(
                fn (array $row) => ['id' => $row['id'], 'slug' => $row['slug'], 'name' => $row['name']],
                app(ListPublicInstructorProfilesAction::class)->execute(),
            ),
            // R3b: the reviewer pool, for the assignment picker.
            'reviewers' => array_map(
                fn (array $row) => ['email' => $row['email'], 'name' => $row['name'], 'open' => $row['open']],
                app(ManageReviewerPoolAction::class)->list(),
            ),
        ];
    }

    public function storeItem(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('library.manage'), 403);
        $data = $this->validatedItem($request);

        $item = app(SaveLibraryItemAction::class)->execute(
            $data + ['created_by' => (int) $request->user()->id],
            null,
            $request->file('pdf'),
            $request->file('cover'),
        );

        return back()->with('success', __('admin.library_office_flash_saved').' '.$this->pagesNote($item, $request->hasFile('pdf')));
    }

    /**
     * What the reader will serve, said at save time: a PDF that yields no
     * text (a scan) is not readable, and the office should hear that here
     * rather than from a reader.
     */
    private function pagesNote(LibraryItem $item, bool $pdfUploaded): string
    {
        $count = (int) $item->page_count;
        if ($count > 0) {
            return trans_choice('common.library_pages_ready', $count, ['count' => $count]);
        }

        return $pdfUploaded || $item->pdf_media_file_id !== null
            ? __('admin.library_office_pages_scan')
            : __('common.library_pages_none');
    }

    public function updateItem(Request $request, int $item): RedirectResponse
    {
        abort_unless($request->user()?->can('library.manage'), 403);
        $model = LibraryItem::query()->findOrFail($item);
        $data = $this->validatedItem($request);

        $model = app(SaveLibraryItemAction::class)->execute($data, $model, $request->file('pdf'), $request->file('cover'));

        return back()->with('success', __('admin.library_office_flash_updated').' '.$this->pagesNote($model, $request->hasFile('pdf')));
    }

    public function publish(Request $request, int $item): RedirectResponse
    {
        abort_unless($request->user()?->can('library.manage'), 403);
        $data = $request->validate(['publish' => 'required|boolean']);

        app(PublishLibraryItemAction::class)->execute(
            $item,
            (int) $request->user()->id,
            (bool) $data['publish'],
        );

        return back()->with('success', __('admin.library_office_flash_status'));
    }

    /** §7.8: feature an item on the shelf, or stop. */
    public function feature(Request $request, int $item): RedirectResponse
    {
        abort_unless($request->user()?->can('library.manage'), 403);
        $data = $request->validate(['featured' => 'required|boolean']);

        app(FeatureLibraryItemAction::class)->execute($item, (bool) $data['featured']);

        return back()->with('success', $data['featured'] ? __('admin.library_office_flash_featured') : __('admin.library_office_flash_unfeatured'));
    }

    /** L6 (§7.7): decide a requested payout — paid or rejected. */
    public function decidePayout(Request $request, int $payout): RedirectResponse
    {
        abort_unless($request->user()?->can('library.manage'), 403);
        $data = $request->validate([
            'paid' => 'required|boolean',
            'note' => 'nullable|string|max:500',
        ]);

        app(DecideWriterPayoutAction::class)->execute(
            $payout,
            (int) $request->user()->id,
            (bool) $data['paid'],
            $data['note'] ?? null,
        );

        return back()->with('success', __('admin.library_office_flash_payout'));
    }

    /** L6 (§13.4): per-writer earnings CSV. */
    public function exportEarnings(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->can('library.manage'), 403);
        $report = app(ListWriterPayoutReportAction::class)->execute();

        return response()->streamDownload(function () use ($report): void {
            $out = fopen('php://output', 'w');
            Csv::put($out, ['writer', 'pending', 'available', 'paid', 'refunded']);
            foreach ($report['writers'] as $row) {
                Csv::put($out, [$row['writer'], $row['pending'], $row['available'], $row['paid'], $row['refunded']]);
            }
            fclose($out);
        }, 'writer-earnings.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** L7 (§12.2): hand a submitted research item to a peer reviewer. */
    public function assignReviewer(Request $request, int $item): RedirectResponse
    {
        abort_unless($request->user()?->can('library.manage'), 403);
        $data = $request->validate([
            'reviewer_email' => 'required|email',
            // R3b: when the report is due; 14 days when left empty.
            'due_on' => 'nullable|date',
        ]);

        app(\App\Domains\Library\Actions\AssignResearchReviewerAction::class)->execute(
            $item,
            $data['reviewer_email'],
            (int) $request->user()->id,
            $data['due_on'] ?? null,
        );

        return back()->with('success', __('admin.library_office_flash_assigned'));
    }

    /** L5 (§43.2): decide a pending writer application. */
    public function decideApplication(Request $request, int $application): RedirectResponse
    {
        abort_unless($request->user()?->can('library.manage'), 403);
        $data = $request->validate([
            'approve' => 'required|boolean',
            'note' => 'nullable|string|max:500',
        ]);

        app(DecideWriterApplicationAction::class)->execute(
            $application,
            (int) $request->user()->id,
            (bool) $data['approve'],
            $data['note'] ?? null,
        );

        return back()->with('success', __('admin.library_office_flash_application'));
    }

    /**
     * B9 (§11.1): the identity document an applicant attached. Private
     * media, so it is served rather than linked — and only to the office,
     * from the queue; the applicant's own copy is the one they uploaded.
     */
    public function applicationDocument(Request $request, int $application): HttpResponse
    {
        abort_unless($request->user()?->can('library.manage'), 403);

        // No application, no document, or a row that outlived its file (a
        // cleared disk, a failed restore): all the same "nothing here".
        $media = app(ReadWriterApplicationDocumentAction::class)->execute($application);
        abort_if($media === null, 404);

        return response($media['contents'], 200, [
            'Content-Type' => $media['mime'],
            'Content-Disposition' => 'inline; filename="'.addslashes($media['original_name']).'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** L5 (§43.3): decide a submitted item — approve publishes it. */
    public function reviewSubmission(Request $request, int $item): RedirectResponse
    {
        abort_unless($request->user()?->can('library.manage'), 403);
        $data = $request->validate([
            'decision' => 'required|in:approved,changes_requested,rejected',
            'comment' => 'nullable|string|max:2000',
        ]);

        app(ReviewLibraryItemSubmissionAction::class)->execute(
            $item,
            (int) $request->user()->id,
            $data['decision'],
            $data['comment'] ?? null,
        );

        return back()->with('success', __('admin.library_office_flash_reviewed'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('library.manage'), 403);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'name_dv' => 'nullable|string|max:255',
            'name_ar' => 'nullable|string|max:255',
            'parent_id' => 'nullable|integer',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        app(SaveLibraryCategoryAction::class)->execute($data);

        return back()->with('success', __('admin.library_office_flash_category'));
    }

    /** §5po: a category renamed — in English, Dhivehi and Arabic — keeping its address. */
    public function updateCategory(Request $request, int $category): RedirectResponse
    {
        abort_unless($request->user()?->can('library.manage'), 403);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'name_dv' => 'nullable|string|max:255',
            'name_ar' => 'nullable|string|max:255',
        ]);

        app(SaveLibraryCategoryAction::class)->execute($data, LibraryCategory::query()->findOrFail($category));

        return back()->with('success', __('admin.library_office_flash_category'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedItem(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:10000',
            'abstract' => 'nullable|string|max:5000',
            'content_type' => 'required|string|max:30',
            'access_type' => 'nullable|string|max:20',
            'price' => 'nullable|numeric|min:0',
            'language' => 'nullable|string|max:5',
            'library_category_id' => 'nullable|integer',
            'cover_image' => 'nullable|string|max:2048',
            'body' => 'nullable|string',
            'citations' => 'nullable|string|max:20000',
            'page_count' => 'nullable|integer|min:1',
            // §9.4: admin sets the preview allowance. Bounded, because
            // `preview_pages` is the only thing standing between a sample and
            // the whole item.
            'preview_enabled' => 'nullable|boolean',
            'preview_pages' => 'nullable|integer|min:1|max:1000',
            'reading_time' => 'nullable|integer|min:1',
            'difficulty' => 'nullable|in:'.implode(',', \App\Domains\Library\Actions\ListLibraryItemsAction::DIFFICULTIES),
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:60',
            'authors' => 'nullable|array',
            // R1: an author is a name, a writer account, or one of the
            // institute's teachers (their name comes from their profile).
            'authors.*.name' => 'required_without:authors.*.instructor_profile_id|nullable|string|max:255',
            'authors.*.user_id' => 'nullable|integer',
            'authors.*.instructor_profile_id' => 'nullable|integer',
            'delivery' => 'nullable|in:'.implode(',', array_map(fn ($case) => $case->value, LibraryDelivery::cases())),
            'pdf' => 'nullable|file|mimes:pdf|max:51200',
            'cover' => 'nullable|file|mimes:jpeg,jpg,png,webp|max:5120',
        ]);
    }

    /**
     * L2b (§29 "suspicious activity"): the reading-abuse queue.
     *
     * Deliberately its own screen rather than a tile on the library dashboard.
     * A list that accuses readers of theft should take a decision to open, not
     * appear beside sales figures where it gets skimmed.
     */
    public function readingAlerts(Request $request): Response
    {
        abort_unless($request->user()?->can('library.manage'), 403);

        return Inertia::render(
            'Library/ReadingAlerts',
            app(ListLibraryReadingAlertsAction::class)->execute(! $request->boolean('all')) + ['t' => Phrases::once('admin')],
        );
    }

    public function reviewReadingAlert(Request $request, int $alert): RedirectResponse
    {
        abort_unless($request->user()?->can('library.manage'), 403);

        $data = $request->validate([
            'outcome' => ['required', 'string', 'in:legitimate,watching,abuse'],
        ]);

        app(ReviewLibraryReadingAlertAction::class)->execute(
            LibraryReadingAlert::query()->findOrFail($alert),
            (int) $request->user()->id,
            $data['outcome'],
        );

        return back()->with('success', __('admin.library_alerts_flash_reviewed'));
    }

    public function exportReadingAlerts(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->can('library.manage'), 403);

        $payload = app(ListLibraryReadingAlertsAction::class)->execute(! $request->boolean('all'));

        return response()->streamDownload(function () use ($payload): void {
            $handle = fopen('php://output', 'w');
            Csv::put($handle, ['signal', 'reader', 'item', 'observed', 'threshold', 'detail', 'raised_at', 'reviewed_at', 'outcome']);
            foreach ($payload['alerts'] as $row) {
                Csv::put($handle, [
                    $row['signal'], $row['reader'], $row['item_title'],
                    $row['observed'], $row['threshold'], $row['detail'],
                    $row['raised_at'], $row['reviewed_at'], $row['outcome'],
                ]);
            }
            fclose($handle);
        }, 'library-reading-alerts.csv', ['Content-Type' => 'text/csv']);
    }
}
