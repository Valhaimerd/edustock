@php($required = '<span class="text-rose-600">*</span>')

<input type="hidden" name="row_version" value="{{ old('row_version', $item->row_version) }}">

<div class="grid gap-5 md:grid-cols-2">
    <div>
        <x-input-label for="asset_code">{!! 'Asset code '.$required !!}</x-input-label>
        <x-text-input id="asset_code" name="asset_code" class="mt-1 block w-full" :value="old('asset_code', $item->asset_code)" required maxlength="80" />
        <x-input-error :messages="$errors->get('asset_code')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="name">{!! 'Name '.$required !!}</x-input-label>
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $item->name)" required maxlength="180" />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="category_id">{!! 'Category '.$required !!}</x-input-label>
        <select id="category_id" name="category_id" required class="mt-1 block w-full rounded-md border-slate-300 text-sm">
            <option value="">Select category</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $item->category_id) === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="location_id">{!! 'Location '.$required !!}</x-input-label>
        <select id="location_id" name="location_id" required class="mt-1 block w-full rounded-md border-slate-300 text-sm">
            <option value="">Select location</option>
            @foreach ($locations as $location)
                <option value="{{ $location->id }}" @selected((string) old('location_id', $item->location_id) === (string) $location->id)>{{ $location->name }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('location_id')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="quantity">{!! 'Quantity '.$required !!}</x-input-label>
        <x-text-input id="quantity" name="quantity" type="number" min="0" class="mt-1 block w-full" :value="old('quantity', $item->quantity_available)" required />
        <x-input-error :messages="$errors->get('quantity')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="unit">{!! 'Unit '.$required !!}</x-input-label>
        <x-text-input id="unit" name="unit" class="mt-1 block w-full" :value="old('unit', $item->unit ?? 'pcs')" required maxlength="40" />
        <x-input-error :messages="$errors->get('unit')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="low_stock_threshold">{!! 'Low-stock threshold '.$required !!}</x-input-label>
        <x-text-input id="low_stock_threshold" name="low_stock_threshold" type="number" min="0" class="mt-1 block w-full" :value="old('low_stock_threshold', $item->low_stock_threshold)" required />
        <x-input-error :messages="$errors->get('low_stock_threshold')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="condition_status">{!! 'Condition '.$required !!}</x-input-label>
        <select id="condition_status" name="condition_status" required class="mt-1 block w-full rounded-md border-slate-300 text-sm">
            @foreach ($conditions as $status)
                <option value="{{ $status }}" @selected(old('condition_status', $item->condition_status) === $status)>{{ str_replace('_', ' ', ucfirst($status)) }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('condition_status')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="availability_status">{!! 'Availability '.$required !!}</x-input-label>
        <select id="availability_status" name="availability_status" required class="mt-1 block w-full rounded-md border-slate-300 text-sm">
            @foreach ($availabilities as $status)
                <option value="{{ $status }}" @selected(old('availability_status', $item->availability_status) === $status)>{{ str_replace('_', ' ', ucfirst($status)) }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('availability_status')" class="mt-2" />
    </div>
    <div><x-input-label for="brand" value="Brand" /><x-text-input id="brand" name="brand" class="mt-1 block w-full" :value="old('brand', $item->brand)" /></div>
    <div><x-input-label for="model" value="Model" /><x-text-input id="model" name="model" class="mt-1 block w-full" :value="old('model', $item->model)" /></div>
    <div><x-input-label for="serial_number" value="Serial number" /><x-text-input id="serial_number" name="serial_number" class="mt-1 block w-full" :value="old('serial_number', $item->serial_number)" /></div>
    <div><x-input-label for="purchase_date" value="Purchase date" /><x-text-input id="purchase_date" name="purchase_date" type="date" class="mt-1 block w-full" :value="old('purchase_date', optional($item->purchase_date)->format('Y-m-d'))" /></div>
    <div><x-input-label for="purchase_cost" value="Purchase cost" /><x-text-input id="purchase_cost" name="purchase_cost" type="number" min="0" step="0.01" class="mt-1 block w-full" :value="old('purchase_cost', $item->purchase_cost)" /></div>
    @if ($mode === 'create')
        <div><x-input-label for="images" value="Item images" /><input id="images" name="images[]" type="file" multiple accept="image/*" class="mt-1 block w-full text-sm text-slate-600" /></div>
    @endif
</div>

<div>
    <x-input-label for="description" value="Description" />
    <textarea id="description" name="description" rows="4" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">{{ old('description', $item->description) }}</textarea>
    <x-input-error :messages="$errors->get('description')" class="mt-2" />
</div>

<div class="flex items-center justify-between gap-3">
    <p class="text-sm text-slate-500" data-draft-status>Draft autosave ready.</p>
    <div class="flex gap-3">
        <a href="{{ $item->exists ? route('inventory.items.show', $item) : route('inventory.items.index') }}" class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
        <button class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800" data-submit-button>Save item</button>
    </div>
</div>

<script>
    (() => {
        const form = document.querySelector('[data-draft-form]');
        if (!form) return;
        const key = 'edustock.' + form.dataset.draftForm;
        const status = form.querySelector('[data-draft-status]');
        let dirty = false;
        JSON.parse(localStorage.getItem(key) || '{}');
        form.addEventListener('input', () => {
            dirty = true;
            const data = Object.fromEntries(new FormData(form).entries());
            localStorage.setItem(key, JSON.stringify(data));
            if (status) status.textContent = 'Draft saved locally.';
        });
        form.addEventListener('submit', () => {
            dirty = false;
            localStorage.removeItem(key);
            form.querySelector('[data-submit-button]')?.classList.add('opacity-60', 'pointer-events-none');
        });
        window.addEventListener('beforeunload', (event) => {
            if (!dirty) return;
            event.preventDefault();
            event.returnValue = '';
        });
    })();
</script>
