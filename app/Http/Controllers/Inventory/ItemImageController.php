<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreItemImageRequest;
use App\Models\Item;
use App\Models\ItemImage;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ItemImageController extends Controller
{
    public function store(StoreItemImageRequest $request, Item $item, InventoryService $inventoryService): RedirectResponse
    {
        $inventoryService->storeImage($item, $request->file('image'), $request->user(), $request, $request->boolean('is_primary'));

        return back()->with('status', 'Item image uploaded.');
    }

    public function destroy(Request $request, Item $item, ItemImage $image, InventoryService $inventoryService): RedirectResponse
    {
        abort_unless($image->item_id === $item->id && $request->user()?->can('update', $item), 403);

        $inventoryService->deleteImage($image, $request->user(), $request);

        return back()->with('status', 'Item image deleted.');
    }
}
