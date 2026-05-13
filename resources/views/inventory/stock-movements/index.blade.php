<x-app-layout>
    <x-slot name="header">
        <x-breadcrumbs :items="['Inventory' => route('inventory.items.index'), 'Stock Movements' => null]" />
        <h1 class="text-2xl font-semibold text-slate-950">Stock Movements</h1>
    </x-slot>

    <form method="GET" class="mb-4 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 md:grid-cols-3">
        <select name="movement_type" class="rounded-md border-slate-300 text-sm"><option value="">All movement types</option>@foreach($types as $type)<option value="{{ $type }}" @selected(request('movement_type') === $type)>{{ str_replace('_', ' ', ucfirst($type)) }}</option>@endforeach</select>
        <select name="item_id" class="rounded-md border-slate-300 text-sm"><option value="">All items</option>@foreach($items as $item)<option value="{{ $item->id }}" @selected((string) request('item_id') === (string) $item->id)>{{ $item->asset_code }} - {{ $item->name }}</option>@endforeach</select>
        <button class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Filter</button>
    </form>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500"><tr><th class="px-4 py-3">Item</th><th class="px-4 py-3">Type</th><th class="px-4 py-3">Before</th><th class="px-4 py-3">Changed</th><th class="px-4 py-3">After</th><th class="px-4 py-3">Actor</th><th class="px-4 py-3">Date</th></tr></thead>
            <tbody class="divide-y divide-slate-200">
                @foreach ($movements as $movement)
                    <tr>
                        <td class="px-4 py-3">{{ $movement->item?->asset_code }} - {{ $movement->item?->name }}</td>
                        <td class="px-4 py-3"><x-status-badge :label="$movement->movement_type" tone="neutral" /></td>
                        <td class="px-4 py-3">{{ $movement->quantity_before }}</td>
                        <td class="px-4 py-3">{{ $movement->quantity_changed }}</td>
                        <td class="px-4 py-3">{{ $movement->quantity_after }}</td>
                        <td class="px-4 py-3">{{ $movement->user?->name }}</td>
                        <td class="px-4 py-3">{{ $movement->created_at->format('Y-m-d H:i') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $movements->links() }}</div>
</x-app-layout>
