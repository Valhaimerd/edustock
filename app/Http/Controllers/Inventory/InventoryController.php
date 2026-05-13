<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(): View
    {
        return view('foundation.placeholder', [
            'title' => 'Inventory Workspace',
            'eyebrow' => 'Inventory Staff',
            'description' => 'Placeholder for categories, locations, items, item images, stock movements, and low-stock monitoring.',
            'items' => [
                'Inventory categories and locations',
                'Item records and item images',
                'Stock movement history',
                'Low-stock and condition tracking',
            ],
        ]);
    }
}
