<?php

namespace Tests\Feature;

use Tests\TestCase;

class DashboardTest extends TestCase
{
    public function test_dashboard_shows_api_figures_alerts_and_searches(): void
    {
        $this->api['GET dashboard'][1]['data'] = $this->dashboard([
            'figures' => ['searches_today' => 1234, 'answer_rate_7d' => 87, 'reservations_today' => 5, 'active_pharmacies' => 6, 'clients' => 7],
            'kpis' => ['codes' => 1234, 'codes_prev' => 1000, 'searches' => 1234, 'searches_prev' => 1000, 'answer_rate' => 87, 'answer_rate_prev' => 80, 'median_seconds' => 120, 'median_seconds_prev' => 150,
                'clients' => 7, 'new_clients' => 1, 'subscribers' => 3, 'revenue' => 5000, 'revenue_prev' => 4000],
            'alerts' => [
                ['key' => 'applications', 'label' => 'Inscriptions à valider', 'count' => 41, 'hint' => 'Plus ancien : 2 déc.'],
                ['key' => 'pharmacies', 'label' => 'Pharmacies sans réponse répétées', 'count' => 2, 'hint' => null],
            ],
            'latest_searches' => [['ref' => 'RQ-1', 'client' => 'Awa <b>', 'mode' => 'liste', 'zone' => 'Cocody', 'status' => 'answered', 'created_at' => '2026-12-11T09:05:00+00:00']],
        ]);
        $this->signIn();

        $this->get('/admin')->assertOk()
            ->assertSeeInOrder(['Codes remis', '1 234', '+23 %', 'Taux de réponse', '87 %', 'Délai médian', '2 min', 'Recettes', '5 000 F', '+25 %', 'À traiter', '41 dossiers KYC à examiner', 'Plus ancien : 2 déc.', '2 officines à relancer'])
            ->assertSee('<span class="nav-b">41</span>', false)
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
