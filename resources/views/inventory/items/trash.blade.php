<x-app-layout>
    <x-slot name="header">
        <x-breadcrumbs :items="['Inventory Items' => route('inventory.items.index'), 'Trash' => null]" />
        <h1 class="text-2xl font-semibold text-slate-950">Inventory Trash</h1>
    </x-slot>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500"><tr><th class="px-4 py-3">Asset</th><th class="px-4 py-3">Name</th><th class="px-4 py-3">Deleted</th><th class="px-4 py-3 text-right">Action</th></tr></thead>
            <tbody class="divide-y divide-slate-200">
                @foreach ($items as $item)
                    <tr>
                        <td class="px-4 py-3">{{ $item->asset_code }}</td>
                        <td class="px-4 py-3">{{ $item->name }}</td>
                        <td class="px-4 py-3">{{ $item->deleted_at?->diffForHumans() }}</td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('inventory.items.restore', $item->id) }}">
                                @csrf
                                <button class="font-medium text-emerald-700">Restore</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $items->links() }}</div>
</x-app-layout>
