<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <x-breadcrumbs :items="['Inventory Items' => null]" />
                <h1 class="text-2xl font-semibold text-slate-950">Inventory Items</h1>
            </div>
            <div class="flex gap-2">
                @if (Auth::user()->hasPermission('inventory.import'))
                    <a href="{{ route('inventory.import.index') }}" class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Import CSV</a>
                @endif
                @can('export', \App\Models\Item::class)
                    <a href="{{ route('inventory.items.export', request()->query()) }}" class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Export CSV</a>
                @endcan
                @can('create', \App\Models\Item::class)
                    <a href="{{ route('inventory.items.create') }}" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Add item</a>
                @endcan
            </div>
        </div>
    </x-slot>

    <form method="GET" class="mb-4 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 md:grid-cols-4" data-enhanced-form>
        <x-text-input name="search" value="{{ request('search') }}" placeholder="Search inventory" />
        <x-text-input name="asset_code_search" value="{{ request('asset_code_search') }}" placeholder="Asset code only" />
        <x-text-input name="name_search" value="{{ request('name_search') }}" placeholder="Item name only" />
        <x-text-input name="serial_search" value="{{ request('serial_search') }}" placeholder="Serial only" />
        <select name="category_id" class="rounded-md border-slate-300 text-sm">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <select name="location_id" class="rounded-md border-slate-300 text-sm">
            <option value="">All locations</option>
            @foreach ($locations as $location)
                <option value="{{ $location->id }}" @selected((string) request('location_id') === (string) $location->id)>{{ $location->name }}</option>
            @endforeach
        </select>
        <select name="availability_status" class="rounded-md border-slate-300 text-sm">
            <option value="">All availability</option>
            @foreach ($availabilities as $status)
                <option value="{{ $status }}" @selected(request('availability_status') === $status)>{{ str_replace('_', ' ', ucfirst($status)) }}</option>
            @endforeach
        </select>
        <select name="condition_status" class="rounded-md border-slate-300 text-sm">
            <option value="">All conditions</option>
            @foreach ($conditions as $status)
                <option value="{{ $status }}" @selected(request('condition_status') === $status)>{{ str_replace('_', ' ', ucfirst($status)) }}</option>
            @endforeach
        </select>
        <x-text-input name="created_from" type="date" value="{{ request('created_from') }}" />
        <x-text-input name="created_to" type="date" value="{{ request('created_to') }}" />
        <select name="per_page" class="rounded-md border-slate-300 text-sm">
            @foreach ([10, 25, 50, 100] as $size)
                <option value="{{ $size }}" @selected((int) request('per_page', 10) === $size)>{{ $size }} rows</option>
            @endforeach
        </select>
        <button class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Apply filters</button>
    </form>

    <form method="POST" action="{{ route('inventory.items.bulk') }}" id="bulk-form">
        @csrf
        @if (Auth::user()->hasPermission('inventory.delete') || Auth::user()->hasPermission('inventory.export'))
            <div class="mb-3 flex flex-wrap items-center gap-2 rounded-lg border border-slate-200 bg-white p-3">
                <select name="action" class="rounded-md border-slate-300 text-sm">
                    <option value="export">Bulk export</option>
                    <option value="soft_delete">Bulk soft delete</option>
                    <option value="status_update">Bulk status update</option>
                </select>
                <select name="availability_status" class="rounded-md border-slate-300 text-sm">
                    @foreach ($availabilities as $status)
                        <option value="{{ $status }}">{{ str_replace('_', ' ', ucfirst($status)) }}</option>
                    @endforeach
                </select>
                <button type="button" data-open-bulk-modal x-data x-on:click="$dispatch('open-modal', 'bulk-items')" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Apply</button>
                <details class="relative">
                    <summary class="cursor-pointer rounded-md border border-slate-200 px-3 py-2 text-sm text-slate-700">Columns</summary>
                    <div class="absolute right-0 z-10 mt-2 w-60 rounded-md border border-slate-200 bg-white p-3 shadow-lg">
                        @foreach (['asset_code' => 'Asset Code', 'name' => 'Name', 'category' => 'Category', 'location' => 'Location', 'quantity_available' => 'Quantity', 'condition_status' => 'Condition', 'availability_status' => 'Availability', 'created_at' => 'Created'] as $column => $label)
                            <label class="flex items-center gap-2 py-1 text-sm"><input type="checkbox" data-column-toggle="{{ $column }}" checked class="rounded border-slate-300 text-emerald-600"> {{ $label }}</label>
                        @endforeach
                    </div>
                </details>
            </div>
        @endif

        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm" data-inventory-table data-column-table="inventory">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3"><input type="checkbox" data-check-all class="rounded border-slate-300 text-emerald-700"></th>
                        @foreach (['asset_code' => 'Asset Code', 'name' => 'Name', 'category' => 'Category', 'location' => 'Location', 'quantity_available' => 'Quantity', 'condition_status' => 'Condition', 'availability_status' => 'Availability', 'created_at' => 'Created'] as $column => $label)
                            <th class="px-4 py-3" data-column="{{ $column }}">
                                <a href="{{ route('inventory.items.index', array_merge(request()->query(), ['sort' => $column, 'direction' => request('direction') === 'asc' ? 'desc' : 'asc'])) }}">{{ $label }}</a>
                            </th>
                        @endforeach
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($items as $item)
                        <tr>
                            <td class="px-4 py-3"><input type="checkbox" name="item_ids[]" value="{{ $item->id }}" class="rounded border-slate-300 text-emerald-700"></td>
                            <td class="px-4 py-3 font-medium text-slate-900" data-column="asset_code">{{ $item->asset_code }}</td>
                            <td class="px-4 py-3" data-column="name">{{ $item->name }}</td>
                            <td class="px-4 py-3" data-column="category">{{ $item->category?->name }}</td>
                            <td class="px-4 py-3" data-column="location">{{ $item->location?->name }}</td>
                            <td class="px-4 py-3" data-column="quantity_available">{{ $item->quantity_available }} {{ $item->unit }}</td>
                            <td class="px-4 py-3" data-column="condition_status"><x-status-badge :label="str_replace('_', ' ', ucfirst($item->condition_status))" tone="neutral" /></td>
                            <td class="px-4 py-3" data-column="availability_status"><x-status-badge :label="str_replace('_', ' ', ucfirst($item->availability_status))" :tone="$item->availability_status === 'low_stock' ? 'warning' : 'success'" /></td>
                            <td class="px-4 py-3 text-slate-500" data-column="created_at">{{ $item->created_at->format('Y-m-d') }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('inventory.items.show', $item) }}" class="font-medium text-emerald-700">View</a>
                                @can('update', $item)
                                    <span class="mx-2 text-slate-300">|</span><a href="{{ route('inventory.items.edit', $item) }}" class="font-medium text-emerald-700">Edit</a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="px-4 py-8 text-center text-slate-500">No inventory items match the filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>

    <x-confirm-modal name="bulk-items" title="Apply bulk inventory action" description="Review the selected count and add your current password for soft deletes.">
        <div class="space-y-4 text-left">
            <div class="rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                Selected items: <span data-bulk-selected-count>0</span>. Bulk soft delete preserves item history but hides selected records from active lists.
            </div>
            <label class="block text-sm font-medium text-slate-700">
                Current password for soft delete
                <input type="password" name="current_password" form="bulk-form" autocomplete="current-password" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
            </label>
            <x-input-error :messages="$errors->get('current_password')" />
            <x-primary-button type="submit" form="bulk-form">Apply action</x-primary-button>
        </div>
    </x-confirm-modal>

    <div class="mt-4">{{ $items->links() }}</div>

    <script>
        (() => {
            const checkAll = document.querySelector('[data-check-all]');
            checkAll?.addEventListener('change', () => document.querySelectorAll('input[name="item_ids[]"]').forEach(cb => cb.checked = checkAll.checked));
            const key = 'edustock.inventory.columns';
            const hidden = new Set(JSON.parse(localStorage.getItem(key) || '[]'));
            const apply = () => document.querySelectorAll('[data-column]').forEach(cell => cell.classList.toggle('hidden', hidden.has(cell.dataset.column)));
            document.querySelectorAll('[data-column-toggle]').forEach(toggle => {
                toggle.checked = !hidden.has(toggle.dataset.columnToggle);
                toggle.addEventListener('change', () => {
                    toggle.checked ? hidden.delete(toggle.dataset.columnToggle) : hidden.add(toggle.dataset.columnToggle);
                    localStorage.setItem(key, JSON.stringify([...hidden]));
                    apply();
                });
            });
            const updateSelected = () => {
                const count = document.querySelectorAll('input[name="item_ids[]"]:checked').length;
                document.querySelectorAll('[data-bulk-selected-count]').forEach(node => node.textContent = count);
            };
            document.querySelectorAll('input[name="item_ids[]"], [data-check-all]').forEach(node => node.addEventListener('change', updateSelected));
            document.querySelector('[data-open-bulk-modal]')?.addEventListener('click', () => {
                updateSelected();
                localStorage.setItem(key, JSON.stringify([...hidden]));
            });
            apply();
        })();
    </script>
</x-app-layout>
