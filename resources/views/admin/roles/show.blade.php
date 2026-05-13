<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <x-breadcrumbs :items="['Roles' => route('admin.roles.index'), $role->name => null]" />
                <h1 class="text-2xl font-semibold text-slate-950">{{ $role->name }}</h1>
            </div>
            <a href="{{ route('admin.roles.edit', $role) }}" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Edit permissions</a>
        </div>
    </x-slot>

    <section class="rounded-lg border border-slate-200 bg-white p-6">
        <p class="text-sm text-slate-600">{{ $role->description }}</p>
        <div class="mt-6 grid gap-3 md:grid-cols-3">
            @foreach ($role->permissions->groupBy('module') as $module => $permissions)
                <div class="rounded-md border border-slate-200 p-4">
                    <h2 class="font-semibold text-slate-950">{{ ucfirst($module) }}</h2>
                    <ul class="mt-2 space-y-1 text-sm text-slate-600">
                        @foreach ($permissions as $permission)
                            <li>{{ $permission->name }}</li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>
</x-app-layout>
