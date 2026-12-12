<?php

namespace Tests\Feature;

use Tests\TestCase;

class DashboardTest extends TestCase
{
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

    public function test_menu_is_shown_even_if_badges_fail(): void
    {
        $this->signIn();
        $this->api['GET dashboard'] = null;
        $this->get(route('admin.clients.index'))->assertOk()->assertSee('Tickets de support');
        $this->get('/admin')->assertStatus(503);
    }
}
