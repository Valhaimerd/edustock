<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\NotificationPreference;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class NotificationService
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function createForUser(User $user, string $type, string $title, string $message, ?array $metadata = null): Notification
    {
        $category = $this->categoryFor($type, $metadata);
        $preference = $this->preference($user, $category);
        $metadata = array_merge($metadata ?? [], ['category' => $category]);

        $notification = Notification::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'delivery_channel' => 'in_app',
            'sent_at' => now(),
            'sse_event_id' => (string) Str::uuid(),
            'metadata_json' => $metadata,
        ]);

        if (! $preference->in_app_enabled) {
            $notification->update(['read_at' => now()]);
        }

        if ($preference->email_enabled || $type === Notification::TYPE_CRITICAL) {
            Mail::raw($message, function ($mail) use ($user, $title) {
                $mail->to($user->email)->subject($title);
            });
            $notification->update(['email_sent_at' => now()]);
        }

        if ($type === Notification::TYPE_CRITICAL) {
            $simulated = $metadata;
            $simulated['sms_simulated'] = true;
            $simulated['sms_target'] = $user->phone ?: $user->email;
            $notification->update([
                'sms_simulated_at' => now(),
                'metadata_json' => $simulated,
            ]);
            $this->auditService->record('notifications', 'critical_alert_sent', $user, $notification, metadata: [
                'email_sent' => true,
                'sms_simulated' => true,
                'category' => $category,
            ], severity: AuditLog::SEVERITY_CRITICAL);
        }

        return $notification->fresh();
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function notifyAdmins(string $type, string $title, string $message, ?array $metadata = null): void
    {
        User::whereHas('roles', fn ($query) => $query->where('code', Role::ADMIN))
            ->each(fn (User $user) => $this->createForUser($user, $type, $title, $message, $metadata));
    }

    /**
     * @param  array<int, string>  $roleCodes
     * @param  array<string, mixed>|null  $metadata
     */
    public function notifyRoleCodes(array $roleCodes, string $type, string $title, string $message, ?array $metadata = null): void
    {
        User::whereHas('roles', fn ($query) => $query->whereIn('code', $roleCodes))
            ->get()
            ->unique('id')
            ->each(fn (User $user) => $this->createForUser($user, $type, $title, $message, $metadata));
    }

    public function unreadCount(User $user): int
    {
        return $user->notifications()->whereNull('read_at')->count();
    }

    public function latestPayload(User $user): array
    {
        $latest = $user->notifications()->latest()->first();

        return [
            'unread_count' => $this->unreadCount($user),
            'latest' => $latest ? [
                'id' => $latest->id,
                'type' => $latest->type,
                'title' => $latest->title,
                'message' => $latest->message,
                'read_at' => $latest->read_at?->toISOString(),
                'created_at' => $latest->created_at?->toISOString(),
            ] : null,
        ];
    }

    public function categoryFor(string $type, ?array $metadata = null): string
    {
        if (isset($metadata['category'])) {
            return (string) $metadata['category'];
        }

        return match ($type) {
            Notification::TYPE_WARNING => 'warning',
            Notification::TYPE_CRITICAL => 'critical',
            Notification::TYPE_REMINDER => 'reminder',
            'security' => 'security',
            default => 'system',
        };
    }

    private function preference(User $user, string $category): NotificationPreference
    {
        return NotificationPreference::firstOrCreate(
            ['user_id' => $user->id, 'category' => $category],
            ['in_app_enabled' => true, 'email_enabled' => true, 'sms_enabled' => false]
        );
    }
}
