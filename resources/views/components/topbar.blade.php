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
                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 7h18s-3 0-3-7" />
                            <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                        </svg>
                        <span class="sr-only">Notifications</span>
                        <span data-notification-count class="{{ $unreadCount > 0 ? '' : 'hidden' }} absolute -right-2 -top-2 rounded-full bg-rose-600 px-1.5 py-0.5 text-xs font-bold text-white">{{ $unreadCount }}</span>
                    </button>
                    <div x-show="open" x-on:click.outside="open = false" class="absolute right-0 z-40 mt-2 w-80 rounded-lg border border-slate-200 bg-white p-3 shadow-lg" style="display: none;">
                        <div class="mb-2 flex items-center justify-between">
                            <div class="text-sm font-semibold text-slate-950">Notifications</div>
                            <div class="flex items-center gap-2">
                                @if ($unreadCount > 0)
                                    <form method="POST" action="{{ route('notifications.mark-all-read') }}">
                                        @csrf
                                        <button class="text-xs font-medium text-slate-600 hover:text-slate-900">Mark all read</button>
                                    </form>
                                @endif
                                <a href="{{ route('notifications.index') }}" class="text-xs font-medium text-emerald-700">View all</a>
                            </div>
                        </div>
                        <div data-notification-dropdown class="space-y-2">
                            @forelse ($recentNotifications as $notification)
                                <div class="rounded-md border border-slate-100 p-2 text-sm">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="font-medium text-slate-900">{{ $notification->title }}</div>
                                        <x-status-badge :label="ucfirst($notification->type)" :tone="$notification->type === 'critical' ? 'danger' : ($notification->type === 'warning' ? 'warning' : 'neutral')" />
                                    </div>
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
