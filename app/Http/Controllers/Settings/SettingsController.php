<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use App\Services\AuditService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(SettingsService $settingsService): View
    {
        return view('settings.index', [
            'settings' => $settingsService->allGrouped(),
            'emailTemplates' => EmailTemplate::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, SettingsService $settingsService, AuditService $auditService): RedirectResponse
    {
        $validated = $request->validate([
            'branding.site_name' => ['required', 'string', 'max:120'],
            'branding.logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'branding.favicon' => ['nullable', 'image', 'mimes:ico,png,svg', 'max:512'],
            'branding.theme_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'email.smtp_host' => ['nullable', 'string', 'max:180'],
            'email.smtp_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'email.from_address' => ['nullable', 'email', 'max:180'],
            'security.password_min_length' => ['required', 'integer', 'min:8', 'max:64'],
            'security.session_timeout_minutes' => ['required', 'integer', 'min:5', 'max:240'],
            'security.mfa_enforced' => ['nullable', 'boolean'],
            'security.lockout_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'backup.retention_days' => ['required', 'integer', 'min:1', 'max:365'],
            'backup.recipient_email' => ['nullable', 'email', 'max:180'],
            'backup.destination' => ['required', 'string', 'max:120'],
            'backup.destination_status' => ['required', 'in:local,email,cloud_configured_demo,external_drive_demo'],
            'backup.external_destination' => ['nullable', 'string', 'max:180'],
            'backup.database_schedule' => ['required', 'string', 'max:120'],
            'backup.files_schedule' => ['required', 'string', 'max:120'],
            'backup.full_schedule' => ['required', 'string', 'max:120'],
            'notifications.default_email' => ['nullable', 'boolean'],
            'notifications.default_in_app' => ['nullable', 'boolean'],
            'maintenance.enabled' => ['nullable', 'boolean'],
            'maintenance.message' => ['required', 'string', 'max:500'],
            'api.rate_limit_per_minute' => ['required', 'integer', 'min:1', 'max:1000'],
            'api.docs_link' => ['nullable', 'url', 'max:255'],
        ]);

        $old = $settingsService->allGrouped();
        $payload = $validated;

        if ($request->hasFile('branding.logo')) {
            $payload['branding']['logo_path'] = $request->file('branding.logo')->store('branding', 'public');
        }

        if ($request->hasFile('branding.favicon')) {
            $payload['branding']['favicon_path'] = $request->file('branding.favicon')->store('branding', 'public');
        }

        foreach ($payload as $group => $values) {
            if (is_array($values)) {
                $settingsService->setMany($group, $values, $group === 'branding');
            }
        }

        $auditService->record('settings', 'settings_updated', $request->user(), oldValues: $old, newValues: $settingsService->allGrouped());

        return back()->with('status', 'Site settings updated.');
    }
}
