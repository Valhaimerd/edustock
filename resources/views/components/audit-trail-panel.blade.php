@props([
    'logs' => collect(),
    'title' => 'Audit Trail',
])

<section {{ $attributes->merge(['class' => 'rounded-lg border border-slate-200 bg-white p-6']) }}>
    <div class="flex items-center justify-between gap-3">
        <h2 class="text-lg font-semibold text-slate-950">{{ $title }}</h2>
        <span class="text-xs font-medium uppercase text-slate-400">{{ $logs->count() }} entries</span>
    </div>
    <div class="mt-4 space-y-3 text-sm">
        @forelse ($logs as $log)
            @php
                $tone = $log->severity === 'critical' ? 'danger' : ($log->severity === 'warning' ? 'warning' : 'neutral');
                $summary = collect([
                    $log->old_values_json ? 'Old: '.json_encode($log->old_values_json, JSON_UNESCAPED_SLASHES) : null,
                    $log->new_values_json ? 'New: '.json_encode($log->new_values_json, JSON_UNESCAPED_SLASHES) : null,
                ])->filter()->join(' | ');
            @endphp
            <div class="rounded-md border border-slate-200 p-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="font-medium text-slate-900">{{ str_replace('_', ' ', ucfirst($log->action)) }}</div>
                    <x-status-badge :label="ucfirst($log->severity)" :tone="$tone" />
                </div>
                <div class="mt-1 text-xs text-slate-500">
                    {{ $log->module ?? 'system' }} / {{ $log->user?->name ?? 'System' }} / {{ $log->created_at?->format('Y-m-d H:i') }}
                </div>
                @if ($summary)
                    <div class="mt-2 line-clamp-2 break-words rounded bg-slate-50 px-2 py-1 text-xs text-slate-600">{{ $summary }}</div>
                @elseif ($log->description)
                    <div class="mt-2 line-clamp-2 break-words rounded bg-slate-50 px-2 py-1 text-xs text-slate-600">{{ $log->description }}</div>
                @endif
            </div>
        @empty
            <div class="rounded-md border border-dashed border-slate-300 px-3 py-6 text-center text-sm text-slate-500">No audit entries yet.</div>
        @endforelse
    </div>
</section>
