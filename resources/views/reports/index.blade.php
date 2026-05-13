<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <x-breadcrumbs :items="['Reports' => null]" />
                <h1 class="mt-1 text-2xl font-bold text-slate-950">Report Center</h1>
                <p class="mt-1 text-sm text-slate-600">Generate report previews, CSV/Excel exports, PDF files, favorites, and schedule evidence.</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach ($reportTypes as $type => $definition)
                <form method="GET" action="{{ route('reports.preview', $type) }}" class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm" data-enhanced-form>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="font-semibold text-slate-950">{{ $definition['label'] }}</h2>
                            <p class="mt-1 text-sm text-slate-600">{{ $definition['description'] }}</p>
                        </div>
                        <x-status-badge label="Available" tone="success" />
                    </div>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <label class="text-sm font-medium text-slate-700">
                            From
                            <input type="date" name="date_from" value="{{ request('date_from') }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                        </label>
                        <label class="text-sm font-medium text-slate-700">
                            To
                            <input type="date" name="date_to" value="{{ request('date_to') }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                        </label>
                        <label class="text-sm font-medium text-slate-700">
                            Status
                            <input name="status" value="{{ request('status') }}" placeholder="pending, returned, low_stock" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                        </label>
                        <label class="text-sm font-medium text-slate-700">
                            Module
                            <input name="module" value="{{ request('module') }}" placeholder="inventory, auth, borrowing" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                        </label>
                    </div>

                    <button class="mt-4 rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Preview report</button>
                </form>
            @endforeach
        </div>

        @if ($result)
            <section class="rounded-lg border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 p-5">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                        <div>
                            <p class="text-sm font-semibold uppercase text-emerald-700">Generated Preview</p>
                            <h2 class="mt-1 text-xl font-bold text-slate-950">{{ $result['title'] }}</h2>
                            <p class="mt-1 text-sm text-slate-600">{{ $result['description'] }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('reports.export.csv', [$result['type']] + request()->query()) }}" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">CSV</a>
                            <a href="{{ route('reports.export.excel', [$result['type']] + request()->query()) }}" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Excel</a>
                            <a href="{{ route('reports.download.pdf', [$result['type']] + request()->query()) }}" class="rounded-md bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">PDF</a>
                            <form method="POST" action="{{ route('reports.email.pdf', $result['type']) }}" class="flex flex-wrap items-center gap-2" data-enhanced-form>
                                @csrf
                                @foreach ($result['filters'] as $key => $value)
                                    <input type="hidden" name="filters[{{ $key }}]" value="{{ $value }}">
                                @endforeach
                                <input name="recipient_email" type="email" value="{{ Auth::user()->email }}" class="w-56 rounded-md border-slate-300 text-sm" aria-label="Report PDF email recipient">
                                <button class="rounded-md border border-emerald-300 px-3 py-2 text-sm font-semibold text-emerald-700 hover:bg-emerald-50">Email PDF</button>
                            </form>
                        </div>
                    </div>
                    <dl class="mt-4 grid gap-3 sm:grid-cols-3">
                        @foreach ($result['summary'] as $label => $value)
                            <div class="rounded-md border border-slate-200 p-3">
                                <dt class="text-xs font-medium uppercase text-slate-500">{{ $label }}</dt>
                                <dd class="mt-1 text-lg font-semibold text-slate-950">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                @foreach ($result['headings'] as $heading)
                                    <th class="px-4 py-3 text-left font-semibold text-slate-700">{{ $heading }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($result['rows'] as $row)
                                <tr>
                                    @foreach ($row as $cell)
                                        <td class="max-w-xs truncate px-4 py-3 text-slate-700">{{ $cell }}</td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($result['headings']) }}" class="px-4 py-8 text-center text-slate-500">No records match this report filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="grid gap-4 border-t border-slate-200 p-5 lg:grid-cols-2">
                    @if (Auth::user()->hasPermission('reports.favorite'))
                        <form method="POST" action="{{ route('reports.favorites.store') }}" class="rounded-md border border-slate-200 p-4" data-enhanced-form data-unsaved-check>
                            @csrf
                            <input type="hidden" name="report_type" value="{{ $result['type'] }}">
                            @foreach ($result['filters'] as $key => $value)
                                <input type="hidden" name="filters[{{ $key }}]" value="{{ $value }}">
                            @endforeach
                            <label class="text-sm font-medium text-slate-700">
                                Favorite name
                                <input name="name" value="{{ $result['title'] }} - {{ now()->format('Y-m-d') }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                            </label>
                            <button class="mt-3 rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">Save favorite</button>
                        </form>
                    @endif

                    @if (Auth::user()->hasPermission('reports.schedule'))
                        <form method="POST" action="{{ route('reports.schedules.store') }}" class="rounded-md border border-slate-200 p-4" data-enhanced-form data-unsaved-check>
                            @csrf
                            <input type="hidden" name="report_type" value="{{ $result['type'] }}">
                            @foreach ($result['filters'] as $key => $value)
                                <input type="hidden" name="filters[{{ $key }}]" value="{{ $value }}">
                            @endforeach
                            <div class="grid gap-3 sm:grid-cols-2">
                                <label class="text-sm font-medium text-slate-700">
                                    Schedule name
                                    <input name="name" value="{{ $result['title'] }} schedule" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                                </label>
                                <label class="text-sm font-medium text-slate-700">
                                    Frequency
                                    <select name="frequency" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                                        <option value="monthly">Monthly</option>
                                        <option value="weekly">Weekly</option>
                                        <option value="quarterly">Quarterly</option>
                                    </select>
                                </label>
                                <label class="text-sm font-medium text-slate-700 sm:col-span-2">
                                    Recipient emails
                                    <input name="recipient_emails" value="{{ Auth::user()->email }}" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                                </label>
                            </div>
                            <button class="mt-3 rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Save schedule</button>
                        </form>
                    @endif
                </div>
            </section>
        @endif

        <div class="grid gap-4 lg:grid-cols-2">
            <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="font-semibold text-slate-950">Saved Favorites</h2>
                <div class="mt-3 space-y-2">
                    @forelse ($favorites as $favorite)
                        <a href="{{ route('reports.preview', array_merge([$favorite->report_type], $favorite->filters_json ?? [])) }}" class="block rounded-md border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50">
                            <span class="font-medium text-slate-900">{{ $favorite->name }}</span>
                            <span class="ml-2 text-slate-500">{{ $reportTypes[$favorite->report_type]['label'] ?? $favorite->report_type }}</span>
                        </a>
                    @empty
                        <p class="text-sm text-slate-500">No favorite report configurations yet.</p>
                    @endforelse
                </div>
            </section>

            <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="font-semibold text-slate-950">Scheduled Report Evidence</h2>
                <div class="mt-3 space-y-2">
                    @forelse ($schedules as $schedule)
                        <div class="rounded-md border border-slate-200 px-3 py-2 text-sm">
                            <div class="font-medium text-slate-900">{{ $schedule->reportConfig?->name }}</div>
                            <div class="text-slate-500">{{ ucfirst($schedule->frequency) }} · next run {{ $schedule->next_run_at?->format('Y-m-d') }}</div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No report schedules yet.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
