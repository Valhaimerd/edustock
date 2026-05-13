<?php

namespace Tests\Feature\Notifications;

use App\Mail\AlertTestMail;
use App\Mail\TestEduStockMail;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailEvidenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_test_mail_route_sends_single_test_message_without_secret_output(): void
    {
        Mail::fake();
        config(['mail.test_to' => 'receiver@example.com']);
        $admin = $this->userWithRole(Role::ADMIN);

        $response = $this->withSession(['mfa_verified' => true])
            ->actingAs($admin)
            ->get(route('admin.test-mail'));

        $response->assertOk()
            ->assertSee('receiver@example.com')
            ->assertDontSee('MAIL_PASSWORD')
            ->assertDontSee('app password');

        Mail::assertSent(TestEduStockMail::class, fn (TestEduStockMail $mail) => $mail->hasTo('receiver@example.com'));
    }

    public function test_mail_test_command_validates_recipient_and_sends_test_message(): void
    {
        Mail::fake();

        $this->artisan('edustock:mail-test receiver@example.com')
            ->expectsOutput('EduStock test email sent to receiver@example.com.')
            ->assertSuccessful();

        Mail::assertSent(TestEduStockMail::class, fn (TestEduStockMail $mail) => $mail->hasTo('receiver@example.com'));
    }

    public function test_warning_and_critical_alert_email_command_records_safe_evidence(): void
    {
        Mail::fake();
        $this->seed(RolePermissionSeeder::class);
        $admin = $this->userWithRole(Role::ADMIN);

        $this->artisan('edustock:alerts:test-email receiver@example.com --type=warning')
            ->expectsOutput('EduStock warning alert test email sent to receiver@example.com.')
            ->assertSuccessful();

        $this->artisan('edustock:alerts:test-email receiver@example.com --type=critical')
            ->expectsOutput('EduStock critical alert test email sent to receiver@example.com.')
            ->assertSuccessful();

        Mail::assertSent(AlertTestMail::class, 2);
        $this->assertDatabaseHas('audit_logs', [
            'module' => 'notifications',
            'action' => 'alert_test_email_sent',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'type' => Notification::TYPE_CRITICAL,
            'title' => 'Critical alert email proof sent',
        ]);
    }

    private function userWithRole(string $roleCode): User
    {
        if (! Role::where('code', $roleCode)->exists()) {
            $this->seed(RolePermissionSeeder::class);
        }

        $user = User::factory()->create(['mfa_enabled' => false]);
        $user->roles()->attach(Role::where('code', $roleCode)->firstOrFail());

        return $user;
    }
}
