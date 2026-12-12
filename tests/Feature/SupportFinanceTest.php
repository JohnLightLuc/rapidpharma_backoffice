<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Article;
use App\Models\Pharmacy;
use App\Models\Reservation;
use App\Models\Search;
use App\Models\Setting;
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

    public function test_rg100_article_moderation(): void
    {
        $a = Article::factory()->create();
        $this->post(route('admin.content.moderate', [$a, 'publish']));
        $this->assertSame('published', $a->fresh()->status);
        $this->post(route('admin.content.moderate', [$a, 'remove']));
        $this->assertSame('removed', $a->fresh()->status);
    }

    public function test_pricing_and_search_params_are_saved(): void
    {
        $this->put(route('admin.pricing.update'), [
            'search_price' => 150, 'reservation' => ['fee' => 200, 'hold_hours' => 6], 'plans' => ['mensuel' => ['price' => 600]],
        ])->assertSessionHasNoErrors();
        $this->assertSame(150, Setting::get('search_price'));
        $this->assertSame(600, Setting::get('plans')['mensuel']['price']);
        $this->get(route('admin.pricing.edit'))->assertOk()->assertSee('value="150"', false);

        $params = ['radius_default' => 5, 'radius_max' => 4, 'response_timeout' => 30, 'code_validity_hours' => 24, 'unanswered_suspend_after' => 5];
        $this->put(route('admin.params.update'), $params)->assertSessionHasErrors('radius_max');
        $this->put(route('admin.params.update'), ['radius_max' => 12] + $params)->assertSessionHasNoErrors();
        $this->assertEquals(12, Setting::get('search_params')['radius_max']);
    }
}
