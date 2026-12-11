<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Ticket;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_api_figures_alerts_and_searches(): void
    {
        $this->api['GET dashboard'][1]['data'] = $this->dashboard([
            'figures' => ['searches_today' => 1234, 'answer_rate_7d' => 87, 'reservations_today' => 5, 'active_pharmacies' => 6, 'clients' => 7],
            'alerts' => [
                ['key' => 'applications', 'label' => 'Inscriptions à valider', 'count' => 41],
                ['key' => 'pharmacies', 'label' => 'Pharmacies sans réponse répétées', 'count' => 2],
            ],
            'latest_searches' => [['ref' => 'RQ-1', 'client' => 'Awa <b>', 'mode' => 'liste', 'zone' => 'Cocody', 'status' => 'answered', 'created_at' => '2026-12-11T09:05:00+00:00']],
        ]);
        $this->signIn();

        $this->get('/admin')->assertOk()
            ->assertSeeInOrder(['1 234', '87 %', 'Inscriptions à valider', '41', 'Pharmacies sans réponse répétées', 'RQ-1', 'Awa &lt;b&gt;', 'Répondue', '11/12/2026 09:05'], false)
            ->assertSee('<span class="nav-badge nav-label">41</span>', false)
            ->assertDontSee('pas encore relié');
    }

    public function test_searches_are_hidden_without_access(): void
    {
        $this->api['GET dashboard'][1]['data'] = ['latest_searches' => null] + $this->dashboard();
        $this->signIn('fin');
        $this->get('/admin')->assertOk()->assertDontSee('Dernières recherches')->assertSee('Rien à traiter');
    }

    public function test_screens_not_connected_yet_are_flagged_and_read_only(): void
    {
        $this->seed(DemoSeeder::class);
        $this->signIn();
        $client = Client::first();
        $wallet = $client->wallet;

        foreach (collect(config('navigation'))->flatMap(fn ($s) => $s['items']) as [$module, , , $route]) {
            $response = $this->get(route($route))->assertOk();
            in_array($module, config('rapidpharma.api.modules'), true) ? $response->assertDontSee('pas encore relié') : $response->assertSee('pas encore relié');
        }
        $this->get(route('admin.clients.show', $client))->assertOk()->assertDontSee('Créditer');
        $this->get(route('admin.tickets.show', Ticket::first()))->assertOk();
        $this->get(route('admin.boxes.create'))->assertRedirect(route('admin.dashboard'));
        $this->post(route('admin.clients.credit', $client), ['amount' => 500, 'reason' => 'x'])->assertSessionHasErrors('api');
        $this->assertSame($wallet, $client->fresh()->wallet);
    }

    public function test_menu_is_shown_even_if_badges_fail(): void
    {
        $this->signIn();
        $this->api['GET dashboard'] = null;
        $this->get(route('admin.clients.index'))->assertOk()->assertSee('Tickets de support');
        $this->get('/admin')->assertStatus(503);
    }
}
