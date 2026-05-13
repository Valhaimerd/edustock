<x-app-layout>
    <x-slot name="header">
        <div>
            <x-breadcrumbs :items="['My Requests' => route('my-requests.index'), 'New Request' => null]" />
            <h1 class="text-2xl font-semibold text-slate-950">New Borrow Request</h1>
        </div>
    </x-slot>

    <form method="POST" action="{{ route('borrow-requests.store') }}" class="space-y-6" data-enhanced-form data-unsaved-check>
        @csrf
        <section class="rounded-lg border border-slate-200 bg-white p-6">
            <div class="grid gap-4 md:grid-cols-2">
                <div class="md:col-span-2">
                    <x-input-label for="purpose" value="Purpose" />
                    <textarea id="purpose" name="purpose" rows="3" class="mt-1 w-full rounded-md border-slate-300 text-sm" required>{{ old('purpose') }}</textarea>
                    <x-input-error :messages="$errors->get('purpose')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="requested_at" value="Requested date" />
                    <x-text-input id="requested_at" name="requested_at" type="date" class="mt-1 block w-full" value="{{ old('requested_at', now()->toDateString()) }}" required />
                    <x-input-error :messages="$errors->get('requested_at')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="due_date" value="Expected return date" />
                    <x-text-input id="due_date" name="due_date" type="date" class="mt-1 block w-full" value="{{ old('due_date', now()->addDays(7)->toDateString()) }}" required />
                    <x-input-error :messages="$errors->get('due_date')" class="mt-2" />
                </div>
                <div class="md:col-span-2">
                    <x-input-label for="remarks" value="Remarks" />
                    <textarea id="remarks" name="remarks" rows="2" class="mt-1 w-full rounded-md border-slate-300 text-sm">{{ old('remarks') }}</textarea>
                    <x-input-error :messages="$errors->get('remarks')" class="mt-2" />
                </div>
            </div>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-6">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-lg font-semibold text-slate-950">Items</h2>
                <button type="button" data-add-line class="rounded-md border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Add item</button>
            </div>

            <div class="space-y-3" data-lines>
                @php $oldLines = old('items', [['item_id' => '', 'quantity' => 1]]); @endphp
                @foreach ($oldLines as $index => $line)
                    <div class="grid gap-3 rounded-md border border-slate-200 p-3 md:grid-cols-[1fr_140px_auto]" data-line>
                        <select name="items[{{ $index }}][item_id]" class="rounded-md border-slate-300 text-sm" required>
                            <option value="">Select item</option>
                            @foreach ($items as $item)
                                <option value="{{ $item->id }}" @selected((string) ($line['item_id'] ?? '') === (string) $item->id)>
                                    {{ $item->asset_code }} - {{ $item->name }} ({{ $item->quantity_available }} {{ $item->unit }})
                                </option>
                            @endforeach
                        </select>
                        <x-text-input name="items[{{ $index }}][quantity]" type="number" min="1" value="{{ $line['quantity'] ?? 1 }}" required />
                        <button type="button" data-remove-line class="rounded-md border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Remove</button>
                        <x-input-error :messages="$errors->get('items.'.$index.'.item_id')" class="md:col-span-3" />
                        <x-input-error :messages="$errors->get('items.'.$index.'.quantity')" class="md:col-span-3" />
                    </div>
                @endforeach
            </div>

            <x-input-error :messages="$errors->get('items')" class="mt-2" />
        </section>

        <div class="flex justify-end gap-3">
            <a href="{{ route('my-requests.index') }}" class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
            <x-primary-button>Submit request</x-primary-button>
        </div>
    </form>

    <template data-line-template>
        <div class="grid gap-3 rounded-md border border-slate-200 p-3 md:grid-cols-[1fr_140px_auto]" data-line>
            <select data-name="item" class="rounded-md border-slate-300 text-sm" required>
                <option value="">Select item</option>
                @foreach ($items as $item)
                    <option value="{{ $item->id }}">{{ $item->asset_code }} - {{ $item->name }} ({{ $item->quantity_available }} {{ $item->unit }})</option>
                @endforeach
            </select>
            <input data-name="quantity" type="number" min="1" value="1" required class="rounded-md border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
            <button type="button" data-remove-line class="rounded-md border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Remove</button>
        </div>
    </template>

    <script>
        (() => {
            const lines = document.querySelector('[data-lines]');
            const template = document.querySelector('[data-line-template]');
            const renumber = () => [...lines.querySelectorAll('[data-line]')].forEach((line, index) => {
                line.querySelector('[data-name="item"], select')?.setAttribute('name', `items[${index}][item_id]`);
                line.querySelector('[data-name="quantity"], input[type="number"]')?.setAttribute('name', `items[${index}][quantity]`);
            });
            document.querySelector('[data-add-line]')?.addEventListener('click', () => {
                lines.appendChild(template.content.firstElementChild.cloneNode(true));
                renumber();
            });
            lines?.addEventListener('click', (event) => {
                if (!event.target.matches('[data-remove-line]')) return;
                if (lines.querySelectorAll('[data-line]').length > 1) event.target.closest('[data-line]').remove();
                renumber();
            });
            renumber();
        })();
    </script>
</x-app-layout>
