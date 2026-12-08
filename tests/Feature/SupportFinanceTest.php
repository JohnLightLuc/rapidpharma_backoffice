<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Article;
use App\Models\Client;
use App\Models\Pharmacy;
use App\Models\Reservation;
use App\Models\Search;
use App\Models\Setting;
use App\Models\Ticket;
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

    public function test_rg44_search_is_recredited_only_once(): void
    {
        $search = Search::factory()->create(['status' => 'no_answer']);
        $this->post(route('admin.searches.recredit', $search))->assertSessionHasNoErrors();
        $this->post(route('admin.searches.recredit', $search))->assertSessionHasErrors('recredit');
        $this->assertSame(100, $search->client->fresh()->wallet);
        $this->assertDatabaseCount('wallet_transactions', 1);
    }

    public function test_rg45_no_recredit_when_a_pharmacy_answered(): void
    {
        $search = Search::factory()->create(['status' => 'answered']);
        $this->respond($search);
        $this->post(route('admin.searches.recredit', $search))->assertSessionHasErrors('recredit');
        $this->assertSame(0, $search->client->fresh()->wallet);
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

    public function test_rg63_manual_credit_requires_a_reason_and_is_audited(): void
    {
        $client = Client::factory()->create();
        $this->post(route('admin.clients.credit', $client), ['amount' => 500])->assertSessionHasErrors('reason');
        $this->post(route('admin.clients.credit', $client), ['amount' => 500, 'reason' => 'Geste commercial'])->assertSessionHasNoErrors();
        $this->assertSame(500, $client->fresh()->wallet);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Crédit porte-monnaie', 'target' => $client->public_id, 'admin_id' => $this->admin->id]);
    }

    public function test_rg92_to_rg95_ticket_lifecycle(): void
    {
        $t = Ticket::factory()->create();
        $this->post(route('admin.tickets.take', $t));
        $this->assertSame([$this->admin->id, 'in_progress'], [$t->fresh()->assigned_to, $t->fresh()->status]);

        $this->post(route('admin.tickets.reply', $t), ['body' => 'À vérifier', 'internal' => 1]);
        $this->assertSame('in_progress', $t->fresh()->status);
        $this->assertNull($t->fresh()->first_response_at);

        $this->post(route('admin.tickets.reply', $t), ['body' => 'Bonjour']);
        $this->assertSame('waiting', $t->fresh()->status);
        $this->assertNotNull($t->fresh()->first_response_at);

        $this->post(route('admin.tickets.close', $t), [])->assertSessionHasErrors('reason');
        $this->post(route('admin.tickets.close', $t), ['reason' => 'Résolu'])->assertSessionHasNoErrors();
        $this->assertSame('closed', $t->fresh()->status);

        $this->post(route('admin.tickets.reopen', $t));
        $this->assertSame('in_progress', $t->fresh()->status);
        $this->assertSame(['system', 'note', 'admin', 'system', 'system'], $t->messages()->reorder('id')->pluck('kind')->all());
    }

    public function test_ticket_recredit_credits_the_linked_search(): void
    {
        $search = Search::factory()->create(['status' => 'no_answer']);
        $t = Ticket::factory()->create(['category' => 'recredit', 'requester_id' => $search->client_id, 'linked_ref' => $search->ref]);
        $this->post(route('admin.tickets.recredit', $t))->assertSessionHasNoErrors();
        $this->assertSame(100, $search->client->fresh()->wallet);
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
