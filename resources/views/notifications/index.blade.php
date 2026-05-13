<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <x-breadcrumbs :items="['Notifications' => null]" />
                <h1 class="text-2xl font-semibold text-slate-950">Notifications</h1>
            </div>
            <form method="POST" action="{{ route('notifications.mark-all-read') }}">
                @csrf
                <button class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Mark all read</button>
            </form>
        </div>
    </x-slot>

    <form method="GET" class="mb-4 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 md:grid-cols-3">
        <select name="status" class="rounded-md border-slate-300 text-sm">
            <option value="">All notifications</option>
            <option value="unread" @selected(request('status') === 'unread')>Unread</option>
            <option value="read" @selected(request('status') === 'read')>Read</option>
        </select>
        <select name="type" class="rounded-md border-slate-300 text-sm">
            <option value="">All types</option>
            @foreach ($types as $type)
                <option value="{{ $type }}" @selected(request('type') === $type)>{{ ucfirst($type) }}</option>
            @endforeach
        </select>
        <button class="rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Apply filters</button>
    </form>

    <div class="space-y-3">
        @forelse ($notifications as $notification)
            @php $tone = $notification->type === 'critical' ? 'danger' : ($notification->type === 'warning' ? 'warning' : 'neutral'); @endphp
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="font-semibold text-slate-950">{{ $notification->title }}</h2>
                            <x-status-badge :label="ucfirst($notification->type)" :tone="$tone" />
                            @if (! $notification->read_at)<x-status-badge label="Unread" tone="success" />@endif
                        </div>
                        <p class="mt-1 text-sm text-slate-600">{{ $notification->message }}</p>
                        <div class="mt-2 text-xs text-slate-500">{{ $notification->created_at->format('Y-m-d H:i') }}</div>
                    </div>
                    <div class="flex gap-2">
                        @if (! $notification->read_at)
                            <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                @csrf
                                <button class="rounded-md border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Mark read</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('notifications.destroy', $notification) }}" onsubmit="return confirm('Delete this notification?')">
                            @csrf
                            @method('DELETE')
                            <button class="rounded-md border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50">Delete</button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-lg border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">No notifications match the filters.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $notifications->links() }}</div>
</x-app-layout>
