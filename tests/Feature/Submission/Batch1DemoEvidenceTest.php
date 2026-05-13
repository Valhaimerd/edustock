<?php

namespace Tests\Feature\Submission;

use App\Models\BorrowRequest;
use App\Models\ReturnRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Batch1DemoEvidenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_demo_data_contains_overdue_damaged_and_lost_examples(): void
    {
        $this->seed();

        $this->assertDatabaseHas('borrow_requests', ['request_no' => 'BR-2026-0006', 'status' => BorrowRequest::STATUS_OVERDUE]);
        $this->assertDatabaseHas('borrow_requests', ['request_no' => 'BR-2026-0007', 'status' => BorrowRequest::STATUS_DAMAGED]);
        $this->assertDatabaseHas('borrow_requests', ['request_no' => 'BR-2026-0008', 'status' => BorrowRequest::STATUS_LOST]);
        $this->assertDatabaseHas('return_records', ['return_condition' => ReturnRecord::CONDITION_DAMAGED]);
        $this->assertDatabaseHas('return_records', ['return_condition' => ReturnRecord::CONDITION_LOST]);
    }

    public function test_dashboard_payload_exposes_active_now_performance_and_failed_action_metrics(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@edustock.local')->firstOrFail();

        $response = $this->withSession(['mfa_verified' => true])
            ->actingAs($admin)
            ->getJson(route('dashboard.data'));

        $response->assertOk()
            ->assertJsonStructure(['health' => ['active_now', 'generation_ms', 'page_load_estimate_ms', 'error_count']]);

        $this->assertGreaterThanOrEqual(1, $response->json('health.active_now'));

        $cardKeys = collect($response->json('cards'))->pluck('key');
        $this->assertTrue($cardKeys->contains('active_now'));
        $this->assertTrue($cardKeys->contains('failed_actions'));
    }
}
