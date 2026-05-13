@php
    $categories = ['security', 'inventory', 'borrowing', 'reports', 'reminder', 'warning', 'critical'];
    $byCategory = $preferences->keyBy('category');
@endphp

<div>
    <div class="mb-2 text-sm font-medium text-slate-700">Notification preferences</div>
    <div class="space-y-3">
        @foreach ($categories as $category)
            @php($preference = $byCategory->get($category))
            <div class="rounded-md border border-slate-200 p-3">
                <div class="mb-2 text-sm font-semibold text-slate-900">{{ ucfirst($category) }}</div>
                <label class="mr-4 inline-flex items-center gap-2 text-sm">
                    <input type="checkbox" name="notification_preferences[{{ $category }}][in_app_enabled]" value="1" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-500" @checked(old("notification_preferences.$category.in_app_enabled", $preference?->in_app_enabled ?? true))>
                    In-app
                </label>
                <label class="mr-4 inline-flex items-center gap-2 text-sm">
                    <input type="checkbox" name="notification_preferences[{{ $category }}][email_enabled]" value="1" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-500" @checked(old("notification_preferences.$category.email_enabled", $preference?->email_enabled ?? true))>
                    Email
                </label>
                <label class="inline-flex items-center gap-2 text-sm">
                    <input type="checkbox" name="notification_preferences[{{ $category }}][sms_enabled]" value="1" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-500" @checked(old("notification_preferences.$category.sms_enabled", $preference?->sms_enabled ?? false))>
                    SMS simulation
                </label>
            </div>
        @endforeach
    </div>
</div>
