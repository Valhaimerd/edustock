<x-app-layout>
    <x-slot name="header">
        @php $tone = match ($borrowRequest->status) { 'approved', 'returned' => 'success', 'pending', 'released', 'partially_returned' => 'warning', 'rejected', 'cancelled', 'damaged', 'lost', 'overdue' => 'danger', default => 'neutral' }; @endphp
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <x-breadcrumbs :items="['My Requests' => route('my-requests.index'), $borrowRequest->request_no => null]" />
                <h1 class="text-2xl font-semibold text-slate-950">{{ $borrowRequest->request_no }}</h1>
                <p class="mt-1 text-sm text-slate-500">Due {{ $borrowRequest->due_date->format('Y-m-d') }}</p>
            </div>
            <x-status-badge :label="str_replace('_', ' ', ucfirst($borrowRequest->status))" :tone="$tone" />
        </div>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-lg border border-slate-200 bg-white p-6 lg:col-span-2">
            <h2 class="text-lg font-semibold text-slate-950">Request Details</h2>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Requested</dt><dd class="font-medium text-slate-900">{{ $borrowRequest->requested_at->format('Y-m-d') }}</dd></div>
                <div><dt class="text-slate-500">Approved by</dt><dd class="font-medium text-slate-900">{{ $borrowRequest->approver?->name ?? 'Not approved' }}</dd></div>
                <div><dt class="text-slate-500">Released</dt><dd class="font-medium text-slate-900">{{ $borrowRequest->released_at?->format('Y-m-d H:i') ?? 'Not released' }}</dd></div>
                <div><dt class="text-slate-500">Row version</dt><dd class="font-medium text-slate-900">{{ $borrowRequest->row_version }}</dd></div>
            </dl>
            <p class="mt-4 text-sm text-slate-700">{{ $borrowRequest->purpose }}</p>
            @if ($borrowRequest->staff_remarks)
                <div class="mt-4 rounded-md bg-slate-50 p-3 text-sm text-slate-700">{{ $borrowRequest->staff_remarks }}</div>
            @endif

            @can('cancel', $borrowRequest)
                <button type="button" x-data x-on:click="$dispatch('open-modal', 'cancel-request')" class="mt-6 rounded-md border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Cancel request</button>
                <x-confirm-modal name="cancel-request" title="Cancel request" description="Only pending requests can be cancelled.">
                    <form method="POST" action="{{ route('my-requests.cancel', $borrowRequest) }}">
                        @csrf
                        <input type="hidden" name="row_version" value="{{ $borrowRequest->row_version }}">
                        <x-danger-button>Confirm cancel</x-danger-button>
                    </form>
                </x-confirm-modal>
            @endcan
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-6">
            <h2 class="text-lg font-semibold text-slate-950">Audit Trail</h2>
            <div class="mt-4 space-y-3 text-sm">
                @forelse ($auditLogs as $log)
                    <div class="rounded-md border border-slate-200 p-3">
                        <div class="font-medium text-slate-900">{{ str_replace('_', ' ', ucfirst($log->action)) }}</div>
                        <div class="text-xs text-slate-500">{{ $log->created_at->format('Y-m-d H:i') }}</div>
                    </div>
                @empty
                    <div class="text-slate-500">No audit entries yet.</div>
                @endforelse
            </div>
        </section>
    </div>

    <section class="mt-6 rounded-lg border border-slate-200 bg-white p-6">
        <h2 class="text-lg font-semibold text-slate-950">Items And Returns</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500"><tr><th class="px-4 py-3">Item</th><th class="px-4 py-3">Requested</th><th class="px-4 py-3">Released</th><th class="px-4 py-3">Returned</th><th class="px-4 py-3">Condition</th></tr></thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($borrowRequest->items as $line)
                        <tr>
                            <td class="px-4 py-3">{{ $line->item?->asset_code }} - {{ $line->item?->name }}</td>
                            <td class="px-4 py-3">{{ $line->quantity_requested }}</td>
                            <td class="px-4 py-3">{{ $line->quantity_released }}</td>
                            <td class="px-4 py-3">{{ $line->returnedQuantity() }}</td>
                            <td class="px-4 py-3">{{ str_replace('_', ' ', ucfirst($line->condition_after ?? $line->condition_before ?? 'pending')) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-app-layout>
