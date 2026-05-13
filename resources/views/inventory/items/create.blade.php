<x-app-layout>
    <x-slot name="header">
        <x-breadcrumbs :items="['Inventory Items' => route('inventory.items.index'), 'Create' => null]" />
        <h1 class="text-2xl font-semibold text-slate-950">Add Inventory Item</h1>
    </x-slot>

    <form method="POST" action="{{ route('inventory.items.store') }}" enctype="multipart/form-data" class="space-y-6 rounded-lg border border-slate-200 bg-white p-6" data-draft-form="inventory-item" data-enhanced-form data-unsaved-check>
        @csrf
        @include('inventory.items.partials.form', ['mode' => 'create'])
    </form>
</x-app-layout>
