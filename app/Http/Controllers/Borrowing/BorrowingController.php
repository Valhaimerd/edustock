<?php

namespace App\Http\Controllers\Borrowing;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BorrowingController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        if ($request->user()?->hasRole(Role::BORROWER)) {
            return redirect()->route('my-requests.index');
        }

        return redirect()->route('borrowing.all');
    }
}
