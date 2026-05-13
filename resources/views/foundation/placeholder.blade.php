<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold uppercase text-emerald-700">{{ $eyebrow }}</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-950">{{ $title }}</h1>
        </div>
    </x-slot>

    <div class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
        <div class="max-w-3xl">
            <x-status-badge label="Foundation placeholder" tone="warning" />
            <p class="mt-4 text-sm leading-6 text-slate-600">{{ $description }}</p>
        </div>

        <div class="mt-6 grid gap-3 md:grid-cols-2">
            @foreach ($items as $item)
                <div class="rounded-md border border-slate-200 px-4 py-3 text-sm font-medium text-slate-700">
                    {{ $item }}
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
