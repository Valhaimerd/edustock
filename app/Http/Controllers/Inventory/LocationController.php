<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreLocationRequest;
use App\Http\Requests\Inventory\UpdateLocationRequest;
use App\Models\Location;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()?->can('viewAny', Location::class), 403);

        return view('inventory.locations.index', [
            'locations' => Location::with(['custodian'])->withCount('items')->withTrashed()->orderBy('name')->paginate(15),
            'users' => User::orderBy('name')->get(['id', 'name']),
            'editing' => $request->filled('edit') ? Location::withTrashed()->find($request->integer('edit')) : null,
        ]);
    }

    public function store(StoreLocationRequest $request): RedirectResponse
    {
        $location = Location::create($request->validated());
        $this->auditService->record('inventory', 'location_created', $request->user(), $location, newValues: $location->toArray(), request: $request);

        return back()->with('status', 'Location created.');
    }

    public function update(UpdateLocationRequest $request, Location $location): RedirectResponse
    {
        $old = $location->toArray();
        $location->update($request->validated());
        $this->auditService->record('inventory', 'location_updated', $request->user(), $location, $old, $location->toArray(), request: $request);

        return redirect()->route('inventory.locations.index')->with('status', 'Location updated.');
    }

    public function destroy(Request $request, Location $location): RedirectResponse
    {
        abort_unless($request->user()?->can('delete', $location), 403);
        $old = $location->toArray();
        $location->delete();
        $this->auditService->record('inventory', 'location_deleted', $request->user(), $location, $old, metadata: ['items' => $location->items()->count()], request: $request);

        return back()->with('status', 'Location moved to trash.');
    }

    public function restore(Request $request, int $location): RedirectResponse
    {
        $location = Location::onlyTrashed()->findOrFail($location);
        abort_unless($request->user()?->can('restore', $location), 403);
        $location->restore();
        $this->auditService->record('inventory', 'location_restored', $request->user(), $location, newValues: $location->toArray(), request: $request);

        return back()->with('status', 'Location restored.');
    }
}
