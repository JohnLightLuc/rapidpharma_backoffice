<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Pharmacy;
use App\Models\Reservation;
use App\Models\Search;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportFinanceTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Admin::factory()->create();
        $this->actingAs($this->admin, 'admin');
    }

    private function respond(Search $search)
    {
        return $search->responses()->create(['pharmacy_id' => Pharmacy::factory()->create()->id, 'kind' => 'all', 'lines' => [], 'answer_seconds' => 60]);
    }

    public function test_rg44_rg54_scheduled_tasks_expire_searches_and_reservations(): void
    {
        $old = Search::factory()->create(['created_at' => now()->subMinutes(31)]);
        $recent = Search::factory()->create();
        $answered = Search::factory()->create(['created_at' => now()->subMinutes(31)]);
        $response = $this->respond($answered);
        $reservation = Reservation::create([
            'search_id' => $answered->id, 'search_response_id' => $response->id, 'pharmacy_id' => $response->pharmacy_id, 'client_id' => $answered->client_id,
            'pickup_code' => 'ABC 123', 'fee' => 100, 'fee_pharmacy' => 30, 'fee_platform' => 70, 'total_counter' => 1500,
            'paid_at' => now()->subHours(5), 'expires_at' => now()->subHour(), 'status' => 'to_pickup',
        ]);

        $this->travelTo(now()->startOfHour()); // les tâches tournent toutes les 5 minutes
        $this->travel(1)->hours();
        $recent->forceFill(['created_at' => now()])->save();
        $this->artisan('schedule:run')->assertSuccessful();

        $this->assertSame(['no_answer', 'diffusing', 'diffusing'], [$old->fresh()->status, $recent->fresh()->status, $answered->fresh()->status]);
        $this->assertSame('expired', $reservation->fresh()->status);
    }
}
