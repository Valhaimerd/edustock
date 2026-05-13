@php
    $links = [
        ['label' => 'Dashboard', 'route' => 'dashboard'],
        ['label' => 'Admin', 'route' => 'admin.dashboard'],
        ['label' => 'Users', 'route' => 'admin.users.index'],
        ['label' => 'Roles', 'route' => 'admin.roles.index'],
        ['label' => 'Inventory', 'route' => 'inventory.index'],
        ['label' => 'Borrowing', 'route' => 'borrowing.index'],
        ['label' => 'Notifications', 'route' => 'notifications.index', 'permission' => 'notifications.view'],
        ['label' => 'Audit Logs', 'route' => 'admin.audit-logs.index', 'permission' => 'audit.view'],
        ['label' => 'Reports', 'route' => 'reports.index'],
        ['label' => 'Backups', 'route' => 'admin.backups.index', 'permission' => 'backups.view'],
        ['label' => 'Settings', 'route' => 'settings.index', 'permission' => 'settings.branding'],
    ];
@endphp

<aside class="border-b border-slate-200 bg-white lg:sticky lg:top-0 lg:h-screen lg:w-72 lg:border-b-0 lg:border-r">
    <div class="flex h-16 items-center gap-3 border-b border-slate-200 px-4">
        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-700 text-sm font-bold text-white">ES</span>
        <div>
            <div class="text-base font-bold leading-5 text-slate-950">EduStock</div>
            <div class="text-xs font-medium text-slate-500">Inventory and Borrowing</div>
        </div>
    </div>

    <nav class="flex gap-2 overflow-x-auto px-4 py-3 lg:block lg:space-y-1 lg:overflow-visible">
        @foreach ($links as $link)
            @if (Route::has($link['route']) && (! isset($link['permission']) || Auth::user()?->hasPermission($link['permission'])))
                <a
                    href="{{ route($link['route']) }}"
                    class="whitespace-nowrap rounded-md px-3 py-2 text-sm font-medium transition {{ request()->routeIs($link['route']) ? 'bg-emerald-50 text-emerald-800 ring-1 ring-inset ring-emerald-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-950' }}"
                >
                    {{ $link['label'] }}
                </a>
            @endif
        @endforeach
    </nav>
</aside>
