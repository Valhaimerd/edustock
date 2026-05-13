<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreCategoryRequest;
use App\Http\Requests\Inventory\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()?->can('viewAny', Category::class), 403);

        return view('inventory.categories.index', [
            'categories' => Category::withCount('items')->withTrashed()->orderBy('name')->paginate(15),
            'editing' => $request->filled('edit') ? Category::withTrashed()->find($request->integer('edit')) : null,
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $category = Category::create($request->validated());
        $this->auditService->record('inventory', 'category_created', $request->user(), $category, newValues: $category->toArray(), request: $request);

        return back()->with('status', 'Category created.');
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $old = $category->toArray();
        $category->update($request->validated());
        $this->auditService->record('inventory', 'category_updated', $request->user(), $category, $old, $category->toArray(), request: $request);

        return redirect()->route('inventory.categories.index')->with('status', 'Category updated.');
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        abort_unless($request->user()?->can('delete', $category), 403);
        $old = $category->toArray();
        $category->delete();
        $this->auditService->record('inventory', 'category_deleted', $request->user(), $category, $old, metadata: ['items' => $category->items()->count()], request: $request);

        return back()->with('status', 'Category moved to trash.');
    }

    public function restore(Request $request, int $category): RedirectResponse
    {
        $category = Category::onlyTrashed()->findOrFail($category);
        abort_unless($request->user()?->can('restore', $category), 403);
        $category->restore();
        $this->auditService->record('inventory', 'category_restored', $request->user(), $category, newValues: $category->toArray(), request: $request);

        return back()->with('status', 'Category restored.');
    }
}
