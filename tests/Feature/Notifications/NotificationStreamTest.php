<?php

namespace Tests\Feature\Notifications;

use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationStreamTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_stream_own_notification_payload(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = $this->userWithRole(Role::BORROWER);
        Notification::create(['user_id' => $user->id, 'type' => 'system', 'title' => 'Streamed', 'message' => 'Payload']);

        $response = $this->withSession(['mfa_verified' => true])->actingAs($user)->get(route('notifications.stream'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/event-stream; charset=UTF-8');
        $content = $response->streamedContent();
        $this->assertStringContainsString('retry: 5000', $content);
        $this->assertStringContainsString('event: notifications', $content);
        $this->assertStringContainsString('unread_count', $content);
        $this->assertStringContainsString('Streamed', $content);
    }

    public function test_unauthenticated_stream_access_is_rejected(): void
    {
        $this->get(route('notifications.stream'))->assertRedirect(route('login'));
    }

    private function userWithRole(string $roleCode): User
    {
        $user = User::factory()->create(['mfa_enabled' => false]);
        $user->roles()->attach(Role::where('code', $roleCode)->firstOrFail());

        return $user;
    }
}
