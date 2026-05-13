<?php

namespace App\Http\Controllers\Borrowing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Borrowing\StoreReturnRecordRequest;
use App\Models\AuditLog;
use App\Models\BorrowRequest;
use App\Models\BorrowRequestItem;
use App\Models\ReturnRecord;
use App\Services\BorrowingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReturnController extends Controller
{
    public function __construct(private readonly BorrowingService $borrowingService)
    {
    }

    public function process(Request $request): View
    {
        abort_unless($request->user()?->hasPermission('borrowing.return'), 403);

        $lines = BorrowRequestItem::with(['borrowRequest.borrower', 'item.category', 'returnRecords'])
            ->whereHas('borrowRequest', fn ($query) => $query->whereIn('status', [
                BorrowRequest::STATUS_RELEASED,
                BorrowRequest::STATUS_OVERDUE,
                BorrowRequest::STATUS_PARTIALLY_RETURNED,
            ]))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('returns.process', ['lines' => $lines]);
    }

    public function create(Request $request, BorrowRequestItem $borrowRequestItem): View
    {
        abort_unless($request->user()?->can('processReturn', $borrowRequestItem), 403);
        $borrowRequestItem->load(['borrowRequest.borrower', 'item', 'returnRecords.receiver']);

        return view('returns.create', [
            'borrowRequestItem' => $borrowRequestItem,
            'conditions' => [
                ReturnRecord::CONDITION_GOOD,
                ReturnRecord::CONDITION_DAMAGED,
                ReturnRecord::CONDITION_LOST,
                ReturnRecord::CONDITION_INCOMPLETE,
            ],
        ]);
    }

    public function store(StoreReturnRecordRequest $request, BorrowRequestItem $borrowRequestItem): RedirectResponse
    {
        try {
            $returnRecord = $this->borrowingService->recordReturn($borrowRequestItem, $request->validated(), $request->user(), $request);
        } catch (\InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['quantity_returned' => $exception->getMessage()]);
        }

        return redirect()->route('returns.show', $returnRecord)->with('status', 'Return recorded.');
    }

    public function show(Request $request, ReturnRecord $returnRecord): View
    {
        abort_unless($request->user()?->can('view', $returnRecord), 403);
        $returnRecord->load(['receiver', 'borrowRequestItem.item', 'borrowRequestItem.borrowRequest.borrower']);

        return view('returns.show', [
            'returnRecord' => $returnRecord,
            'auditLogs' => AuditLog::where('auditable_type', ReturnRecord::class)->where('auditable_id', $returnRecord->id)->with('user')->latest()->limit(10)->get(),
        ]);
    }
}
