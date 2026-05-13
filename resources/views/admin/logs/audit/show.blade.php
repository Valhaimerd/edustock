<x-app-layout>
    <x-slot name="header">
        <div>
            <x-breadcrumbs :items="['Audit Logs' => route('admin.audit-logs.index'), '#'.$log->id => null]" />
            <h1 class="text-2xl font-semibold text-slate-950">Audit Log #{{ $log->id }}</h1>
        </div>
    </x-slot>
    <section class="rounded-lg border border-slate-200 bg-white p-6">
        <dl class="grid gap-4 text-sm md:grid-cols-3">
            <div><dt class="text-slate-500">User</dt><dd class="font-medium">{{ $log->user?->email ?? 'System' }}</dd></div>
            <div><dt class="text-slate-500">Module</dt><dd class="font-medium">{{ $log->module }}</dd></div>
            <div><dt class="text-slate-500">Action</dt><dd class="font-medium">{{ $log->action }}</dd></div>
            <div><dt class="text-slate-500">Severity</dt><dd class="font-medium">{{ $log->severity }}</dd></div>
            <div><dt class="text-slate-500">IP</dt><dd class="font-medium">{{ $log->ip_address }}</dd></div>
            <div><dt class="text-slate-500">Archived</dt><dd class="font-medium">{{ $log->archived_at?->format('Y-m-d H:i') ?? 'No' }}</dd></div>
        </dl>
        @if ($log->description)<p class="mt-4 text-sm text-slate-700">{{ $log->description }}</p>@endif
    </section>
    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        @foreach (['Old values' => $log->old_values_json, 'New values' => $log->new_values_json, 'Metadata' => $log->metadata_json] as $label => $value)
            <section class="rounded-lg border border-slate-200 bg-white p-6">
                <h2 class="text-lg font-semibold text-slate-950">{{ $label }}</h2>
                <pre class="mt-4 overflow-x-auto rounded-md bg-slate-950 p-4 text-xs text-slate-50">{{ json_encode($value, JSON_PRETTY_PRINT) }}</pre>
            </section>
        @endforeach
    </div>
</x-app-layout>
