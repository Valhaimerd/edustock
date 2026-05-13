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
            $iterations = app()->runningUnitTests() || $request->boolean('once') ? 1 : 6;

            echo 'retry: 5000'."\n\n";

            for ($index = 0; $index < $iterations; $index++) {
                $payload = $notificationService->latestPayload($request->user());
                echo 'event: notifications'."\n";
                echo 'id: '.($payload['latest']['id'] ?? time())."\n";
                echo 'data: '.json_encode($payload)."\n\n";
                echo ': heartbeat '.now()->toISOString()."\n\n";
                @ob_flush();
                flush();

                if ($index < $iterations - 1) {
                    sleep(5);
                }
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
