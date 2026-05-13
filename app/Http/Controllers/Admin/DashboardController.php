<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $dashboardService): View
    {
        return view('dashboard', [
            'payload' => $dashboardService->payload($request->user(), $request, 'admin'),
            'dashboardMode' => 'admin',
        ]);
    }
}
