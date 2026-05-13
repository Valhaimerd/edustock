<?php

namespace App\Http\Controllers\Reports;

use App\Exports\ArrayReportExport;
use App\Http\Controllers\Controller;
use App\Models\ExportLog;
use App\Models\GeneratedReport;
use App\Models\ReportConfig;
use App\Models\ReportSchedule;
use App\Services\AuditService;
use App\Services\ReportDeliveryService;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly AuditService $auditService,
        private readonly ReportDeliveryService $reportDeliveryService,
    ) {
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasPermission('reports.view'), 403);

        return view('reports.index', [
            'reportTypes' => $this->reportService->reportTypes(),
            'result' => null,
            'favorites' => $request->user()->hasPermission('reports.favorite')
                ? ReportConfig::where('user_id', $request->user()->id)->latest()->limit(10)->get()
                : collect(),
            'schedules' => $request->user()->hasPermission('reports.schedule')
                ? ReportSchedule::with('reportConfig')->latest()->limit(10)->get()
                : collect(),
        ]);
    }

    public function preview(Request $request, string $type): View
    {
        abort_unless($request->user()?->hasPermission('reports.generate'), 403);

        $result = $this->reportService->build($type, $request->query());
        $this->auditService->record('reports', 'report_previewed', $request->user(), metadata: [
            'report_type' => $type,
            'filters' => $result['filters'],
            'row_count' => count($result['rows']),
        ], request: $request);

        return view('reports.index', [
            'reportTypes' => $this->reportService->reportTypes(),
            'result' => $result,
            'favorites' => $request->user()->hasPermission('reports.favorite')
                ? ReportConfig::where('user_id', $request->user()->id)->latest()->limit(10)->get()
                : collect(),
            'schedules' => $request->user()->hasPermission('reports.schedule')
                ? ReportSchedule::with('reportConfig')->latest()->limit(10)->get()
                : collect(),
        ]);
    }

    public function exportCsv(Request $request, string $type): StreamedResponse
    {
        abort_unless($request->user()?->hasPermission('reports.export'), 403);

        $result = $this->reportService->build($type, $request->query());
        $csv = $this->reportService->csvString($result['headings'], $result['rows']);
        $fileName = $this->fileName($type, 'csv');
        $path = "reports/generated/{$fileName}";
        Storage::disk('local')->put($path, $csv);
        $this->recordGeneratedReport($request, $type, 'csv', $path, $result);

        return response()->streamDownload(fn () => print $csv, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportExcel(Request $request, string $type): BinaryFileResponse
    {
        abort_unless($request->user()?->hasPermission('reports.export'), 403);

        $result = $this->reportService->build($type, $request->query());
        $fileName = $this->fileName($type, 'xlsx');
        $path = "reports/generated/{$fileName}";
        $binary = Excel::raw(new ArrayReportExport($result['headings'], $result['rows']), ExcelFormat::XLSX);
        Storage::disk('local')->put($path, $binary);
        $this->recordGeneratedReport($request, $type, 'xlsx', $path, $result);

        return response()->download(Storage::disk('local')->path($path), $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function downloadPdf(Request $request, string $type): BinaryFileResponse
    {
        abort_unless($request->user()?->hasPermission('reports.export'), 403);

        $result = $this->reportService->build($type, $request->query());
        $fileName = $this->fileName($type, 'pdf');
        $path = "reports/generated/{$fileName}";
        $pdf = Pdf::loadView('reports.pdf', ['result' => $result, 'user' => $request->user()]);
        Storage::disk('local')->put($path, $pdf->output());
        $this->recordGeneratedReport($request, $type, 'pdf', $path, $result);

        return response()->download(Storage::disk('local')->path($path), $fileName, ['Content-Type' => 'application/pdf']);
    }

    public function emailPdf(Request $request, string $type): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('reports.export'), 403);

        $validated = $request->validate([
            'recipient_email' => ['required', 'email', 'max:180'],
            'filters' => ['nullable', 'array'],
        ]);

        $this->reportService->assertValidType($type);
        $filters = $this->reportService->cleanFilters($validated['filters'] ?? $request->query());
        $this->reportDeliveryService->emailPdf($type, $filters, [$validated['recipient_email']], $request->user(), $request);

        return back()->with('status', 'Report PDF emailed to '.$validated['recipient_email'].'.');
    }

    public function storeFavorite(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('reports.favorite'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'report_type' => ['required', 'string'],
            'filters' => ['nullable', 'array'],
        ]);
        $this->reportService->assertValidType($validated['report_type']);

        $config = ReportConfig::create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'report_type' => $validated['report_type'],
            'filters_json' => $this->reportService->cleanFilters($validated['filters'] ?? []),
            'columns_json' => [],
        ]);
        $this->auditService->record('reports', 'report_favorite_saved', $request->user(), $config, newValues: $config->toArray(), request: $request);

        return back()->with('status', 'Favorite report configuration saved.');
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('reports.schedule'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'report_type' => ['required', 'string'],
            'frequency' => ['required', 'in:weekly,monthly,quarterly'],
            'recipient_emails' => ['required', 'string', 'max:1000'],
            'filters' => ['nullable', 'array'],
        ]);
        $this->reportService->assertValidType($validated['report_type']);

        $emails = collect(explode(',', $validated['recipient_emails']))
            ->map(fn ($email) => trim($email))
            ->filter()
            ->values()
            ->all();
        validator(['recipient_emails' => $emails], ['recipient_emails.*' => ['email']])->validate();

        $config = ReportConfig::create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'report_type' => $validated['report_type'],
            'filters_json' => $this->reportService->cleanFilters($validated['filters'] ?? []),
            'columns_json' => [],
        ]);
        $schedule = ReportSchedule::create([
            'report_config_id' => $config->id,
            'frequency' => $validated['frequency'],
            'recipient_emails_json' => $emails,
            'next_run_at' => match ($validated['frequency']) {
                'weekly' => now()->addWeek(),
                'quarterly' => now()->addQuarter(),
                default => now()->addMonth(),
            },
            'is_enabled' => true,
        ]);
        $this->auditService->record('reports', 'report_schedule_created', $request->user(), $schedule, newValues: $schedule->toArray(), request: $request);

        return back()->with('status', 'Report schedule saved for demo evidence.');
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function recordGeneratedReport(Request $request, string $type, string $format, string $path, array $result): void
    {
        $report = GeneratedReport::create([
            'report_type' => $type,
            'generated_by' => $request->user()?->id,
            'file_type' => $format,
            'file_path' => $path,
            'metadata_json' => [
                'filters' => $result['filters'],
                'row_count' => count($result['rows']),
                'summary' => $result['summary'],
            ],
        ]);
        ExportLog::create([
            'user_id' => $request->user()?->id,
            'module' => 'reports',
            'format' => $format,
            'filters_json' => ['report_type' => $type] + $result['filters'],
            'file_path' => $path,
        ]);
        $this->auditService->record('reports', 'report_exported', $request->user(), $report, newValues: $report->toArray(), metadata: [
            'format' => $format,
            'row_count' => count($result['rows']),
        ], request: $request);
    }

    private function fileName(string $type, string $extension): string
    {
        return $type.'-'.now()->format('Ymd-His').'.'.$extension;
    }
}
