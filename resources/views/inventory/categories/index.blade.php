<x-app-layout>
    <x-slot name="header">
        <x-breadcrumbs :items="['Inventory' => route('inventory.items.index'), 'Categories' => null]" />
        <h1 class="text-2xl font-semibold text-slate-950">Categories</h1>
    </x-slot>

    @php($formAction = $editing ? route('inventory.categories.update', $editing) : route('inventory.categories.store'))
    <form method="POST" action="{{ $formAction }}" class="mb-6 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 md:grid-cols-5">
        @csrf
        @if($editing) @method('PUT') @endif
        <x-text-input name="name" value="{{ old('name', $editing?->name) }}" placeholder="Name *" required />
        <x-text-input name="code" value="{{ old('code', $editing?->code) }}" placeholder="Code *" required />
        <select name="status" class="rounded-md border-slate-300 text-sm">
            <option value="active" @selected(old('status', $editing?->status) === 'active')>Active</option>
            <option value="inactive" @selected(old('status', $editing?->status) === 'inactive')>Inactive</option>
        </select>
        <x-text-input name="description" value="{{ old('description', $editing?->description) }}" placeholder="Description" />
        <button class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">{{ $editing ? 'Update' : 'Create' }} category</button>
    </form>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500"><tr><th class="px-4 py-3">Name</th><th class="px-4 py-3">Code</th><th class="px-4 py-3">Items</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-200">
                @foreach ($categories as $category)
                    <tr class="{{ $category->trashed() ? 'bg-slate-50 text-slate-500' : '' }}">
                        <td class="px-4 py-3 font-medium">{{ $category->name }}</td>
                        <td class="px-4 py-3">{{ $category->code }}</td>
                        <td class="px-4 py-3">{{ $category->items_count }}</td>
                        <td class="px-4 py-3"><x-status-badge :label="$category->trashed() ? 'Deleted' : ucfirst($category->status)" :tone="$category->trashed() ? 'danger' : 'success'" /></td>
                        <td class="px-4 py-3 text-right">
                            @if($category->trashed())
                                <form method="POST" action="{{ route('inventory.categories.restore', $category->id) }}">@csrf<button class="font-medium text-emerald-700">Restore</button></form>
                            @else
                                <a href="{{ route('inventory.categories.index', ['edit' => $category->id]) }}" class="font-medium text-emerald-700">Edit</a>
                                <form method="POST" action="{{ route('inventory.categories.destroy', $category) }}" class="inline" onsubmit="return confirm('Move category to trash? Related items: {{ $category->items_count }}.')">@csrf @method('DELETE') <button class="ml-3 font-medium text-rose-700">Delete</button></form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $categories->links() }}</div>
</x-app-layout>
