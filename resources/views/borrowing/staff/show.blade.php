<x-app-layout>
    <x-slot name="header">
        @php $tone = match ($borrowRequest->status) { 'approved', 'returned' => 'success', 'pending', 'released', 'partially_returned' => 'warning', 'rejected', 'cancelled', 'damaged', 'lost', 'overdue' => 'danger', default => 'neutral' }; @endphp
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <x-breadcrumbs :items="['Staff Borrow Requests' => route('staff.borrow-requests.index'), $borrowRequest->request_no => null]" />
                <h1 class="text-2xl font-semibold text-slate-950">{{ $borrowRequest->request_no }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $borrowRequest->borrower?->name }} · due {{ $borrowRequest->due_date->format('Y-m-d') }}</p>
            </div>
            <x-status-badge :label="str_replace('_', ' ', ucfirst($borrowRequest->status))" :tone="$tone" />
        </div>
    </x-slot>

    @if ($errors->any())
        <div class="mb-4 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-lg border border-slate-200 bg-white p-6 lg:col-span-2">
            <h2 class="text-lg font-semibold text-slate-950">Request Details</h2>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Borrower</dt><dd class="font-medium text-slate-900">{{ $borrowRequest->borrower?->name }}</dd></div>
                <div><dt class="text-slate-500">Requested</dt><dd class="font-medium text-slate-900">{{ $borrowRequest->requested_at->format('Y-m-d') }}</dd></div>
                <div><dt class="text-slate-500">Approved by</dt><dd class="font-medium text-slate-900">{{ $borrowRequest->approver?->name ?? 'Not approved' }}</dd></div>
                <div><dt class="text-slate-500">Row version</dt><dd class="font-medium text-slate-900">{{ $borrowRequest->row_version }}</dd></div>
            </dl>
            <p class="mt-4 text-sm text-slate-700">{{ $borrowRequest->purpose }}</p>
            @if ($borrowRequest->staff_remarks)
                <div class="mt-4 rounded-md bg-slate-50 p-3 text-sm text-slate-700">{{ $borrowRequest->staff_remarks }}</div>
            @endif

            <div class="mt-6 flex flex-wrap gap-2">
                @can('approve', $borrowRequest)
                    <button type="button" x-data x-on:click="$dispatch('open-modal', 'approve-request')" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Approve</button>
                @endcan
                @can('reject', $borrowRequest)
                    <button type="button" x-data x-on:click="$dispatch('open-modal', 'reject-request')" class="rounded-md border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Reject</button>
                @endcan
                @can('release', $borrowRequest)
                    <button type="button" x-data x-on:click="$dispatch('open-modal', 'release-request')" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Release</button>
                @endcan
                @can('cancel', $borrowRequest)
                    <button type="button" x-data x-on:click="$dispatch('open-modal', 'cancel-request')" class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</button>
                @endcan
            </div>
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
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500"><tr><th class="px-4 py-3">Item</th><th class="px-4 py-3">Requested</th><th class="px-4 py-3">Released</th><th class="px-4 py-3">Returned</th><th class="px-4 py-3">Condition</th><th class="px-4 py-3 text-right">Return</th></tr></thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($borrowRequest->items as $line)
                        <tr>
                            <td class="px-4 py-3">{{ $line->item?->asset_code }} - {{ $line->item?->name }}</td>
                            <td class="px-4 py-3">{{ $line->quantity_requested }}</td>
                            <td class="px-4 py-3">{{ $line->quantity_released }}</td>
                            <td class="px-4 py-3">{{ $line->returnedQuantity() }}</td>
                            <td class="px-4 py-3">{{ str_replace('_', ' ', ucfirst($line->condition_after ?? $line->condition_before ?? 'pending')) }}</td>
                            <td class="px-4 py-3 text-right">
                                @can('processReturn', $line)
                                    <a href="{{ route('returns.create', $line) }}" class="font-medium text-emerald-700">Process return</a>
                                @else
                                    <span class="text-slate-400">Unavailable</span>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <x-confirm-modal name="approve-request" title="Approve request" description="Approve this borrowing request for release.">
        <form method="POST" action="{{ route('staff.borrow-requests.approve', $borrowRequest) }}" class="space-y-3">
            @csrf
            <input type="hidden" name="row_version" value="{{ $borrowRequest->row_version }}">
            <textarea name="remarks" rows="2" placeholder="Remarks" class="w-full rounded-md border-slate-300 text-sm"></textarea>
            <x-primary-button>Approve</x-primary-button>
        </form>
    </x-confirm-modal>
    <x-confirm-modal name="reject-request" title="Reject request" description="A rejection reason is required.">
        <form method="POST" action="{{ route('staff.borrow-requests.reject', $borrowRequest) }}" class="space-y-3">
            @csrf
            <input type="hidden" name="row_version" value="{{ $borrowRequest->row_version }}">
            <textarea name="reason" rows="2" required placeholder="Reason" class="w-full rounded-md border-slate-300 text-sm"></textarea>
            <x-danger-button>Reject</x-danger-button>
        </form>
    </x-confirm-modal>
    <x-confirm-modal name="release-request" title="Release request" description="This deducts released quantities from available stock.">
        <form method="POST" action="{{ route('staff.borrow-requests.release', $borrowRequest) }}" class="space-y-3">
            @csrf
            <input type="hidden" name="row_version" value="{{ $borrowRequest->row_version }}">
            <textarea name="remarks" rows="2" placeholder="Release remarks" class="w-full rounded-md border-slate-300 text-sm"></textarea>
            <x-primary-button>Release</x-primary-button>
        </form>
    </x-confirm-modal>
    <x-confirm-modal name="cancel-request" title="Cancel request" description="Staff cancellation requires remarks.">
        <form method="POST" action="{{ route('staff.borrow-requests.cancel', $borrowRequest) }}" class="space-y-3">
            @csrf
            <input type="hidden" name="row_version" value="{{ $borrowRequest->row_version }}">
            <textarea name="remarks" rows="2" required placeholder="Cancellation remarks" class="w-full rounded-md border-slate-300 text-sm"></textarea>
            <x-danger-button>Cancel request</x-danger-button>
        </form>
    </x-confirm-modal>
</x-app-layout>
