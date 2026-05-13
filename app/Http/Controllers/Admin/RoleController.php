<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('admin.roles.index', [
            'roles' => Role::withCount(['users', 'permissions'])->orderBy('name')->get(),
        ]);
    }

    public function show(Role $role): View
    {
        return view('admin.roles.show', [
            'role' => $role->load('permissions'),
        ]);
    }

    public function edit(Role $role): View
    {
        return view('admin.roles.edit', [
            'role' => $role->load('permissions'),
            'permissions' => Permission::orderBy('module')->orderBy('action')->get()->groupBy('module'),
        ]);
    }

    public function update(Request $request, Role $role, AuditService $auditService): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('roles.assign_permissions'), 403);

        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $old = $role->permissions()->pluck('name')->all();
        $role->permissions()->sync($validated['permissions'] ?? []);
        $new = $role->fresh()->permissions()->pluck('name')->all();

        $auditService->record('roles', 'permission_changed', $request->user(), $role, ['permissions' => $old], ['permissions' => $new], request: $request);

        return redirect()->route('admin.roles.show', $role)->with('status', 'Role permissions updated.');
    }
}
