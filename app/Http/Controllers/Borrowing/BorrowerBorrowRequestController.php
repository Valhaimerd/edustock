<?php

namespace App\Http\Controllers\Borrowing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Borrowing\CancelBorrowRequestRequest;
use App\Http\Requests\Borrowing\StoreBorrowRequestRequest;
use App\Models\AuditLog;
use App\Models\BorrowRequest;
use App\Models\Category;
use App\Models\Item;
use App\Services\BorrowingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BorrowerBorrowRequestController extends Controller
{
    public function __construct(private readonly BorrowingService $borrowingService)
    {
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()?->can('create', BorrowRequest::class), 403);

        return view('borrowing.borrower.create', [
            'items' => Item::with('category')
                ->where('availability_status', Item::AVAILABILITY_AVAILABLE)
                ->where('quantity_available', '>', 0)
                ->orderBy('name')
                ->get(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(StoreBorrowRequestRequest $request): RedirectResponse
    {
        $borrowRequest = $this->borrowingService->submitRequest($request->validated(), $request->user(), $request);

        return redirect()->route('my-requests.show', $borrowRequest)->with('status', 'Borrow request submitted.');
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()?->can('viewAny', BorrowRequest::class), 403);

        return view('borrowing.borrower.index', [
            'borrowRequests' => $this->borrowingService->filteredOwnQuery($request, $request->user())->paginate($this->perPage($request))->withQueryString(),
            'statuses' => $this->borrowingService->statuses(),
        ]);
    }

    public function show(Request $request, BorrowRequest $borrowRequest): View
    {
        abort_unless($request->user()?->can('view', $borrowRequest), 403);

        $borrowRequest->load(['borrower', 'approver', 'items.item.category', 'items.returnRecords.receiver']);

        return view('borrowing.borrower.show', [
            'borrowRequest' => $borrowRequest,
            'auditLogs' => AuditLog::where('auditable_type', BorrowRequest::class)->where('auditable_id', $borrowRequest->id)->with('user')->latest()->limit(10)->get(),
        ]);
    }

    public function cancel(CancelBorrowRequestRequest $request, BorrowRequest $borrowRequest): RedirectResponse
    {
        if (! $this->borrowingService->cancel($borrowRequest, $request->user(), (int) $request->validated('row_version'), $request->validated('remarks'), $request)) {
            return back()->withErrors(['row_version' => 'This request was updated by someone else or can no longer be cancelled.']);
        }

        return redirect()->route('my-requests.show', $borrowRequest)->with('status', 'Borrow request cancelled.');
    }

    private function perPage(Request $request): int
    {
        return in_array($request->integer('per_page'), [10, 25, 50, 100], true) ? $request->integer('per_page') : 10;
    }
}
