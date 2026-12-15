<?php

namespace Tests;

use App\Api\ApiAdmin;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Assert;

abstract class TestCase extends BaseTestCase
{
    /** Réponses de l'API simulée : « MÉTHODE chemin » => [statut, corps], ou null si elle ne répond pas. */
    protected array $api = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['rapidpharma.api.url' => 'http://api.test/api/v1']);
        $list = ['data' => [], 'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 0]];
        $this->api = [
            'GET dashboard' => [200, ['data' => $this->dashboard()]],
            'GET applications' => [200, $list + ['counts' => ['pending' => 0, 'more' => 0, 'rejected' => 0, 'active' => 0]]],
            'GET pharmacies' => [200, $list + ['counts' => ['active' => 0, 'inactive' => 0, 'suspended' => 0, 'removed' => 0, 'stale' => 0], 'summary' => ['answer_rate' => null, 'median_answer_seconds' => null, 'inactive_after' => 5]]],
            'GET clients' => [200, $list + ['counts' => ['all' => 0, 'subscribed' => 0, 'free' => 0, 'suspended' => 0], 'summary' => ['new_week' => 0, 'wallets' => 0, 'searches_per_user' => 0]]],
            'GET searches' => [200, $list + ['counts' => [], 'summary' => ['searches' => 0, 'codes' => 0, 'codes_used' => 0, 'answer_rate' => null, 'median_answer_seconds' => null, 'recredited' => 0, 'recredited_amount' => 0, 'close_minutes' => 30]]],
            'GET tickets' => [200, $list + ['counts' => ['new' => 0, 'in_progress' => 0, 'unassigned' => 0, 'waiting' => 0], 'by_status' => ['new' => 0, 'in_progress' => 0, 'waiting' => 0, 'solved' => 0, 'closed' => 0, 'active' => 0], 'first_response_minutes' => null]],
            'GET tickets/options' => [200, ['data' => ['categories' => [], 'priorities' => [], 'statuses' => [], 'close_reasons' => [], 'assignees' => []]]],
            'GET contact-messages' => [200, $list + ['counts' => ['new' => 0, 'in_progress' => 0, 'unassigned' => 0]]],
            'GET boxes' => [200, ['data' => [], 'counts' => ['total' => 0, 'active' => 0, 'inactive' => 0, 'to_empty' => 0], 'summary' => ['deposits_month' => 0, 'depositors_month' => 0, 'products_pending' => 0, 'alert_percent' => 85]]],
            'GET organismes' => [200, ['data' => [], 'counts' => ['to_review' => 0, 'ok' => 0, 'off' => 0, 'all' => 0], 'summary' => ['by_type' => [], 'pharmacies' => 0, 'pharmacies_with' => 0, 'coverages' => 0, 'top_pharmacies' => [], 'top_clients' => []]]],
            'GET articles' => [200, $list + ['counts' => ['review' => 0, 'reported' => 0, 'published' => 0, 'removed' => 0, 'all' => 0], 'summary' => ['published' => 0, 'shares' => 0, 'types' => []]]],
            'GET pricing' => [200, ['data' => $this->pricing()]],
            'GET params' => [200, ['data' => $this->params()]],
            'GET company' => [200, ['data' => $this->company()]],
            'GET admins' => [200, ['data' => [$this->account()]]],
            'GET roles' => [200, ['data' => collect(config('roles'))->map(fn ($r, $k) => ['role' => $k, 'label' => $r['label'], 'description' => $r['description']])->values()->all()]],
            'GET journal' => [200, $list],
            'GET subscriptions' => [200, $list + $this->subscriptions()],
            'GET payments' => [200, $list + ['total_success' => 0, 'counts' => ['all' => 0, 'success' => 0, 'pending' => 0, 'failed' => 0, 'refunded' => 0], 'summary' => ['cash_in' => 0, 'recharges' => 0, 'recharge_common' => null, 'subscriptions' => 0, 'failure_rate' => null, 'worst_method' => null]]],
            'GET treasury' => [200, ['data' => $this->treasury()]],
            'GET treasury/transactions' => [200, $list + ['counts' => ['all' => 0, 'cash_in' => 0, 'revenue' => 0, 'recredit' => 0, 'payout' => 0]]],
            'GET treasury/payouts' => [200, ['data' => [], 'balance' => ['available' => 0, 'received' => 0, 'operator_fees' => 0, 'refunds' => 0, 'wallets' => 0, 'pharmacies_due' => 0, 'paid_out' => 0, 'requested' => 0]]],
            'GET notifications' => [200, $list + ['counts' => ['all' => 0, 'unread' => 0, 'off' => 0, 'sup' => 0, 'fin' => 0]]],
            'GET health' => [200, ['data' => $this->health()]],
        ];
        // Planning vide des mois affichés
        foreach ([now()->subMonth(), now(), now()->addMonth()] as $m) {
            $this->api['GET garde/'.$m->format('Y-m')] = [200, ['data' => ['month' => $m->format('Y-m'), 'status' => null, 'published_at' => null, 'weeks' => [], 'changes' => []]]];
        }

        Http::fake(function (Request $request) {
            $call = $request->method().' '.str($request->url())->after('/api/v1/admin/')->before('?');
            Assert::assertArrayHasKey($call, $this->api, "Appel non prévu : {$call}");

            return $this->api[$call] === null
                ? throw new ConnectionException('API injoignable')
                : Http::response($this->api[$call][1], $this->api[$call][0]);
        });
    }

    protected function dashboard(array $data = []): array
    {
        return $data + [
            'figures' => ['searches_today' => 0, 'answer_rate_7d' => null, 'reservations_today' => 0, 'active_pharmacies' => 0, 'clients' => 0],
            'period' => ['key' => '7j', 'from' => today()->subDays(6)->toIso8601String(), 'to' => today()->addDay()->toIso8601String()],
            'kpis' => ['codes' => 0, 'codes_prev' => 0, 'searches' => 0, 'searches_prev' => 0, 'answer_rate' => null, 'answer_rate_prev' => null, 'median_seconds' => null, 'median_seconds_prev' => null,
                'clients' => 0, 'new_clients' => 0, 'subscribers' => 0, 'revenue' => 0, 'revenue_prev' => 0],
            'series' => collect(range(6, 0))->map(fn ($i) => ['at' => today()->subDays($i)->toIso8601String(), 'total' => 0, 'unanswered' => 0])->all(),
            'zones' => [],
            'revenue' => [],
            'relances' => ['threshold' => 5, 'items' => []],
            'alerts' => [],
            'latest_searches' => [],
        ];
    }

    protected function pricing(): array
    {
        return [
            'search_price' => 100,
            'recharge_min' => 100,
            'reservation' => ['enabled' => true, 'fee' => 100, 'pharmacy_share' => 30, 'hold_hours' => 4],
            'plans' => [
                'mensuel' => ['label' => 'Mensuel', 'price' => 500, 'months' => 1, 'subscribers' => 0, 'active' => true, 'services' => ['Recherches illimitées']],
                'trimestriel' => ['label' => 'Trimestriel', 'price' => 1250, 'months' => 3, 'subscribers' => 0, 'active' => true, 'services' => ['Recherches illimitées']],
                'annuel' => ['label' => 'Annuel', 'price' => 4000, 'months' => 12, 'subscribers' => 0, 'active' => true, 'services' => ['Recherches illimitées', 'Rappels de médication']],
            ],
        ];
    }

    protected function subscriptions(): array
    {
        $plan = fn ($key, $label, $price, $months) => ['key' => $key, 'label' => $label, 'price' => $price, 'months' => $months, 'services' => ['recherches_illimitees'], 'description' => '', 'active' => true,
            'service_labels' => ['Recherches illimitées'], 'subscribers' => 0, 'month_revenue' => 0];

        return [
            'summary' => ['active' => ['mensuel' => ['label' => 'Mensuel', 'price' => 500, 'subscribers' => 0]], 'month' => ['subscriptions' => 0, 'amount' => 0], 'renewal' => ['ended' => 0, 'renewed' => 0, 'month' => now()->subMonth()->startOfMonth()->toDateString()]],
            'counts' => ['all' => 0, 'active' => 0, 'ending' => 0, 'expired' => 0, 'cancelled' => 0],
            'plans' => [$plan('mensuel', 'Mensuel', 500, 1), $plan('trimestriel', 'Trimestriel', 1250, 3), $plan('annuel', 'Annuel', 4000, 12)],
            'services' => ['recherches_illimitees' => 'Recherches illimitées', 'rappels' => 'Rappels de médication'],
        ];
    }

    protected function treasury(array $data = []): array
    {
        $month = now()->startOfMonth();

        return $data + [
            'month' => now()->format('Y-m'), 'period' => 'month', 'from' => $month->toDateString(), 'to' => $month->copy()->endOfMonth()->toDateString(),
            'gross' => 0, 'operator_fees' => 0, 'recredits' => ['amount' => 0, 'recredits' => 0, 'refunds' => 0], 'net' => 0, 'net_previous' => 0,
            'by_source' => [], 'by_operator' => [], 'operator_fee_rates' => ['wave' => 1, 'orange_money' => 1.5, 'mtn_momo' => 1.5, 'moov_money' => 2],
            'monthly' => collect(range(5, 0))->map(fn ($i) => ['month' => $month->copy()->subMonths($i)->format('Y-m'), 'subscriptions' => 0, 'searches' => 0])->all(),
            'cash_in' => ['recharges' => 0, 'direct' => 0],
            'revenue' => ['searches' => 0, 'subscriptions' => 0, 'reservation_fees' => 0, 'goodwill' => 0, 'total' => 0],
            'details' => ['searches_paid' => 0, 'searches_recredited' => 0, 'fees_recredited' => 0, 'fees_pending' => 0],
            'pharmacies_due' => ['total' => 0, 'by_pharmacy' => []],
            'wallets_balance' => 0,
        ];
    }

    protected function health(array $data = []): array
    {
        $zero = fn (array $keys) => ['masked' => false, 'patients' => 0, 'figures' => array_fill_keys($keys, 0)];

        return $data + [
            'min_patients' => 5,
            'subscribers' => 0,
            'reminders' => $zero(['active']),
            'intakes' => ['days' => 30, 'masked' => false, 'patients' => 0, 'figures' => ['taken' => 0, 'skipped' => 0, 'missed' => 0, 'total' => 0, 'adherence' => null, 'peak_hour' => null]],
            'appointments' => ['month' => now()->format('Y-m')] + $zero(['total', 'upcoming', 'past', 'cancelled', 'reminder_due', 'reminder_sent']),
            'cabinet' => $zero(['items', 'expired', 'within_30_days', 'within_90_days', 'valid', 'no_date', 'alerted_this_month']),
        ];
    }

    protected function params(): array
    {
        $values = ['radius_default' => 3, 'radius_max' => 10, 'response_timeout' => 30, 'code_validity_hours' => 24, 'unanswered_alert_after' => 5];

        return ['values' => $values, 'defaults' => $values, 'updated_at' => null, 'pharmacies' => []];
    }

    protected function company(): array
    {
        $values = [
            'name' => 'RapidPharma', 'legal_name' => 'SKATCHI SARL', 'rccm' => null, 'address' => "Abidjan, Côte d'Ivoire", 'email' => 'contact@rapidpharma.ci',
            'phone' => null, 'whatsapp' => null, 'hours' => null, 'facebook' => null, 'instagram' => null, 'linkedin' => null,
            'client_ios' => null, 'client_android' => null, 'pharmacy_ios' => null, 'pharmacy_android' => null,
            'terms_url' => 'https://rapid-pharma.adjemin.com/mentions-legales#cgu', 'privacy_url' => 'https://rapid-pharma.adjemin.com/mentions-legales#confidentialite',
            'legal_url' => 'https://rapid-pharma.adjemin.com/mentions-legales', 'terms_version' => '2026-12-01',
        ];

        return ['values' => $values, 'defaults' => $values, 'updated_at' => null];
    }

    /** Compte tel que l'API le renvoie, avec les droits du rôle. */
    protected function account(string $role = 'super', array $data = []): array
    {
        $modules = collect(config('navigation'))->flatMap(fn ($s) => $s['items'])->pluck(0);
        $access = config("roles.{$role}.access");

        return $data + [
            'id' => 9001, 'name' => 'Aïcha Koffi', 'email' => 'aicha.koffi@rapidpharma.ci', 'phone' => null,
            'role' => $role, 'role_label' => config("roles.{$role}.label"), 'status' => 'active', 'last_login_at' => null, 'invite_expires_at' => null,
            'access' => $access === '*' ? $modules->mapWithKeys(fn ($m) => [$m => 'w'])->all() : $access,
        ];
    }

    /** Ouvre une session comme après une vraie connexion. */
    protected function signIn(string $role = 'super'): ApiAdmin
    {
        $admin = new ApiAdmin($this->account($role));
        $this->api['GET me'] = [200, ['data' => $this->account($role)]];
        $this->api['GET profile'] ??= [200, ['data' => $this->account($role) + ['notification_prefs' => ['kyc' => true, 'recl' => true, 'garde' => true, 'pay' => false, 'digest' => true], 'sessions' => []]]];
        $this->withSession(['api_token' => encrypt('jeton-api')])->actingAs($admin, 'admin');

        return $admin;
    }
}
