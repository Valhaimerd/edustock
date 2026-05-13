<?php

namespace App\Http\Controllers\Borrowing;

use App\Http\Controllers\Controller;
use App\Models\BorrowRequest;
use App\Services\BorrowingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BorrowingReportController extends Controller
{
    public function __construct(private readonly BorrowingService $borrowingService)
    {
    }

    public function all(Request $request): View
    {
        abort_unless($request->user()?->can('viewOperational', BorrowRequest::class), 403);

        return view('borrowing.reports.index', [
            'title' => 'All Borrowing Records',
            'borrowRequests' => $this->borrowingService->filteredOperationalQuery($request)->paginate(15)->withQueryString(),
            'statuses' => $this->borrowingService->statuses(),
        ]);
    }

    public function overdue(Request $request): View
    {
        abort_unless($request->user()?->can('viewOperational', BorrowRequest::class), 403);

        return view('borrowing.reports.index', [
            'title' => 'Overdue Borrowing Records',
            'borrowRequests' => $this->borrowingService->filteredOperationalQuery($request)->where('status', BorrowRequest::STATUS_OVERDUE)->paginate(15)->withQueryString(),
            'statuses' => $this->borrowingService->statuses(),
        ]);
    }

    public function damagedLost(Request $request): View
    {
        abort_unless($request->user()?->can('viewOperational', BorrowRequest::class), 403);

        return view('borrowing.reports.index', [
            'title' => 'Damaged And Lost Borrowing Records',
            'borrowRequests' => $this->borrowingService->filteredOperationalQuery($request)->whereIn('status', [BorrowRequest::STATUS_DAMAGED, BorrowRequest::STATUS_LOST])->paginate(15)->withQueryString(),
            'statuses' => $this->borrowingService->statuses(),
        ]);
    }
}
