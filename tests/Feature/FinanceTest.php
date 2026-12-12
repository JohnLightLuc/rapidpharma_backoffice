<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Abonnements, santé, trésorerie et paiements : écrans en lecture seule, lus dans l'API. */
class FinanceTest extends TestCase
{
    public function test_subscriptions_summary_and_filters(): void
    {
        $this->signIn('fin');
        $this->api['GET subscriptions'] = [200, [
            'data' => [['client' => ['id' => 'RP-48213', 'name' => 'Awa Koné'], 'plan' => 'annuel', 'price' => 4000, 'starts_at' => '2026-01-10', 'ends_at' => '2027-01-10', 'status' => 'active', 'created_at' => '2026-01-10T08:00:00+00:00']],
            'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 1],
            'summary' => ['active' => ['mensuel' => ['label' => 'Mensuel', 'price' => 500, 'subscribers' => 12], 'annuel' => ['label' => 'Annuel', 'price' => 4000, 'subscribers' => 3]], 'month' => ['subscriptions' => 5, 'amount' => 6500]],
        ]];

        $this->get(route('admin.subscriptions.index', ['status' => 'ending', 'plan' => 'annuel']))->assertOk()
            ->assertSeeInOrder(['Mensuel · 500 F', '12', 'Annuel · 4 000 F', '3', 'Souscrits ce mois-ci', '5', '6 500 F', 'RP-48213', 'Annuel', '4 000 F', '10/01/2027'])
            ->assertDontSee('pas encore relié');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'subscriptions?status=ending&plan=annuel'));
    }

    public function test_payments_list_total_and_detail(): void
    {
        $this->signIn('fin');
        $payment = ['ref' => 'PAY-1', 'client' => ['id' => 'RP-48213', 'name' => 'Awa Koné'], 'purpose' => 'subscription', 'method' => 'wave', 'amount' => 4000, 'status' => 'failed', 'plan' => 'annuel', 'paid_at' => null, 'created_at' => '2026-12-10T08:00:00+00:00'];
        $this->api['GET payments'] = [200, ['data' => [$payment], 'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 1], 'total_success' => 125000]];
        $this->api['GET payments/PAY-1'] = [200, ['data' => $payment + ['provider_ref' => 'WV-99', 'phone' => '0708123456', 'failure_reason' => 'Solde insuffisant', 'subscription' => null, 'reservation' => null]]];

        $this->get(route('admin.payments.index', ['method' => 'wave', 'status' => 'failed', 'q' => '', 'from' => '2026-12-01']))->assertOk()
            ->assertSee('125 000 F')->assertSeeInOrder(['PAY-1', 'Abonnement · Annuel', 'Wave', '4 000 F', 'Échoué']);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'payments?method=wave&status=failed&from=2026-12-01'));

        $this->get(route('admin.payments.show', 'PAY-1'))->assertOk()->assertSee('Solde insuffisant')->assertSee('WV-99')->assertSee('0708123456');
    }

    public function test_treasury_of_a_month(): void
    {
        $this->signIn('fin');
        $this->api['GET treasury'] = [200, ['data' => $this->treasury([
            'month' => '2026-11',
            'revenue' => ['searches' => 9000, 'subscriptions' => 4000, 'reservation_fees' => 700, 'goodwill' => -500, 'total' => 13200],
            'pharmacies_due' => ['total' => 300, 'by_pharmacy' => [['code' => 'OFF-0102', 'name' => 'Les Flamboyants', 'reservations' => 10, 'due' => 300]]],
        ])]];

        $this->get(route('admin.treasury.index', ['month' => '2026-11']))->assertOk()
            ->assertSee('Novembre 2026')->assertSeeInOrder(['13 200 F', 'Dû aux pharmacies', '300 F', 'Gestes commerciaux', '-500 F', 'Les Flamboyants', '10', '300 F']);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'treasury?month=2026-11'));

        $this->get(route('admin.treasury.index', ['month' => 'nimporte']))->assertOk();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'treasury?month='.now()->format('Y-m')));
    }

    public function test_health_figures_and_masked_groups(): void
    {
        $this->signIn('support');
        $this->api['GET health'] = [200, ['data' => $this->health([
            'subscribers' => 42,
            'intakes' => ['masked' => false, 'patients' => 20, 'figures' => ['taken' => 80, 'skipped' => 5, 'missed' => 15, 'total' => 100, 'adherence' => 80]],
            'cabinet' => ['masked' => true, 'patients' => null, 'figures' => null],
        ])]];

        $this->get(route('admin.sante.index', ['month' => '2026-12']))->assertOk()
            ->assertSeeInOrder(['42', 'Prises des 30 derniers jours', '20', '100', '80', 'Observance', '80 %', 'Armoire à pharmacie', 'Trop peu de patients (moins de 5)']);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'health?month=2026-12'));
    }

    public function test_finance_screens_follow_the_role_matrix(): void
    {
        $this->signIn('support');
        $this->get(route('admin.treasury.index'))->assertForbidden();
        $this->get(route('admin.payments.show', 'PAY-1'))->assertForbidden();
        $this->get(route('admin.subscriptions.index'))->assertOk();
    }
}
