<?php

namespace App\Console\Commands;

use App\Models\ReportSchedule;
use App\Services\ReportDeliveryService;
use Illuminate\Console\Command;

class SendScheduledReports extends Command
{
    protected $signature = 'edustock:reports:send-scheduled {--dry-run : Show due schedules without sending email}';

    protected $description = 'Send due EduStock scheduled reports by email.';

    public function handle(ReportDeliveryService $reportDeliveryService): int
    {
        $schedules = ReportSchedule::with('reportConfig.user')
            ->where('is_enabled', true)
            ->whereNotNull('next_run_at')
            ->where('next_run_at', '<=', now())
            ->orderBy('next_run_at')
            ->get();

        if ($schedules->isEmpty()) {
            $this->info('No scheduled reports are due.');

            return self::SUCCESS;
        }

        foreach ($schedules as $schedule) {
            $config = $schedule->reportConfig;

            if (! $config) {
                continue;
            }

            $recipients = collect($schedule->recipient_emails_json ?? [])
                ->map(fn ($email) => trim((string) $email))
                ->filter()
                ->values()
                ->all();

            if ($this->option('dry-run')) {
                $this->line("Due schedule #{$schedule->id}: {$config->name} to ".count($recipients).' recipient(s).');
                continue;
            }

            $reportDeliveryService->emailPdf(
                $config->report_type,
                $config->filters_json ?? [],
                $recipients,
                $config->user,
                null,
                'scheduled_report_sent',
            );

            $schedule->update(['next_run_at' => $this->nextRunAt($schedule->frequency)]);
            $this->info("Scheduled report #{$schedule->id} sent to ".count($recipients).' recipient(s).');
        }

        return self::SUCCESS;
    }

    private function nextRunAt(string $frequency): \Illuminate\Support\Carbon
    {
        return match ($frequency) {
            'weekly' => now()->addWeek(),
            'quarterly' => now()->addQuarter(),
            default => now()->addMonth(),
        };
    }
}
