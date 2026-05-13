<?php

namespace Tests\Feature\Notifications;

use App\Models\Notification;
use App\Models\NotificationPreference;
use App\Models\Role;
use App\Models\User;
use App\Services\NotificationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    private User $borrower;
    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->borrower = $this->userWithRole(Role::BORROWER);
        $this->other = $this->userWithRole(Role::BORROWER);
    }

    public function test_unread_count_and_center_filters_work(): void
    {
        Notification::create(['user_id' => $this->borrower->id, 'type' => 'warning', 'title' => 'Unread warning', 'message' => 'Message']);
        Notification::create(['user_id' => $this->borrower->id, 'type' => 'system', 'title' => 'Read system', 'message' => 'Message', 'read_at' => now()]);

        $this->actingAsReady($this->borrower)
            ->getJson(route('notifications.unread-count'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        $this->actingAsReady($this->borrower)
            ->get(route('notifications.index', ['status' => 'unread', 'type' => 'warning']))
            ->assertOk()
            ->assertSee('Unread warning')
            ->assertDontSee('Read system');
    }

    public function test_mark_read_mark_all_and_delete_obey_ownership(): void
    {
        $own = Notification::create(['user_id' => $this->borrower->id, 'type' => 'system', 'title' => 'Own', 'message' => 'Message']);
        $other = Notification::create(['user_id' => $this->other->id, 'type' => 'system', 'title' => 'Other', 'message' => 'Message']);

        $this->actingAsReady($this->borrower)->post(route('notifications.read', $own))->assertRedirect();
        $this->assertNotNull($own->fresh()->read_at);

        $this->actingAsReady($this->borrower)->post(route('notifications.read', $other))->assertForbidden();

        Notification::create(['user_id' => $this->borrower->id, 'type' => 'system', 'title' => 'Second', 'message' => 'Message']);
        $this->actingAsReady($this->borrower)->post(route('notifications.mark-all-read'))->assertRedirect();
        $this->assertSame(0, $this->borrower->notifications()->whereNull('read_at')->count());

        $this->actingAsReady($this->borrower)->delete(route('notifications.destroy', $own))->assertRedirect();
        $this->assertDatabaseMissing('notifications', ['id' => $own->id]);
    }

    public function test_topbar_notification_bell_shows_unread_badge_and_dropdown_content(): void
    {
        Notification::create(['user_id' => $this->borrower->id, 'type' => 'warning', 'title' => 'Screenshot warning', 'message' => 'Visible dropdown message']);

        $this->actingAsReady($this->borrower)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-notification-count', false)
            ->assertSee('Screenshot warning')
            ->assertSee('Mark all read');
    }

    public function test_preferences_can_suppress_unread_in_app_delivery(): void
    {
        NotificationPreference::create([
            'user_id' => $this->borrower->id,
            'category' => 'warning',
            'in_app_enabled' => false,
            'email_enabled' => false,
            'sms_enabled' => false,
        ]);

        $notification = app(NotificationService::class)->createForUser($this->borrower, Notification::TYPE_WARNING, 'Warning', 'Hidden from unread badge.');

        $this->assertNotNull($notification->read_at);
    }

    public function test_critical_alert_records_email_and_sms_evidence(): void
    {
        Mail::fake();

        $notification = app(NotificationService::class)->createForUser($this->borrower, Notification::TYPE_CRITICAL, 'Critical', 'Critical message.', ['category' => 'critical']);

        $this->assertNotNull($notification->email_sent_at);
        $this->assertNotNull($notification->sms_simulated_at);
        $this->assertTrue($notification->metadata_json['sms_simulated']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'critical_alert_sent']);
    }

    private function userWithRole(string $roleCode): User
    {
        $user = User::factory()->create(['mfa_enabled' => false]);
        $user->roles()->attach(Role::where('code', $roleCode)->firstOrFail());

        return $user;
    }

    private function actingAsReady(User $user): self
    {
        return $this->withSession(['mfa_verified' => true])->actingAs($user);
    }
}
