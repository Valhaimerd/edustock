@props([
    'search' => '',
    'exportUrl' => null,
    'perPage' => 25,
])

<div {{ $attributes->merge(['class' => 'flex flex-col gap-3 rounded-lg border border-slate-200 bg-white p-4 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="grid flex-1 gap-3 sm:grid-cols-3">
        <label class="text-sm font-medium text-slate-700">
            Search
            <input type="search" name="search" value="{{ $search }}" placeholder="Search current view" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        </label>

        {{ $filters ?? '' }}

        <label class="text-sm font-medium text-slate-700">
            Rows
            <select name="per_page" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                @foreach ([10, 25, 50, 100] as $option)
                    <option value="{{ $option }}" @selected((int) $perPage === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </label>
    </div>

    <div class="flex flex-wrap gap-2">
        <button type="submit" class="rounded-md bg-emerald-700 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Apply</button>
        @if ($exportUrl)
            <a href="{{ $exportUrl }}" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Export</a>
        @endif
        <details class="relative">
            <summary class="cursor-pointer rounded-md border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Columns</summary>
            <div class="absolute right-0 z-10 mt-2 w-56 rounded-md border border-slate-200 bg-white p-3 text-sm shadow-lg">
                {{ $columns ?? 'Column preferences are saved per browser in supported tables.' }}
            </div>
        </details>
    </div>
</div>
