<x-app-layout>
    <x-slot name="header">
        <x-breadcrumbs :items="['Admin Users' => route('admin.users.index'), $user->name => route('admin.users.show', $user), 'Edit' => null]" />
        <h1 class="text-2xl font-semibold text-slate-950">Edit User</h1>
    </x-slot>

    <form method="POST" action="{{ route('admin.users.update', $user) }}" enctype="multipart/form-data" class="space-y-6 rounded-lg border border-slate-200 bg-white p-6">
        @csrf
        @method('PUT')
        @include('admin.users.partials.form', ['mode' => 'edit'])
    </form>
</x-app-layout>
