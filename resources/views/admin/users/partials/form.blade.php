@php
    $selectedRoles = old('roles', $user->exists ? $user->roles->pluck('id')->all() : []);
@endphp

<div class="grid gap-5 md:grid-cols-2">
    <div>
        <x-input-label for="name" value="Name *" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $user->name)" required />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="email" value="Email *" />
        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required />
        <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="username" value="Username" />
        <x-text-input id="username" name="username" class="mt-1 block w-full" :value="old('username', $user->username)" />
        <x-input-error :messages="$errors->get('username')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="phone" value="Phone" />
        <x-text-input id="phone" name="phone" class="mt-1 block w-full" :value="old('phone', $user->phone)" />
        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="status" value="Status *" />
        <select id="status" name="status" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
            @foreach (['active', 'inactive', 'suspended', 'locked'] as $status)
                <option value="{{ $status }}" @selected(old('status', $user->status) === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('status')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="avatar" value="Avatar" />
        <input id="avatar" name="avatar" type="file" accept="image/*" class="mt-1 block w-full text-sm text-slate-600 file:mr-4 file:rounded-md file:border-0 file:bg-emerald-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-emerald-700" />
        <x-input-error :messages="$errors->get('avatar')" class="mt-2" />
    </div>
</div>

@if ($mode === 'create')
    <div>
        <x-input-label for="password" value="Initial password" />
        <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" />
        <p class="mt-1 text-xs text-slate-500">Leave blank to generate a secure password and send a setup link.</p>
        <x-input-error :messages="$errors->get('password')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="password_confirmation" value="Confirm initial password" />
        <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" />
    </div>
@endif

<div>
    <div class="mb-2 text-sm font-medium text-slate-700">Roles *</div>
    <div class="grid gap-3 md:grid-cols-2">
        @foreach ($roles as $role)
            <label class="flex items-start gap-3 rounded-md border border-slate-200 p-3">
                <input type="checkbox" name="roles[]" value="{{ $role->id }}" class="mt-1 rounded border-slate-300 text-emerald-700 focus:ring-emerald-500" @checked(in_array($role->id, $selectedRoles))>
                <span>
                    <span class="block text-sm font-medium text-slate-900">{{ $role->name }}</span>
                    <span class="block text-xs text-slate-500">{{ $role->description }}</span>
                </span>
            </label>
        @endforeach
    </div>
    <x-input-error :messages="$errors->get('roles')" class="mt-2" />
</div>

<label class="flex items-center gap-2">
    <input type="checkbox" name="mfa_enabled" value="1" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-500" @checked(old('mfa_enabled', $user->mfa_enabled))>
    <span class="text-sm text-slate-700">Require MFA for this user</span>
</label>

<div class="flex justify-end gap-3">
    <a href="{{ $user->exists ? route('admin.users.show', $user) : route('admin.users.index') }}" class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
    <button class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Save user</button>
</div>
