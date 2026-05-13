<x-app-layout>
    <x-slot name="header">
        <x-breadcrumbs :items="['Inventory' => route('inventory.items.index'), 'Locations' => null]" />
        <h1 class="text-2xl font-semibold text-slate-950">Locations</h1>
    </x-slot>

    @php($formAction = $editing ? route('inventory.locations.update', $editing) : route('inventory.locations.store'))
    <form method="POST" action="{{ $formAction }}" class="mb-6 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 md:grid-cols-6">
        @csrf
        @if($editing) @method('PUT') @endif
        <x-text-input name="name" value="{{ old('name', $editing?->name) }}" placeholder="Name *" required />
        <x-text-input name="building" value="{{ old('building', $editing?->building) }}" placeholder="Building" />
        <x-text-input name="room" value="{{ old('room', $editing?->room) }}" placeholder="Room" />
        <select name="custodian_id" class="rounded-md border-slate-300 text-sm"><option value="">No custodian</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected((string) old('custodian_id', $editing?->custodian_id) === (string) $user->id)>{{ $user->name }}</option>@endforeach</select>
        <select name="status" class="rounded-md border-slate-300 text-sm"><option value="active" @selected(old('status', $editing?->status) === 'active')>Active</option><option value="inactive" @selected(old('status', $editing?->status) === 'inactive')>Inactive</option></select>
        <button class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">{{ $editing ? 'Update' : 'Create' }} location</button>
    </form>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500"><tr><th class="px-4 py-3">Name</th><th class="px-4 py-3">Building</th><th class="px-4 py-3">Room</th><th class="px-4 py-3">Items</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-200">
                @foreach ($locations as $location)
                    <tr class="{{ $location->trashed() ? 'bg-slate-50 text-slate-500' : '' }}">
                        <td class="px-4 py-3 font-medium">{{ $location->name }}</td><td class="px-4 py-3">{{ $location->building }}</td><td class="px-4 py-3">{{ $location->room }}</td><td class="px-4 py-3">{{ $location->items_count }}</td>
                        <td class="px-4 py-3"><x-status-badge :label="$location->trashed() ? 'Deleted' : ucfirst($location->status)" :tone="$location->trashed() ? 'danger' : 'success'" /></td>
                        <td class="px-4 py-3 text-right">
                            @if($location->trashed())
                                <form method="POST" action="{{ route('inventory.locations.restore', $location->id) }}">@csrf<button class="font-medium text-emerald-700">Restore</button></form>
                            @else
                                <a href="{{ route('inventory.locations.index', ['edit' => $location->id]) }}" class="font-medium text-emerald-700">Edit</a>
                                <form method="POST" action="{{ route('inventory.locations.destroy', $location) }}" class="inline" onsubmit="return confirm('Move location to trash? Related items: {{ $location->items_count }}.')">@csrf @method('DELETE') <button class="ml-3 font-medium text-rose-700">Delete</button></form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $locations->links() }}</div>
</x-app-layout>
