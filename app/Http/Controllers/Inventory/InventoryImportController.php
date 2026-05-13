<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\ImportBatch;
use App\Services\InventoryImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class InventoryImportController extends Controller
{
    public function __construct(private readonly InventoryImportService $importService)
    {
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasPermission('inventory.import'), 403);

        return view('inventory.import.index', [
            'preview' => $request->session()->get(InventoryImportService::SESSION_KEY),
            'batches' => ImportBatch::where('import_type', 'items')->latest()->limit(10)->get(),
        ]);
    }

    public function template(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->hasPermission('inventory.import'), 403);

        $csv = $this->importService->templateCsv();

        return response()->streamDownload(fn () => print $csv, 'inventory-import-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function preview(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('inventory.import'), 403);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);
        $preview = $this->importService->preview($validated['file']);
        $request->session()->put(InventoryImportService::SESSION_KEY, $preview);

        return redirect()->route('inventory.import.index')->with('status', 'Import preview prepared.');
    }

    public function commit(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('inventory.import'), 403);

        $preview = $request->session()->get(InventoryImportService::SESSION_KEY);
        if (! $preview) {
            return redirect()->route('inventory.import.index')->withErrors(['file' => 'Preview an import file before committing.']);
        }

        $batch = $this->importService->commit($preview, $request->user(), $request);
        $request->session()->forget(InventoryImportService::SESSION_KEY);

        return redirect()->route('inventory.import.index')->with('status', "Import completed: {$batch->success_count} success, {$batch->failure_count} failed.");
    }

    public function errors(Request $request, ImportBatch $batch): StreamedResponse
    {
        abort_unless($request->user()?->hasPermission('inventory.import'), 403);
        abort_unless($batch->error_report_path && Storage::disk('local')->exists($batch->error_report_path), 404);

        return Storage::disk('local')->download($batch->error_report_path, 'inventory-import-errors-'.$batch->id.'.csv');
    }
}
