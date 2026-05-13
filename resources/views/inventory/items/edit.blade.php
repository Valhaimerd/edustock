<x-app-layout>
    <x-slot name="header">
        <x-breadcrumbs :items="['Inventory Items' => route('inventory.items.index'), $item->asset_code => route('inventory.items.show', $item), 'Edit' => null]" />
        <h1 class="text-2xl font-semibold text-slate-950">Edit Inventory Item</h1>
    </x-slot>

    <form method="POST" action="{{ route('inventory.items.update', $item) }}" class="space-y-6 rounded-lg border border-slate-200 bg-white p-6" data-draft-form="inventory-item-{{ $item->id }}" data-enhanced-form data-unsaved-check>
        @csrf
        @method('PUT')
        @include('inventory.items.partials.form', ['mode' => 'edit'])
    </form>
</x-app-layout>
