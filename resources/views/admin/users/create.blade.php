<x-app-layout>
    <x-slot name="header">
        <x-breadcrumbs :items="['Admin Users' => route('admin.users.index'), 'Create' => null]" />
        <h1 class="text-2xl font-semibold text-slate-950">Create User</h1>
    </x-slot>

    <form method="POST" action="{{ route('admin.users.store') }}" enctype="multipart/form-data" class="space-y-6 rounded-lg border border-slate-200 bg-white p-6">
        @csrf
        @include('admin.users.partials.form', ['mode' => 'create'])
    </form>
</x-app-layout>
