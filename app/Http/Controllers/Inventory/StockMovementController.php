<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StockAdjustmentRequest;
use App\Models\Item;
use App\Models\StockMovement;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->can('viewAny', StockMovement::class), 403);

        $movements = StockMovement::with(['item', 'user'])
            ->when($request->filled('movement_type'), fn ($query) => $query->where('movement_type', $request->query('movement_type')))
            ->when($request->filled('item_id'), fn ($query) => $query->where('item_id', $request->integer('item_id')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('inventory.stock-movements.index', [
            'movements' => $movements,
            'items' => Item::orderBy('name')->get(['id', 'name', 'asset_code']),
            'types' => StockMovement::TYPES,
        ]);
    }

    public function create(Request $request, Item $item): View
    {
        abort_unless($request->user()?->can('create', StockMovement::class), 403);

        return view('inventory.stock-movements.create', [
            'item' => $item,
            'types' => StockMovement::TYPES,
        ]);
    }

    public function store(StockAdjustmentRequest $request, Item $item, InventoryService $inventoryService): RedirectResponse
    {
        try {
            $inventoryService->recordStockMovement(
                $item,
                $request->user(),
                $request->validated('movement_type'),
                (int) $request->validated('quantity_changed'),
                $request->validated('remarks'),
                $request
            );
        } catch (\InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['quantity_changed' => $exception->getMessage()]);
        }

        return redirect()->route('inventory.items.show', $item)->with('status', 'Stock movement recorded.');
    }
}
