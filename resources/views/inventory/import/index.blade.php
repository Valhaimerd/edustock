<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <x-breadcrumbs :items="['Inventory Items' => route('inventory.items.index'), 'Import' => null]" />
                <h1 class="mt-1 text-2xl font-bold text-slate-950">Inventory Import</h1>
                <p class="mt-1 text-sm text-slate-600">Upload CSV rows, preview validation errors, detect duplicate asset codes, and commit valid item records.</p>
            </div>
            <a href="{{ route('inventory.import.template') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Download CSV template</a>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if ($errors->any())
            <div class="rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-semibold text-slate-950">Preview Import File</h2>
            <form method="POST" action="{{ route('inventory.import.preview') }}" enctype="multipart/form-data" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end" data-enhanced-form>
                @csrf
                <label class="flex-1 text-sm font-medium text-slate-700">
                    CSV file
                    <input type="file" name="file" accept=".csv,text/csv" class="mt-1 block w-full text-sm text-slate-600 file:mr-4 file:rounded-md file:border-0 file:bg-emerald-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-emerald-700">
                </label>
                <button class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Preview validation</button>
            </form>
        </section>

        @if ($preview)
            <section class="rounded-lg border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 p-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="font-semibold text-slate-950">Preview Results</h2>
                            <p class="mt-1 text-sm text-slate-600">{{ $preview['file_name'] }} · {{ $preview['total_rows'] }} total rows · {{ count($preview['valid_rows']) }} valid · {{ count($preview['error_rows']) }} failed</p>
                        </div>
                        <form method="POST" action="{{ route('inventory.import.commit') }}">
                            @csrf
                            <button class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Commit valid rows</button>
                        </form>
                    </div>
                </div>

                <div class="grid gap-4 p-5 lg:grid-cols-2">
                    <div>
                        <h3 class="text-sm font-semibold uppercase text-emerald-700">Valid Rows</h3>
                        <div class="mt-3 overflow-x-auto rounded-md border border-slate-200">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Line</th>
                                        <th class="px-3 py-2 text-left">Asset Code</th>
                                        <th class="px-3 py-2 text-left">Name</th>
                                        <th class="px-3 py-2 text-left">Quantity</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($preview['valid_rows'] as $row)
                                        <tr>
                                            <td class="px-3 py-2">{{ $row['line'] }}</td>
                                            <td class="px-3 py-2">{{ $row['data']['asset_code'] }}</td>
                                            <td class="px-3 py-2">{{ $row['data']['name'] }}</td>
                                            <td class="px-3 py-2">{{ $row['data']['quantity'] }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="px-3 py-6 text-center text-slate-500">No valid rows.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div>
                        <h3 class="text-sm font-semibold uppercase text-rose-700">Rows With Errors</h3>
                        <div class="mt-3 overflow-x-auto rounded-md border border-slate-200">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Line</th>
                                        <th class="px-3 py-2 text-left">Asset Code</th>
                                        <th class="px-3 py-2 text-left">Errors</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($preview['error_rows'] as $row)
                                        <tr>
                                            <td class="px-3 py-2">{{ $row['line'] }}</td>
                                            <td class="px-3 py-2">{{ $row['row']['asset_code'] ?? '-' }}</td>
                                            <td class="px-3 py-2 text-rose-700">{{ implode('; ', $row['errors']) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="px-3 py-6 text-center text-slate-500">No row errors.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        <section class="rounded-lg border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="font-semibold text-slate-950">Recent Import Batches</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left">File</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-left">Total</th>
                            <th class="px-4 py-3 text-left">Success</th>
                            <th class="px-4 py-3 text-left">Failed</th>
                            <th class="px-4 py-3 text-left">Error Report</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($batches as $batch)
                            <tr>
                                <td class="px-4 py-3">{{ $batch->file_name }}</td>
                                <td class="px-4 py-3"><x-status-badge :label="ucfirst($batch->status)" :tone="$batch->status === 'completed' ? 'success' : ($batch->status === 'failed' ? 'danger' : 'warning')" /></td>
                                <td class="px-4 py-3">{{ $batch->total_rows }}</td>
                                <td class="px-4 py-3">{{ $batch->success_count }}</td>
                                <td class="px-4 py-3">{{ $batch->failure_count }}</td>
                                <td class="px-4 py-3">
                                    @if ($batch->error_report_path)
                                        <a href="{{ route('inventory.import.errors', $batch) }}" class="font-semibold text-emerald-700">Download</a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No import batches yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
