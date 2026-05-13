<x-app-layout>
    <x-slot name="header">
        <x-breadcrumbs :items="['Inventory Items' => route('inventory.items.index'), $item->asset_code => route('inventory.items.show', $item), 'Stock Adjustment' => null]" />
        <h1 class="text-2xl font-semibold text-slate-950">Stock Adjustment</h1>
    </x-slot>

    <section class="mb-6 rounded-lg border border-slate-200 bg-white p-6">
        <h2 class="text-lg font-semibold text-slate-950">{{ $item->name }}</h2>
        <p class="mt-1 text-sm text-slate-500">Current quantity: {{ $item->quantity_available }} {{ $item->unit }}</p>
    </section>

    <form method="POST" action="{{ route('inventory.items.stock-adjustment.store', $item) }}" class="space-y-5 rounded-lg border border-slate-200 bg-white p-6">
        @csrf
        <div>
            <x-input-label for="movement_type" value="Movement type *" />
            <select id="movement_type" name="movement_type" required class="mt-1 block w-full rounded-md border-slate-300 text-sm">
                @foreach ($types as $type)
                    <option value="{{ $type }}" @selected(old('movement_type') === $type)>{{ str_replace('_', ' ', ucfirst($type)) }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('movement_type')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="quantity_changed" value="Quantity changed *" />
            <x-text-input id="quantity_changed" name="quantity_changed" type="number" class="mt-1 block w-full" :value="old('quantity_changed')" required />
            <p class="mt-1 text-xs text-slate-500">Use positive numbers for in/out/release/return/damage/lost. Correction and adjust may use negative values.</p>
            <x-input-error :messages="$errors->get('quantity_changed')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="remarks" value="Reason *" />
            <textarea id="remarks" name="remarks" required rows="4" class="mt-1 block w-full rounded-md border-slate-300 text-sm">{{ old('remarks') }}</textarea>
            <x-input-error :messages="$errors->get('remarks')" class="mt-2" />
        </div>
        <div class="flex justify-end gap-3">
            <a href="{{ route('inventory.items.show', $item) }}" class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
            <button class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Record movement</button>
        </div>
    </form>
</x-app-layout>
