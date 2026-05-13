<?php

namespace App\Http\Controllers\Borrowing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Borrowing\ApproveBorrowRequestRequest;
use App\Http\Requests\Borrowing\CancelBorrowRequestRequest;
use App\Http\Requests\Borrowing\RejectBorrowRequestRequest;
use App\Http\Requests\Borrowing\ReleaseBorrowRequestRequest;
use App\Models\AuditLog;
use App\Models\BorrowRequest;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use App\Services\BorrowingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffBorrowRequestController extends Controller
{
    public function __construct(private readonly BorrowingService $borrowingService)
    {
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()?->can('viewAny', BorrowRequest::class), 403);
        abort_unless($request->user()?->can('viewOperational', BorrowRequest::class), 403);

        return view('borrowing.staff.index', $this->listData($request, $this->borrowingService->filteredOperationalQuery($request)));
    }

    public function show(Request $request, BorrowRequest $borrowRequest): View
    {
        abort_unless($request->user()?->can('view', $borrowRequest), 403);
        abort_unless($request->user()?->can('viewOperational', BorrowRequest::class), 403);

        $borrowRequest->load(['borrower', 'approver', 'items.item.category', 'items.returnRecords.receiver']);

        return view('borrowing.staff.show', [
            'borrowRequest' => $borrowRequest,
            'auditLogs' => AuditLog::where('auditable_type', BorrowRequest::class)->where('auditable_id', $borrowRequest->id)->with('user')->latest()->limit(10)->get(),
        ]);
    }

    public function approve(ApproveBorrowRequestRequest $request, BorrowRequest $borrowRequest): RedirectResponse
    {
        if (! $this->borrowingService->approve($borrowRequest, $request->user(), (int) $request->validated('row_version'), $request->validated('remarks'), $request)) {
            return back()->withErrors(['row_version' => 'This request was updated by someone else or can no longer be approved.']);
        }

        return back()->with('status', 'Borrow request approved.');
    }

    public function reject(RejectBorrowRequestRequest $request, BorrowRequest $borrowRequest): RedirectResponse
    {
        if (! $this->borrowingService->reject($borrowRequest, $request->user(), (int) $request->validated('row_version'), $request->validated('reason'), $request)) {
            return back()->withErrors(['row_version' => 'This request was updated by someone else or can no longer be rejected.']);
        }

        return back()->with('status', 'Borrow request rejected.');
    }

    public function release(ReleaseBorrowRequestRequest $request, BorrowRequest $borrowRequest): RedirectResponse
    {
        try {
            $released = $this->borrowingService->release($borrowRequest, $request->user(), (int) $request->validated('row_version'), $request->validated('remarks'), $request);
        } catch (\InvalidArgumentException $exception) {
            return back()->withErrors(['release' => $exception->getMessage()]);
        }

        if (! $released) {
            return back()->withErrors(['row_version' => 'This request was updated by someone else or can no longer be released.']);
        }

        return back()->with('status', 'Borrow request released.');
    }

    public function cancel(CancelBorrowRequestRequest $request, BorrowRequest $borrowRequest): RedirectResponse
    {
        if (! $this->borrowingService->cancel($borrowRequest, $request->user(), (int) $request->validated('row_version'), $request->validated('remarks'), $request)) {
            return back()->withErrors(['row_version' => 'This request was updated by someone else or can no longer be cancelled.']);
        }

        return back()->with('status', 'Borrow request cancelled.');
    }

    private function listData(Request $request, $query): array
    {
        return [
            'borrowRequests' => $query->paginate($this->perPage($request))->withQueryString(),
            'statuses' => $this->borrowingService->statuses(),
            'borrowers' => User::orderBy('name')->get(['id', 'name', 'email']),
            'items' => Item::orderBy('name')->get(['id', 'name', 'asset_code', 'category_id']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ];
    }

    private function perPage(Request $request): int
    {
        return in_array($request->integer('per_page'), [10, 25, 50, 100], true) ? $request->integer('per_page') : 10;
    }
}
