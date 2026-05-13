<div class="border-b border-slate-200 bg-white">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <div>
            <div class="text-sm font-semibold text-slate-950">{{ config('app.name', 'EduStock') }}</div>
            <div class="text-xs text-slate-500">PostgreSQL foundation workspace</div>
        </div>

        <div class="flex items-center gap-3">
            <x-status-badge :label="ucfirst(Auth::user()?->status ?? 'guest')" :tone="Auth::user()?->status === 'active' ? 'success' : 'warning'" />

            @auth
                @php
                    $recentNotifications = Auth::user()->notifications()->whereNull('read_at')->latest()->limit(5)->get();
                    $unreadCount = Auth::user()->notifications()->whereNull('read_at')->count();
                @endphp
                <div class="relative" x-data="{ open: false }">
                    <button type="button" x-on:click="open = ! open" class="relative rounded-md border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" aria-label="Notifications">
                        Bell
                        <span data-notification-count class="{{ $unreadCount > 0 ? '' : 'hidden' }} absolute -right-2 -top-2 rounded-full bg-rose-600 px-1.5 py-0.5 text-xs font-bold text-white">{{ $unreadCount }}</span>
                    </button>
                    <div x-show="open" x-on:click.outside="open = false" class="absolute right-0 z-40 mt-2 w-80 rounded-lg border border-slate-200 bg-white p-3 shadow-lg" style="display: none;">
                        <div class="mb-2 flex items-center justify-between">
                            <div class="text-sm font-semibold text-slate-950">Notifications</div>
                            <a href="{{ route('notifications.index') }}" class="text-xs font-medium text-emerald-700">View all</a>
                        </div>
                        <div data-notification-dropdown class="space-y-2">
                            @forelse ($recentNotifications as $notification)
                                <div class="rounded-md border border-slate-100 p-2 text-sm">
                                    <div class="font-medium text-slate-900">{{ $notification->title }}</div>
                                    <div class="line-clamp-2 text-xs text-slate-500">{{ $notification->message }}</div>
                                </div>
                            @empty
                                <div class="text-sm text-slate-500">No notifications yet.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="hidden text-right sm:block">
                    <div class="text-sm font-medium text-slate-800">{{ Auth::user()->name }}</div>
                    <div class="text-xs text-slate-500">{{ Auth::user()->email }}</div>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-md border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Log out
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="rounded-md bg-emerald-700 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                    Log in
                </a>
            @endauth
        </div>
    </div>
</div>
