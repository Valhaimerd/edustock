<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    public function edit(SettingsService $settingsService): View
    {
        return view('admin.maintenance.edit', [
            'settings' => $settingsService->allGrouped()['maintenance'] ?? [],
        ]);
    }

    public function update(Request $request, SettingsService $settingsService, AuditService $auditService): RedirectResponse
    {
        $validated = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'message' => ['required', 'string', 'max:500'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $old = $settingsService->allGrouped()['maintenance'] ?? [];
        $settingsService->setMany('maintenance', [
            'enabled' => (bool) ($validated['enabled'] ?? false),
            'message' => $validated['message'],
            'starts_at' => $validated['starts_at'] ?? '',
            'ends_at' => $validated['ends_at'] ?? '',
        ]);

        $auditService->record('settings', 'maintenance_updated', $request->user(), oldValues: $old, newValues: $settingsService->allGrouped()['maintenance'] ?? []);

        return back()->with('status', 'Maintenance settings updated.');
    }
}
