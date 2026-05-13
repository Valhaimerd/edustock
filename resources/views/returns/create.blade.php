<x-app-layout>
    <x-slot name="header">
        <div>
            <x-breadcrumbs :items="['Returns' => route('returns.process'), $borrowRequestItem->borrowRequest?->request_no => null]" />
            <h1 class="text-2xl font-semibold text-slate-950">Record Return</h1>
        </div>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-lg border border-slate-200 bg-white p-6 lg:col-span-2">
            <h2 class="text-lg font-semibold text-slate-950">{{ $borrowRequestItem->item?->asset_code }} - {{ $borrowRequestItem->item?->name }}</h2>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Request</dt><dd class="font-medium text-slate-900">{{ $borrowRequestItem->borrowRequest?->request_no }}</dd></div>
                <div><dt class="text-slate-500">Borrower</dt><dd class="font-medium text-slate-900">{{ $borrowRequestItem->borrowRequest?->borrower?->name }}</dd></div>
                <div><dt class="text-slate-500">Released</dt><dd class="font-medium text-slate-900">{{ $borrowRequestItem->quantity_released }}</dd></div>
                <div><dt class="text-slate-500">Remaining</dt><dd class="font-medium text-slate-900">{{ $borrowRequestItem->remainingReturnQuantity() }}</dd></div>
            </dl>

            <form method="POST" action="{{ route('returns.store', $borrowRequestItem) }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <x-input-label for="quantity_returned" value="Returned quantity" />
                    <x-text-input id="quantity_returned" name="quantity_returned" type="number" min="1" max="{{ $borrowRequestItem->remainingReturnQuantity() }}" value="{{ old('quantity_returned', $borrowRequestItem->remainingReturnQuantity()) }}" class="mt-1 block w-full" required />
                    <x-input-error :messages="$errors->get('quantity_returned')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="return_condition" value="Condition" />
                    <select id="return_condition" name="return_condition" class="mt-1 w-full rounded-md border-slate-300 text-sm" required>
                        @foreach ($conditions as $condition)
                            <option value="{{ $condition }}" @selected(old('return_condition') === $condition)>{{ str_replace('_', ' ', ucfirst($condition)) }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('return_condition')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="remarks" value="Remarks" />
                    <textarea id="remarks" name="remarks" rows="3" class="mt-1 w-full rounded-md border-slate-300 text-sm">{{ old('remarks') }}</textarea>
                    <x-input-error :messages="$errors->get('remarks')" class="mt-2" />
                </div>
                <div class="flex justify-end gap-3">
                    <a href="{{ route('returns.process') }}" class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                    <x-primary-button>Record return</x-primary-button>
                </div>
            </form>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-6">
            <h2 class="text-lg font-semibold text-slate-950">Prior Returns</h2>
            <div class="mt-4 space-y-3 text-sm">
                @forelse ($borrowRequestItem->returnRecords as $record)
                    <div class="rounded-md border border-slate-200 p-3">
                        <div class="font-medium text-slate-900">{{ $record->quantity_returned }} · {{ str_replace('_', ' ', ucfirst($record->return_condition)) }}</div>
                        <div class="text-xs text-slate-500">{{ $record->returned_at->format('Y-m-d H:i') }}</div>
                    </div>
                @empty
                    <div class="text-slate-500">No returns recorded for this item yet.</div>
                @endforelse
            </div>
        </section>
    </div>
</x-app-layout>
