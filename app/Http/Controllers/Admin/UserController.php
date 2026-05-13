<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Requests\Admin\UpdateUserRolesRequest;
use App\Http\Requests\Admin\UserStatusRequest;
use App\Models\AuditLog;
use App\Models\ImportBatch;
use App\Models\LoginLog;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use App\Services\SensitiveActionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly SensitiveActionService $sensitiveActionService,
    )
    {
    }

    public function index(Request $request): View
    {
        $users = User::query()
            ->with('roles')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('name_search'), fn ($query) => $query->where('name', 'like', '%'.$request->string('name_search')->toString().'%'))
            ->when($request->filled('email_search'), fn ($query) => $query->where('email', 'like', '%'.$request->string('email_search')->toString().'%'))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'importPreview' => $request->session()->get('users_import_preview'),
            'importBatches' => ImportBatch::where('import_type', 'users')->latest()->limit(5)->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'roles' => Role::orderBy('name')->get(),
            'user' => new User(['status' => User::STATUS_ACTIVE]),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $password = $validated['password'] ?? Str::password(16);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'username' => $validated['username'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'status' => $validated['status'],
            'mfa_enabled' => $request->boolean('mfa_enabled'),
            'password' => $password,
            'avatar_path' => $this->storeAvatar($request),
            'primary_role_code' => Role::find($validated['roles'][0])?->code,
        ]);

        $this->syncRoles($user, $validated['roles'], $request);
        Password::sendResetLink(['email' => $user->email]);

        $this->auditService->record('users', 'user_created', $request->user(), $user, newValues: $user->only(['name', 'email', 'username', 'status']), request: $request);

        return redirect()->route('admin.users.show', $user)->with('status', 'User created and password setup link sent.');
    }

    public function show(User $user): View
    {
        $user->load(['roles.permissions', 'userSessions' => fn ($query) => $query->latest()]);
        $loginLogs = LoginLog::where('user_id', $user->id)->latest()->limit(10)->get();
        $auditLogs = AuditLog::where('auditable_type', User::class)->where('auditable_id', $user->id)->with('user')->latest()->limit(10)->get();

        return view('admin.users.show', compact('user', 'loginLogs', 'auditLogs'));
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user->load('roles'),
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $oldValues = $user->only(['name', 'email', 'username', 'phone', 'status', 'mfa_enabled', 'avatar_path']);
        $validated = $request->validated();

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'username' => $validated['username'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'status' => $validated['status'],
            'mfa_enabled' => $request->boolean('mfa_enabled'),
        ]);

        if ($avatarPath = $this->storeAvatar($request)) {
            $user->avatar_path = $avatarPath;
        }

        $user->save();

        $this->syncRoles($user, $validated['roles'], $request);

        $this->auditService->record('users', 'user_updated', $request->user(), $user, $oldValues, $user->only(array_keys($oldValues)), request: $request);

        return redirect()->route('admin.users.show', $user)->with('status', 'User updated.');
    }

    public function updateRoles(UpdateUserRolesRequest $request, User $user): RedirectResponse
    {
        $oldRoles = $user->roles()->pluck('code')->all();
        $validated = $request->validated();
        $this->syncRoles($user, $validated['roles'], $request);
        $newRoles = $user->fresh()->roles()->pluck('code')->all();

        $this->auditService->record('users', 'role_changed', $request->user(), $user, ['roles' => $oldRoles], ['roles' => $newRoles], request: $request);

        return back()->with('status', 'Roles updated.');
    }

    public function updateStatus(UserStatusRequest $request, User $user): RedirectResponse
    {
        $this->sensitiveActionService->confirmCurrentPassword($request, 'user_status_update', $user);

        $oldStatus = $user->status;
        $user->forceFill([
            'status' => $request->validated()['status'],
            'locked_until' => $request->validated()['status'] === User::STATUS_LOCKED ? now()->addMinutes(15) : null,
        ])->save();

        $action = $user->status === User::STATUS_SUSPENDED ? 'user_suspended' : 'user_activated';
        $this->auditService->record('users', $action, $request->user(), $user, ['status' => $oldStatus], ['status' => $user->status], request: $request);

        return back()->with('status', 'User status updated.');
    }

    public function sendPasswordReset(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('users.update'), 403);

        $status = Password::sendResetLink(['email' => $user->email]);
        $this->auditService->record('auth', 'password_reset_requested', $request->user(), $user, metadata: [
            'status' => $status,
            'source' => 'admin_user_management',
        ], request: $request);

        return back()->with('status', 'Password setup link requested.');
    }

    private function storeAvatar(Request $request): ?string
    {
        return $request->hasFile('avatar') ? $request->file('avatar')->store('avatars', 'public') : null;
    }

    /**
     * @param  array<int, int|string>  $roleIds
     */
    private function syncRoles(User $user, array $roleIds, Request $request): void
    {
        $sync = collect($roleIds)->mapWithKeys(fn ($id) => [
            $id => ['assigned_by' => $request->user()?->id, 'assigned_at' => now()],
        ])->all();

        $user->roles()->sync($sync);
        $user->primary_role_code = Role::whereKey($roleIds[0])->value('code');
        $user->save();
    }
}
