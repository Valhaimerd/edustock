<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold uppercase text-emerald-700">System Controls</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-950">Maintenance Mode</h1>
        </div>
    </x-slot>

    <form method="POST" action="{{ route('admin.maintenance.update') }}" class="max-w-3xl rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @method('PATCH')

        <label class="flex items-center gap-3 text-sm font-medium text-slate-800">
            <input type="checkbox" name="enabled" value="1" @checked(($settings['enabled'] ?? false) == true) class="rounded border-slate-300 text-emerald-700">
            Enable maintenance mode
        </label>

        <div class="mt-5">
            <label class="text-sm font-medium text-slate-700" for="message">Message</label>
            <textarea id="message" name="message" rows="4" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">{{ old('message', $settings['message'] ?? 'EduStock is temporarily unavailable for scheduled maintenance.') }}</textarea>
            <x-input-error :messages="$errors->get('message')" class="mt-2" />
        </div>

        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <div>
                <label class="text-sm font-medium text-slate-700" for="starts_at">Start time</label>
                <input id="starts_at" type="datetime-local" name="starts_at" value="{{ old('starts_at', $settings['starts_at'] ?? '') }}" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
            </div>
            <div>
                <label class="text-sm font-medium text-slate-700" for="ends_at">End time</label>
                <input id="ends_at" type="datetime-local" name="ends_at" value="{{ old('ends_at', $settings['ends_at'] ?? '') }}" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
            </div>
        </div>

        <div class="mt-6 flex justify-end">
            <button class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Save maintenance settings</button>
        </div>
    </form>
</x-app-layout>
