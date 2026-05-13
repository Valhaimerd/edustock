<x-app-layout>
    <x-slot name="header">
        <div>
            <x-breadcrumbs :items="['Returns' => null]" />
            <h1 class="text-2xl font-semibold text-slate-950">Process Returns</h1>
        </div>
    </x-slot>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                <tr><th class="px-4 py-3">Request</th><th class="px-4 py-3">Borrower</th><th class="px-4 py-3">Item</th><th class="px-4 py-3">Remaining</th><th class="px-4 py-3">Due</th><th class="px-4 py-3 text-right">Action</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($lines as $line)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $line->borrowRequest?->request_no }}</td>
                        <td class="px-4 py-3">{{ $line->borrowRequest?->borrower?->name }}</td>
                        <td class="px-4 py-3">{{ $line->item?->asset_code }} - {{ $line->item?->name }}</td>
                        <td class="px-4 py-3">{{ $line->remainingReturnQuantity() }}</td>
                        <td class="px-4 py-3">{{ $line->borrowRequest?->due_date?->format('Y-m-d') }}</td>
                        <td class="px-4 py-3 text-right">
                            @can('processReturn', $line)
                                <a href="{{ route('returns.create', $line) }}" class="font-medium text-emerald-700">Record return</a>
                            @else
                                <span class="text-slate-400">Unavailable</span>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No released items are waiting for return.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $lines->links() }}</div>
</x-app-layout>
