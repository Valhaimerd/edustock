<?php

namespace Database\Seeders;

use App\Models\BackupRecord;
use App\Models\EmailTemplate;
use App\Models\ErrorLog;
use App\Models\ExportLog;
use App\Models\GeneratedReport;
use App\Models\ImportBatch;
use App\Models\NotificationPreference;
use App\Models\ReportConfig;
use App\Models\ReportSchedule;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class SystemSettingsSeeder extends Seeder
{
    public function run(): void
    {
        // Demo system records support dashboard counts, settings screens, reports, backups, and notification preferences.
        $admin = User::where('email', 'admin@edustock.local')->firstOrFail();

        foreach (User::all() as $user) {
            foreach (['low_stock', 'overdue', 'reports', 'security', 'inventory', 'borrowing', 'reminder', 'warning', 'critical'] as $category) {
                NotificationPreference::updateOrCreate(
                    ['user_id' => $user->id, 'category' => $category],
                    ['in_app_enabled' => true, 'email_enabled' => true, 'sms_enabled' => false]
                );
            }
        }

        $settings = [
            ['branding', 'site_name', 'EduStock', ['primary_color' => '#047857']],
            ['branding', 'theme_color', '#047857', null],
            ['email', 'smtp_host', 'smtp.example.com', ['placeholder' => true]],
            ['email', 'smtp_port', '587', null],
            ['email', 'from_address', 'noreply@edustock.local', null],
            ['security', 'session_timeout_minutes', '30', ['admin_timeout_minutes' => 15, 'lockout_minutes' => 15]],
            ['security', 'password_min_length', '8', null],
            ['security', 'lockout_minutes', '15', null],
            ['security', 'mfa_enforced', 'false', null],
            ['backup', 'database_schedule', 'weekly_2am', ['retention_days' => 30, 'database' => 'PostgreSQL']],
            ['backup', 'files_schedule', 'weekly_sunday_2am', null],
            ['backup', 'full_schedule', 'monthly_first_day_2am', null],
            ['backup', 'retention_days', '30', null],
            ['backup', 'recipient_email', 'admin@edustock.local', null],
            ['backup', 'destination', 'local protected storage', null],
            ['backup', 'destination_status', 'local', null],
            ['backup', 'external_destination', 'simulated/configured disk placeholder', null],
            ['notifications', 'sse_enabled', 'true', ['fallback' => 'ajax_polling_documented_if_used']],
            ['notifications', 'default_in_app', 'true', null],
            ['notifications', 'default_email', 'true', null],
            ['maintenance', 'enabled', 'false', null],
            ['maintenance', 'message', 'EduStock is temporarily unavailable for scheduled maintenance.', null],
            ['maintenance', 'starts_at', '', null],
            ['maintenance', 'ends_at', '', null],
            ['api', 'rate_limit_per_minute', '100', null],
            ['api', 'docs_link', 'http://localhost/docs/api-documentation', null],
            ['storage', 'demo_capacity_mb', '100', ['purpose' => 'storage warning demo capacity']],
            ['storage', 'warning_threshold_percent', '85', ['purpose' => 'storage warning threshold']],
        ];

        foreach ($settings as [$group, $key, $value, $json]) {
            Setting::updateOrCreate(
                ['group' => $group, 'key' => $key],
                ['value' => $value, 'value_json' => $json, 'is_public' => $group === 'branding']
            );
        }

        EmailTemplate::updateOrCreate(
            ['code' => 'borrow_request_status'],
            [
                'name' => 'Borrow Request Status',
                'subject' => 'EduStock request update',
                'body' => 'Your EduStock borrowing request status has changed.',
                'status' => EmailTemplate::STATUS_ACTIVE,
            ]
        );

        $reportConfig = ReportConfig::updateOrCreate(
            ['user_id' => $admin->id, 'name' => 'Monthly Inventory Summary'],
            [
                'report_type' => 'inventory_summary',
                'filters_json' => ['period' => 'monthly', 'status' => 'all'],
                'columns_json' => ['asset_code', 'name', 'quantity_available', 'availability_status'],
            ]
        );

        ReportSchedule::updateOrCreate(
            ['report_config_id' => $reportConfig->id],
            [
                'frequency' => 'monthly',
                'recipient_emails_json' => ['admin@edustock.local'],
                'next_run_at' => now()->addMonth()->startOfMonth(),
                'is_enabled' => true,
            ]
        );

        GeneratedReport::create([
            'report_type' => 'inventory_summary',
            'generated_by' => $admin->id,
            'file_type' => 'pdf',
            'file_path' => 'reports/demo/monthly-inventory-summary.pdf',
            'metadata_json' => ['purpose' => 'seeded report evidence'],
        ]);

        ImportBatch::create([
            'user_id' => $admin->id,
            'import_type' => 'items',
            'file_name' => 'demo-items.csv',
            'total_rows' => 20,
            'success_count' => 20,
            'failure_count' => 0,
            'status' => ImportBatch::STATUS_COMPLETED,
            'metadata_json' => ['purpose' => 'seeded import evidence'],
        ]);

        ExportLog::create([
            'user_id' => $admin->id,
            'module' => 'inventory',
            'format' => 'csv',
            'filters_json' => ['availability_status' => 'all'],
            'file_path' => 'exports/demo/inventory.csv',
        ]);

        BackupRecord::create([
            'backup_type' => 'database',
            'status' => BackupRecord::STATUS_SUCCESS,
            'destination' => 'local',
            'file_path' => 'backups/demo/edustock.sql',
            'file_size' => 1024,
            'checksum_sha256' => str_repeat('a', 64),
            'triggered_by' => $admin->id,
            'started_at' => now()->subHour(),
            'finished_at' => now()->subMinutes(55),
            'completed_at' => now()->subMinutes(55),
            'metadata_json' => ['database' => 'PostgreSQL', 'retention_days' => 30],
        ]);

        ErrorLog::create([
            'user_id' => $admin->id,
            'module' => 'backup',
            'severity' => 'warning',
            'error_type' => 'DemoWarning',
            'message' => 'Seeded warning log for dashboard proof.',
            'stack_reference' => 'seeded-demo',
        ]);
    }
}
