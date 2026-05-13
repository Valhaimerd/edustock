<?php

namespace App\Services;

use App\Mail\ReportPdfMail;
use App\Models\AuditLog;
use App\Models\ExportLog;
use App\Models\GeneratedReport;
use App\Models\Notification;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class ReportDeliveryService
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{report: GeneratedReport, result: array<string, mixed>, bytes: string, file_name: string}
     */
    public function generatePdf(string $type, array $filters, ?User $actor = null, ?Request $request = null): array
    {
        $result = $this->reportService->build($type, $filters);
        $fileName = $this->fileName($type, 'pdf');
        $path = "reports/generated/{$fileName}";
        $pdf = Pdf::loadView('reports.pdf', ['result' => $result, 'user' => $actor]);
        $bytes = $pdf->output();

        Storage::disk('local')->put($path, $bytes);

        $report = GeneratedReport::create([
            'report_type' => $type,
            'generated_by' => $actor?->id,
            'file_type' => 'pdf',
            'file_path' => $path,
            'metadata_json' => [
                'filters' => $result['filters'],
                'row_count' => count($result['rows']),
                'summary' => $result['summary'],
            ],
        ]);

        ExportLog::create([
            'user_id' => $actor?->id,
            'module' => 'reports',
            'format' => 'pdf',
            'filters_json' => ['report_type' => $type] + $result['filters'],
            'file_path' => $path,
        ]);

        $this->auditService->record('reports', 'report_exported', $actor, $report, newValues: $report->toArray(), metadata: [
            'format' => 'pdf',
            'row_count' => count($result['rows']),
        ], request: $request);

        return ['report' => $report, 'result' => $result, 'bytes' => $bytes, 'file_name' => $fileName];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<int, string>  $recipients
     */
    public function emailPdf(string $type, array $filters, array $recipients, ?User $actor = null, ?Request $request = null, string $auditAction = 'report_pdf_emailed'): GeneratedReport
    {
        $payload = $this->generatePdf($type, $filters, $actor, $request);

        foreach ($recipients as $recipient) {
            Mail::to($recipient)->send(new ReportPdfMail(
                $payload['result']['title'],
                $payload['file_name'],
                $payload['bytes'],
            ));
        }

        /** @var GeneratedReport $report */
        $report = $payload['report'];
        $report->update([
            'emailed_at' => now(),
            'metadata_json' => array_merge($report->metadata_json ?? [], [
                'emailed_to_count' => count($recipients),
            ]),
        ]);

        $this->auditService->record('reports', $auditAction, $actor, $report, metadata: [
            'report_type' => $type,
            'recipient_count' => count($recipients),
            'mail_secret_printed' => false,
        ], severity: AuditLog::SEVERITY_INFO, request: $request);

        if ($actor) {
            $this->notificationService->createForUser($actor, Notification::TYPE_SYSTEM, 'Report PDF emailed', "{$payload['result']['title']} was emailed to ".count($recipients).' recipient(s).', [
                'category' => 'reports',
                'generated_report_id' => $report->id,
            ]);
        }

        return $report->fresh();
    }

    private function fileName(string $type, string $extension): string
    {
        return $type.'-'.now()->format('Ymd-His').'.'.$extension;
    }
}
