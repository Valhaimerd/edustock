<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <x-breadcrumbs :items="['Inventory Items' => route('inventory.items.index'), $item->asset_code => null]" />
                <h1 class="text-2xl font-semibold text-slate-950">{{ $item->name }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $item->asset_code }}</p>
            </div>
            <div class="flex gap-2">
                @can('update', $item)
                    <a href="{{ route('inventory.items.stock-adjustment', $item) }}" class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Stock adjustment</a>
                    <a href="{{ route('inventory.items.edit', $item) }}" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Edit</a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-lg border border-slate-200 bg-white p-6 lg:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-slate-950">Item Details</h2>
                <x-status-badge :label="str_replace('_', ' ', ucfirst($item->availability_status))" :tone="$item->availability_status === 'low_stock' ? 'warning' : 'success'" />
            </div>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Category</dt><dd class="font-medium text-slate-900">{{ $item->category?->name }}</dd></div>
                <div><dt class="text-slate-500">Location</dt><dd class="font-medium text-slate-900">{{ $item->location?->name }}</dd></div>
                <div><dt class="text-slate-500">Quantity</dt><dd class="font-medium text-slate-900">{{ $item->quantity_available }} {{ $item->unit }}</dd></div>
                <div><dt class="text-slate-500">Low threshold</dt><dd class="font-medium text-slate-900">{{ $item->low_stock_threshold }}</dd></div>
                <div><dt class="text-slate-500">Condition</dt><dd class="font-medium text-slate-900">{{ str_replace('_', ' ', ucfirst($item->condition_status)) }}</dd></div>
                <div><dt class="text-slate-500">Row version</dt><dd class="font-medium text-slate-900">{{ $item->row_version }}</dd></div>
                <div><dt class="text-slate-500">Brand/model</dt><dd class="font-medium text-slate-900">{{ trim(($item->brand ?? '').' '.($item->model ?? '')) ?: 'Not set' }}</dd></div>
                <div><dt class="text-slate-500">Serial number</dt><dd class="font-medium text-slate-900">{{ $item->serial_number ?? 'Not set' }}</dd></div>
            </dl>
            <p class="mt-4 text-sm text-slate-600">{{ $item->description }}</p>

            @can('delete', $item)
                <form method="POST" action="{{ route('inventory.items.destroy', $item) }}" class="mt-6" onsubmit="return confirm('Move this item to trash? Related images: {{ $impact['images'] }}, stock movements: {{ $impact['stock_movements'] }}, borrowing lines: {{ $impact['borrowing_lines'] }}.')">
                    @csrf
                    @method('DELETE')
                    <button class="rounded-md border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Soft delete item</button>
                </form>
            @endcan
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-6">
            <h2 class="text-lg font-semibold text-slate-950">Images</h2>
            <div class="mt-4 space-y-3">
                @foreach ($item->images as $image)
                    <div class="rounded-md border border-slate-200 p-3 text-sm">
                        <div class="truncate text-slate-700">{{ $image->image_path }}</div>
                        @if ($image->is_primary)<x-status-badge label="Primary" tone="success" class="mt-2" />@endif
                        @can('update', $item)
                            <form method="POST" action="{{ route('inventory.items.images.destroy', [$item, $image]) }}" class="mt-2">
                                @csrf
                                @method('DELETE')
                                <button class="text-xs font-medium text-rose-700">Delete image</button>
                            </form>
                        @endcan
                    </div>
                @endforeach
            </div>
            @can('update', $item)
                <form method="POST" action="{{ route('inventory.items.images.store', $item) }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                    @csrf
                    <input type="file" name="image" accept="image/*" required class="block w-full text-sm">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_primary" value="1" class="rounded border-slate-300 text-emerald-700"> Primary image</label>
                    <button class="rounded-md bg-emerald-700 px-3 py-2 text-sm font-semibold text-white">Upload</button>
                </form>
            @endcan
        </section>
    </div>

    <section class="mt-6 rounded-lg border border-slate-200 bg-white p-6">
        <h2 class="text-lg font-semibold text-slate-950">Recent Stock Movements</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500"><tr><th class="px-4 py-3">Type</th><th class="px-4 py-3">Before</th><th class="px-4 py-3">Change</th><th class="px-4 py-3">After</th><th class="px-4 py-3">Actor</th><th class="px-4 py-3">Date</th></tr></thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($item->stockMovements->take(10) as $movement)
                        <tr><td class="px-4 py-3">{{ $movement->movement_type }}</td><td class="px-4 py-3">{{ $movement->quantity_before }}</td><td class="px-4 py-3">{{ $movement->quantity_changed }}</td><td class="px-4 py-3">{{ $movement->quantity_after }}</td><td class="px-4 py-3">{{ $movement->user?->name }}</td><td class="px-4 py-3">{{ $movement->created_at->format('Y-m-d H:i') }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-app-layout>
