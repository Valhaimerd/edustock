<x-app-layout>
    <x-slot name="header">
        <x-breadcrumbs :items="['Roles' => route('admin.roles.index'), $role->name => route('admin.roles.show', $role), 'Edit' => null]" />
        <h1 class="text-2xl font-semibold text-slate-950">Edit Role Permissions</h1>
    </x-slot>

    <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="space-y-6 rounded-lg border border-slate-200 bg-white p-6">
        @csrf
        @method('PUT')

        @foreach ($permissions as $module => $modulePermissions)
            <section>
                <h2 class="font-semibold text-slate-950">{{ ucfirst($module) }}</h2>
                <div class="mt-3 grid gap-2 md:grid-cols-3">
                    @foreach ($modulePermissions as $permission)
                        <label class="flex items-center gap-2 rounded-md border border-slate-200 p-3 text-sm">
                            <input type="checkbox" name="permissions[]" value="{{ $permission->id }}" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-500" @checked($role->permissions->contains($permission))>
                            <span>{{ $permission->name }}</span>
                        </label>
                    @endforeach
                </div>
            </section>
        @endforeach

        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.roles.show', $role) }}" class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
            <button class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Save permissions</button>
        </div>
    </form>
</x-app-layout>
