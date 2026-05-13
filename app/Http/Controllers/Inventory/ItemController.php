<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\BulkItemActionRequest;
use App\Http\Requests\Inventory\StoreItemRequest;
use App\Http\Requests\Inventory\UpdateItemRequest;
use App\Models\Category;
use App\Models\AuditLog;
use App\Models\ExportLog;
use App\Models\Item;
use App\Models\Location;
use App\Services\AuditService;
use App\Services\InventoryService;
use App\Services\SensitiveActionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly AuditService $auditService,
        private readonly SensitiveActionService $sensitiveActionService,
    ) {
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()?->can('viewAny', Item::class), 403);

        $items = $this->filteredQuery($request)
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('inventory.items.index', [
            'items' => $items,
            'categories' => Category::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
            'conditions' => Item::CONDITIONS,
            'availabilities' => Item::AVAILABILITIES,
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()?->can('create', Item::class), 403);

        return view('inventory.items.create', $this->formData(new Item([
            'condition_status' => Item::CONDITION_GOOD,
            'availability_status' => Item::AVAILABILITY_AVAILABLE,
            'unit' => 'pcs',
            'low_stock_threshold' => 1,
        ])));
    }

    public function store(StoreItemRequest $request): RedirectResponse
    {
        $item = $this->inventoryService->createItem(
            $request->validated(),
            $request->user(),
            $request,
            $request->file('images', [])
        );

        return redirect()->route('inventory.items.show', $item)->with('status', 'Item created.');
    }

    public function show(Request $request, Item $item): View
    {
        abort_unless($request->user()?->can('view', $item), 403);

        $item->load(['category', 'location', 'images', 'stockMovements.user']);

        return view('inventory.items.show', [
            'item' => $item,
            'impact' => $this->inventoryService->impactSummary($item),
            'auditLogs' => AuditLog::where('auditable_type', Item::class)->where('auditable_id', $item->id)->with('user')->latest()->limit(10)->get(),
        ]);
    }

    public function edit(Request $request, Item $item): View
    {
        abort_unless($request->user()?->can('update', $item), 403);

        return view('inventory.items.edit', $this->formData($item));
    }

    public function update(UpdateItemRequest $request, Item $item): RedirectResponse
    {
        if (! $this->inventoryService->updateItem($item, $request->validated(), $request->user(), $request)) {
            return back()->withInput()->withErrors([
                'row_version' => 'This item was updated by someone else. Reload the item before saving.',
            ]);
        }

        return redirect()->route('inventory.items.show', $item)->with('status', 'Item updated.');
    }

    public function destroy(Request $request, Item $item): RedirectResponse
    {
        abort_unless($request->user()?->can('delete', $item), 403);

        $this->sensitiveActionService->confirmCurrentPassword($request, 'item_soft_delete', $item);
        $this->inventoryService->softDeleteItem($item, $request->user(), $request);

        return redirect()->route('inventory.items.index')->with('status', 'Item moved to trash.');
    }

    public function trash(Request $request): View
    {
        abort_unless($request->user()?->hasPermission('inventory.restore'), 403);

        return view('inventory.items.trash', [
            'items' => Item::onlyTrashed()->with(['category', 'location'])->latest('deleted_at')->paginate(15),
        ]);
    }

    public function restore(Request $request, int $item): RedirectResponse
    {
        $item = Item::onlyTrashed()->findOrFail($item);
        abort_unless($request->user()?->can('restore', $item), 403);

        $this->inventoryService->restoreItem($item, $request->user(), $request);

        return redirect()->route('inventory.items.show', $item)->with('status', 'Item restored.');
    }

    public function bulk(BulkItemActionRequest $request): RedirectResponse|StreamedResponse
    {
        $validated = $request->validated();
        $items = Item::whereIn('id', $validated['item_ids'])->get();

        if ($validated['action'] === 'export') {
            return $this->export($request, $items);
        }

        foreach ($items as $item) {
            if ($validated['action'] === 'soft_delete') {
                abort_unless($request->user()?->can('delete', $item), 403);
                $this->sensitiveActionService->confirmCurrentPassword($request, 'bulk_item_soft_delete', $item);
                $this->inventoryService->softDeleteItem($item, $request->user(), $request);
                continue;
            }

            abort_unless($request->user()?->can('update', $item), 403);
            $old = $item->only(['availability_status']);
            $item->update([
                'availability_status' => $validated['availability_status'],
                'row_version' => $item->row_version + 1,
            ]);
            $this->auditService->record('inventory', 'bulk_inventory_updated', $request->user(), $item, $old, $item->only(['availability_status']), request: $request);
        }

        return back()->with('status', 'Bulk inventory action completed.');
    }

    public function exportCurrent(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->can('export', Item::class), 403);

        return $this->export($request, $this->filteredQuery($request)->get());
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Item>  $items
     */
    private function export(Request $request, $items): StreamedResponse
    {
        ExportLog::create([
            'user_id' => $request->user()?->id,
            'module' => 'inventory',
            'format' => 'csv',
            'filters_json' => $request->query(),
            'file_path' => null,
        ]);
        $this->auditService->record('inventory', 'inventory_exported', $request->user(), metadata: ['count' => $items->count()], request: $request);

        return response()->streamDownload(function () use ($items) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['asset_code', 'name', 'category', 'location', 'quantity', 'unit', 'condition', 'availability']);
            foreach ($items->loadMissing(['category', 'location']) as $item) {
                fputcsv($handle, [
                    $item->asset_code,
                    $item->name,
                    $item->category?->name,
                    $item->location?->name,
                    $item->quantity_available,
                    $item->unit,
                    $item->condition_status,
                    $item->availability_status,
                ]);
            }
            fclose($handle);
        }, 'inventory-items.csv', ['Content-Type' => 'text/csv']);
    }

    private function filteredQuery(Request $request)
    {
        $sort = in_array($request->query('sort'), ['asset_code', 'name', 'quantity_available', 'availability_status', 'condition_status', 'created_at'], true)
            ? $request->query('sort')
            : 'created_at';
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        return Item::query()
            ->with(['category', 'location', 'images'])
            ->when($request->user()?->hasRole('borrower'), fn ($query) => $query
                ->where('availability_status', Item::AVAILABILITY_AVAILABLE)
                ->where('quantity_available', '>', 0))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();
                $query->where(function ($query) use ($search) {
                    $query->where('asset_code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhere('serial_number', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('asset_code_search'), fn ($query) => $query->where('asset_code', 'like', '%'.$request->string('asset_code_search')->toString().'%'))
            ->when($request->filled('name_search'), fn ($query) => $query->where('name', 'like', '%'.$request->string('name_search')->toString().'%'))
            ->when($request->filled('serial_search'), fn ($query) => $query->where('serial_number', 'like', '%'.$request->string('serial_search')->toString().'%'))
            ->when($request->filled('category_id'), fn ($query) => $query->where('category_id', $request->integer('category_id')))
            ->when($request->filled('location_id'), fn ($query) => $query->where('location_id', $request->integer('location_id')))
            ->when($request->filled('availability_status'), fn ($query) => $query->where('availability_status', $request->query('availability_status')))
            ->when($request->filled('condition_status'), fn ($query) => $query->where('condition_status', $request->query('condition_status')))
            ->when($request->filled('created_from'), fn ($query) => $query->whereDate('created_at', '>=', $request->query('created_from')))
            ->when($request->filled('created_to'), fn ($query) => $query->whereDate('created_at', '<=', $request->query('created_to')))
            ->orderBy($sort, $direction);
    }

    private function perPage(Request $request): int
    {
        return in_array($request->integer('per_page'), [10, 25, 50, 100], true) ? $request->integer('per_page') : 10;
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Item $item): array
    {
        return [
            'item' => $item,
            'categories' => Category::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
            'conditions' => Item::CONDITIONS,
            'availabilities' => Item::AVAILABILITIES,
        ];
    }
}
