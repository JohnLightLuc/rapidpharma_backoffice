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
            'data' => [['client' => ['id' => 'RP-48213', 'name' => 'Awa Koné', 'phone' => '0708123456'], 'plan' => 'annuel', 'price' => 4000, 'starts_at' => '2026-01-10', 'ends_at' => '2027-01-10', 'status' => 'active', 'paid_with' => 'wave', 'created_at' => '2026-01-10T08:00:00+00:00']],
            'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 1],
        ] + $this->subscriptions()];
        $this->api['GET subscriptions'][1]['summary']['month'] = ['subscriptions' => 5, 'amount' => 6500];
        $this->api['GET subscriptions'][1]['plans'][0]['subscribers'] = 12;
        $this->api['GET subscriptions'][1]['plans'][2]['subscribers'] = 3;

        $this->get(route('admin.subscriptions.index', ['status' => 'ending', 'plan' => 'annuel']))->assertOk()
            ->assertSeeInOrder(['Mensuel', '500 F', '12', 'abonnés actifs', 'Annuel', '4 000 F', '3', 'abonnés actifs', 'Taux de renouvellement', 'Awa Koné', 'Annuel', '10 janv. 2027', 'Wave', 'Actif'])
            ->assertDontSee(route('admin.subscriptions.plan', 'mensuel')); // finances : lecture seule
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'subscriptions?status=ending&plan=annuel'));
    }

    public function test_payments_list_total_and_detail(): void
    {
        $this->signIn('fin');
        $payment = ['ref' => 'PAY-1', 'client' => ['id' => 'RP-48213', 'name' => 'Awa Koné'], 'purpose' => 'subscription', 'method' => 'wave', 'amount' => 4000, 'status' => 'failed', 'plan' => 'annuel', 'paid_at' => null, 'created_at' => '2026-12-10T08:00:00+00:00'];
        $this->api['GET payments'] = [200, ['data' => [$payment], 'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 1], 'total_success' => 125000] + $this->api['GET payments'][1]];
        $this->api['GET payments/PAY-1'] = [200, ['data' => $payment + ['provider_ref' => 'WV-99', 'phone' => '0708123456', 'failure_reason' => 'Solde insuffisant', 'subscription' => null, 'reservation' => null]]];

        $this->get(route('admin.payments.index', ['method' => 'wave', 'status' => 'failed', 'q' => '', 'from' => '2026-12-01']))->assertOk()
            ->assertSeeInOrder(['Encaissé ce mois', 'Taux d’échec', '—', 'PAY-1', 'Awa Koné', 'Abonnement annuel', 'Wave', '4 000 F', 'Échoué']);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'payments?method=wave&status=failed&from=2026-12-01'));

        $this->get(route('admin.payments.show', 'PAY-1'))->assertOk()->assertSee('Solde insuffisant')->assertSee('WV-99')->assertSee(tel('0708123456'));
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
            ->assertSeeInOrder(['Novembre 2026', 'Encaissements bruts', 'Revenu net RapidPharma', 'Revenus nets par mois', 'Part des frais due aux pharmacies', '300 F', 'Les Flamboyants', '10 réservations', '300 F', 'Historique des transactions', 'Aucun mouvement sur la période.']);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'treasury/transactions?month=2026-11&period=month'));
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'treasury?month=2026-11&period=month'));

        $this->get(route('admin.treasury.index', ['month' => 'nimporte']))->assertOk();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'treasury?month='.now()->format('Y-m').'&period=month'));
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
            ->assertSeeInOrder(['Rappels de médication', 'Prises confirmées', '80', '80 %', 'Ignorées', '5 %', 'Non notées', '15 %', 'Observance', '80 %', 'Boîte à pharmacie', 'Trop peu de patients (moins de 5)'])
            ->assertDontSee('Awa');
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
