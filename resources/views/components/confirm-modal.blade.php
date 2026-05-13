@props([
    'name' => 'confirm-action',
    'title' => 'Confirm action',
    'description' => 'Please confirm before continuing.',
])

<x-modal :name="$name" focusable>
    <div class="p-6">
        <h2 class="text-lg font-semibold text-slate-950">{{ $title }}</h2>
        <p class="mt-2 text-sm text-slate-600">{{ $description }}</p>

        <div class="mt-6 flex justify-end gap-3">
            <x-secondary-button x-on:click="$dispatch('close')">Cancel</x-secondary-button>
            {{ $slot }}
        </div>
    </div>
</x-modal>
