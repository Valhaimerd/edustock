<x-app-layout>
    <x-slot name="header">
        <div>
            <x-breadcrumbs :items="['Returns' => route('returns.process'), 'Return Record' => null]" />
            <h1 class="text-2xl font-semibold text-slate-950">Return Record</h1>
        </div>
    </x-slot>

    <section class="rounded-lg border border-slate-200 bg-white p-6">
        <h2 class="text-lg font-semibold text-slate-950">{{ $returnRecord->borrowRequestItem?->item?->asset_code }} - {{ $returnRecord->borrowRequestItem?->item?->name }}</h2>
        <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
            <div><dt class="text-slate-500">Request</dt><dd class="font-medium text-slate-900">{{ $returnRecord->borrowRequestItem?->borrowRequest?->request_no }}</dd></div>
            <div><dt class="text-slate-500">Borrower</dt><dd class="font-medium text-slate-900">{{ $returnRecord->borrowRequestItem?->borrowRequest?->borrower?->name }}</dd></div>
            <div><dt class="text-slate-500">Received by</dt><dd class="font-medium text-slate-900">{{ $returnRecord->receiver?->name }}</dd></div>
            <div><dt class="text-slate-500">Quantity</dt><dd class="font-medium text-slate-900">{{ $returnRecord->quantity_returned }}</dd></div>
            @php $conditionTone = in_array($returnRecord->return_condition, ['damaged', 'lost'], true) ? 'danger' : ($returnRecord->return_condition === 'incomplete' ? 'warning' : 'success'); @endphp
            <div><dt class="text-slate-500">Condition</dt><dd class="font-medium text-slate-900"><x-status-badge :label="str_replace('_', ' ', ucfirst($returnRecord->return_condition))" :tone="$conditionTone" /></dd></div>
            <div><dt class="text-slate-500">Returned</dt><dd class="font-medium text-slate-900">{{ $returnRecord->returned_at->format('Y-m-d H:i') }}</dd></div>
        </dl>
        @if ($returnRecord->remarks)
            <div class="mt-4 rounded-md bg-slate-50 p-3 text-sm text-slate-700">{{ $returnRecord->remarks }}</div>
        @endif
    </section>

    <x-audit-trail-panel :logs="$auditLogs" class="mt-6" />
</x-app-layout>
