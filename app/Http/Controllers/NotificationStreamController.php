<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NotificationStreamController extends Controller
{
    public function __invoke(Request $request, NotificationService $notificationService): StreamedResponse
    {
        abort_unless($request->user()?->hasPermission('notifications.view'), 403);

        return response()->stream(function () use ($request, $notificationService) {
            $payload = $notificationService->latestPayload($request->user());
            echo 'event: notifications'."\n";
            echo 'data: '.json_encode($payload)."\n\n";
            @ob_flush();
            flush();
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
