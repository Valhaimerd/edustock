<x-app-layout>
    <x-slot name="header">
        <div>
            <x-breadcrumbs :items="['Staff Borrow Requests' => null]" />
            <h1 class="text-2xl font-semibold text-slate-950">Staff Borrow Requests</h1>
        </div>
    </x-slot>

    <form method="GET" class="mb-4 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 md:grid-cols-4" data-enhanced-form>
        <x-text-input name="search" value="{{ request('search') }}" placeholder="Search borrower, item, request" />
        <x-text-input name="request_search" value="{{ request('request_search') }}" placeholder="Request no only" />
        <x-text-input name="borrower_search" value="{{ request('borrower_search') }}" placeholder="Borrower only" />
        <x-text-input name="item_search" value="{{ request('item_search') }}" placeholder="Item only" />
        <select name="status" class="rounded-md border-slate-300 text-sm">
            <option value="">All statuses</option>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ str_replace('_', ' ', ucfirst($status)) }}</option>
            @endforeach
        </select>
        <select name="borrower_id" class="rounded-md border-slate-300 text-sm">
            <option value="">All borrowers</option>
            @foreach ($borrowers as $borrower)
                <option value="{{ $borrower->id }}" @selected((string) request('borrower_id') === (string) $borrower->id)>{{ $borrower->name }}</option>
            @endforeach
        </select>
        <select name="item_id" class="rounded-md border-slate-300 text-sm">
            <option value="">All items</option>
            @foreach ($items as $item)
                <option value="{{ $item->id }}" @selected((string) request('item_id') === (string) $item->id)>{{ $item->asset_code }} - {{ $item->name }}</option>
            @endforeach
        </select>
        <select name="category_id" class="rounded-md border-slate-300 text-sm">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <x-text-input name="date_from" type="date" value="{{ request('date_from') }}" />
        <x-text-input name="date_to" type="date" value="{{ request('date_to') }}" />
        <button class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Apply filters</button>
    </form>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm" data-column-table="borrowing">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                <tr><th class="px-4 py-3" data-column="request">Request</th><th class="px-4 py-3" data-column="borrower">Borrower</th><th class="px-4 py-3" data-column="status">Status</th><th class="px-4 py-3" data-column="items">Items</th><th class="px-4 py-3" data-column="due">Due</th><th class="px-4 py-3 text-right">Action</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($borrowRequests as $borrowRequest)
                    @php $tone = match ($borrowRequest->status) { 'approved', 'returned' => 'success', 'pending', 'released', 'partially_returned' => 'warning', 'rejected', 'cancelled', 'damaged', 'lost', 'overdue' => 'danger', default => 'neutral' }; @endphp
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900" data-column="request">{{ $borrowRequest->request_no }}</td>
                        <td class="px-4 py-3" data-column="borrower">{{ $borrowRequest->borrower?->name }}</td>
                        <td class="px-4 py-3" data-column="status"><x-status-badge :label="str_replace('_', ' ', ucfirst($borrowRequest->status))" :tone="$tone" /></td>
                        <td class="px-4 py-3" data-column="items">{{ $borrowRequest->items->count() }}</td>
                        <td class="px-4 py-3" data-column="due">{{ $borrowRequest->due_date->format('Y-m-d') }}</td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('staff.borrow-requests.show', $borrowRequest) }}" class="font-medium text-emerald-700">Review</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No borrowing requests match the filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $borrowRequests->links() }}</div>
</x-app-layout>
