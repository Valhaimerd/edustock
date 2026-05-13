<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold uppercase text-emerald-700">Administration</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-950">Site Settings</h1>
            </div>
            <a href="{{ route('admin.maintenance.edit') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Maintenance mode</a>
        </div>
    </x-slot>

    @php
        $branding = $settings['branding'] ?? [];
        $email = $settings['email'] ?? [];
        $security = $settings['security'] ?? [];
        $backup = $settings['backup'] ?? [];
        $notifications = $settings['notifications'] ?? [];
        $maintenance = $settings['maintenance'] ?? [];
        $api = $settings['api'] ?? [];
    @endphp

    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="space-y-6" data-enhanced-form data-unsaved-check>
        @csrf
        @method('PATCH')

        <section class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-950">Branding</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <div>
                    <label class="text-sm font-medium text-slate-700">Site name</label>
                    <input name="branding[site_name]" value="{{ old('branding.site_name', $branding['site_name'] ?? 'EduStock') }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Theme color</label>
                    <input name="branding[theme_color]" value="{{ old('branding.theme_color', $branding['theme_color'] ?? ($branding['primary_color'] ?? '#047857')) }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Logo</label>
                    <input type="file" name="branding[logo]" accept="image/*" class="mt-1 w-full text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Favicon</label>
                    <input type="file" name="branding[favicon]" accept="image/*" class="mt-1 w-full text-sm">
                </div>
            </div>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-950">Email Settings</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-3">
                <div>
                    <label class="text-sm font-medium text-slate-700">SMTP host</label>
                    <input name="email[smtp_host]" value="{{ old('email.smtp_host', $email['smtp_host'] ?? '') }}" placeholder="smtp.example.com" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">SMTP port</label>
                    <input name="email[smtp_port]" type="number" value="{{ old('email.smtp_port', $email['smtp_port'] ?? 587) }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">From address</label>
                    <input name="email[from_address]" value="{{ old('email.from_address', $email['from_address'] ?? '') }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                </div>
            </div>
            <div class="mt-4 text-sm text-slate-600">
                Templates configured: {{ $emailTemplates->pluck('name')->join(', ') ?: 'none' }}.
            </div>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-950">Security</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-4">
                <div>
                    <label class="text-sm font-medium text-slate-700">Password min length</label>
                    <input name="security[password_min_length]" type="number" value="{{ old('security.password_min_length', $security['password_min_length'] ?? 8) }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Session timeout</label>
                    <input name="security[session_timeout_minutes]" type="number" value="{{ old('security.session_timeout_minutes', $security['session_timeout_minutes'] ?? 30) }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Lockout duration</label>
                    <input name="security[lockout_minutes]" type="number" value="{{ old('security.lockout_minutes', $security['lockout_minutes'] ?? 15) }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                </div>
                <label class="mt-7 flex items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="security[mfa_enforced]" value="1" @checked(($security['mfa_enforced'] ?? false) == true) class="rounded border-slate-300 text-emerald-700">
                    Enforce MFA
                </label>
            </div>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-950">Backup</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-3">
                <div>
                    <label class="text-sm font-medium text-slate-700">Database schedule</label>
                    <input name="backup[database_schedule]" value="{{ old('backup.database_schedule', $backup['database_schedule'] ?? 'weekly_2am') }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                    <p class="mt-1 text-xs text-slate-500">Demo default: weekly Monday at 2:00 AM.</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">File backup schedule</label>
                    <input name="backup[files_schedule]" value="{{ old('backup.files_schedule', $backup['files_schedule'] ?? 'weekly_sunday_2am') }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                    <p class="mt-1 text-xs text-slate-500">Demo default: weekly Sunday at 2:00 AM.</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Full backup schedule</label>
                    <input name="backup[full_schedule]" value="{{ old('backup.full_schedule', $backup['full_schedule'] ?? 'monthly_first_day_2am') }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                    <p class="mt-1 text-xs text-slate-500">Demo default: monthly on day 1 at 2:00 AM.</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Retention days</label>
                    <input name="backup[retention_days]" type="number" value="{{ old('backup.retention_days', $backup['retention_days'] ?? 30) }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Recipient email</label>
                    <input name="backup[recipient_email]" value="{{ old('backup.recipient_email', $backup['recipient_email'] ?? '') }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Destination</label>
                    <input name="backup[destination]" value="{{ old('backup.destination', $backup['destination'] ?? 'local protected storage') }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Destination status</label>
                    <select name="backup[destination_status]" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                        @foreach ([
                            'local' => 'Local protected storage',
                            'email' => 'Email notification evidence',
                            'cloud_configured_demo' => 'Cloud configured demo',
                            'external_drive_demo' => 'External drive demo',
                        ] as $value => $label)
                            <option value="{{ $value }}" @selected(old('backup.destination_status', $backup['destination_status'] ?? 'local') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">Cloud/external placeholder</label>
                    <input name="backup[external_destination]" value="{{ old('backup.external_destination', $backup['external_destination'] ?? 'simulated/configured disk') }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                </div>
            </div>
            <p class="mt-3 text-sm text-slate-600">Schedule controls are saved for defense evidence. Laravel scheduler entries remain in code and should be verified with <span class="font-mono">php artisan schedule:list</span> or <span class="font-mono">php artisan schedule:run</span>.</p>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-950">Notifications, Maintenance, API</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-3">
                <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="notifications[default_in_app]" value="1" @checked(($notifications['default_in_app'] ?? true) == true) class="rounded border-slate-300 text-emerald-700">
                    Default in-app notifications
                </label>
                <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="notifications[default_email]" value="1" @checked(($notifications['default_email'] ?? true) == true) class="rounded border-slate-300 text-emerald-700">
                    Default email notifications
                </label>
                <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="maintenance[enabled]" value="1" @checked(($maintenance['enabled'] ?? false) == true) class="rounded border-slate-300 text-emerald-700">
                    Maintenance enabled
                </label>
                <div class="md:col-span-2">
                    <label class="text-sm font-medium text-slate-700">Maintenance message</label>
                    <input name="maintenance[message]" value="{{ old('maintenance.message', $maintenance['message'] ?? 'EduStock is temporarily unavailable for scheduled maintenance.') }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700">API rate limit</label>
                    <input name="api[rate_limit_per_minute]" type="number" value="{{ old('api.rate_limit_per_minute', $api['rate_limit_per_minute'] ?? 100) }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="text-sm font-medium text-slate-700">API docs link</label>
                    <input name="api[docs_link]" value="{{ old('api.docs_link', $api['docs_link'] ?? 'http://localhost/docs/api-documentation') }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                </div>
            </div>
        </section>

        <div class="flex justify-end">
            <button class="rounded-md bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">Save settings</button>
        </div>
    </form>
</x-app-layout>
