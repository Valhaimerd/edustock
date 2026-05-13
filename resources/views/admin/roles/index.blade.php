<x-app-layout>
    <x-slot name="header">
        <x-breadcrumbs :items="['Roles' => null]" />
        <h1 class="text-2xl font-semibold text-slate-950">Roles And Permissions</h1>
    </x-slot>

    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($roles as $role)
            <a href="{{ route('admin.roles.show', $role) }}" class="rounded-lg border border-slate-200 bg-white p-5 hover:border-emerald-300">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold text-slate-950">{{ $role->name }}</h2>
                    <x-status-badge :label="$role->is_system_default ? 'System' : 'Custom'" tone="neutral" />
                </div>
                <p class="mt-2 text-sm text-slate-600">{{ $role->description }}</p>
                <div class="mt-4 text-xs font-medium text-slate-500">{{ $role->users_count }} users / {{ $role->permissions_count }} permissions</div>
            </a>
        @endforeach
    </div>
</x-app-layout>
