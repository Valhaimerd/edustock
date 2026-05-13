<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notificationService)
    {
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasPermission('notifications.view'), 403);

        $notifications = $request->user()->notifications()
            ->when($request->query('status') === 'read', fn ($query) => $query->whereNotNull('read_at'))
            ->when($request->query('status') === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->query('type')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('notifications.index', [
            'notifications' => $notifications,
            'types' => [Notification::TYPE_SYSTEM, Notification::TYPE_WARNING, Notification::TYPE_CRITICAL, Notification::TYPE_REMINDER, 'security'],
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        abort_unless($request->user()?->hasPermission('notifications.view'), 403);

        return response()->json($this->notificationService->latestPayload($request->user()));
    }

    public function markRead(Request $request, Notification $notification): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('notifications.mark_read') && $notification->user_id === $request->user()->id, 403);
        $notification->update(['read_at' => now()]);

        return back()->with('status', 'Notification marked as read.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('notifications.mark_read'), 403);
        $request->user()->notifications()->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }

    public function destroy(Request $request, Notification $notification): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('notifications.delete') && $notification->user_id === $request->user()->id, 403);
        $notification->delete();

        return back()->with('status', 'Notification deleted.');
    }
}
