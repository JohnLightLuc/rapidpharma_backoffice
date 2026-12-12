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
            'GET pharmacies' => [200, $list + ['counts' => ['active' => 0, 'inactive' => 0, 'suspended' => 0, 'removed' => 0]]],
            'GET clients' => [200, $list],
            'GET searches' => [200, $list],
            'GET tickets' => [200, $list + ['counts' => ['new' => 0, 'in_progress' => 0, 'unassigned' => 0]]],
            'GET contact-messages' => [200, $list + ['counts' => ['new' => 0, 'in_progress' => 0, 'unassigned' => 0]]],
            'GET boxes' => [200, ['data' => [], 'counts' => ['total' => 0, 'active' => 0, 'to_empty' => 0]]],
            'GET organismes' => [200, ['data' => [], 'counts' => ['to_review' => 0]]],
            'GET articles' => [200, $list + ['counts' => ['review' => 0, 'reported' => 0, 'published' => 0, 'removed' => 0]]],
            'GET pricing' => [200, ['data' => $this->pricing()]],
            'GET params' => [200, ['data' => $this->params()]],
            'GET admins' => [200, ['data' => [$this->account()]]],
            'GET roles' => [200, ['data' => collect(config('roles'))->map(fn ($r, $k) => ['role' => $k, 'label' => $r['label'], 'description' => $r['description']])->values()->all()]],
            'GET journal' => [200, $list],
            'GET subscriptions' => [200, $list + ['summary' => ['active' => ['mensuel' => ['label' => 'Mensuel', 'price' => 500, 'subscribers' => 0]], 'month' => ['subscriptions' => 0, 'amount' => 0]]]],
            'GET payments' => [200, $list + ['total_success' => 0]],
            'GET treasury' => [200, ['data' => $this->treasury()]],
            'GET health' => [200, ['data' => $this->health()]],
        ];
        // Planning vide de n'importe quel mois
        $this->api['GET garde/'.now()->addMonth()->format('Y-m')] = [200, ['data' => ['month' => now()->addMonth()->format('Y-m'), 'status' => null, 'published_at' => null, 'weeks' => []]]];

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
            'alerts' => [],
            'latest_searches' => [],
        ];
    }

    protected function pricing(): array
    {
        return [
            'search_price' => 100,
            'reservation' => ['enabled' => true, 'fee' => 100, 'pharmacy_share' => 30, 'hold_hours' => 4],
            'plans' => [
                'mensuel' => ['label' => 'Mensuel', 'price' => 500, 'months' => 1],
                'trimestriel' => ['label' => 'Trimestriel', 'price' => 1250, 'months' => 3],
                'annuel' => ['label' => 'Annuel', 'price' => 4000, 'months' => 12],
            ],
        ];
    }

    protected function treasury(array $data = []): array
    {
        return $data + [
            'month' => now()->format('Y-m'),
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
            'intakes' => ['masked' => false, 'patients' => 0, 'figures' => ['taken' => 0, 'skipped' => 0, 'missed' => 0, 'total' => 0, 'adherence' => null]],
            'appointments' => ['month' => now()->format('Y-m')] + $zero(['total', 'upcoming', 'past', 'cancelled']),
            'cabinet' => $zero(['items', 'expired', 'within_30_days', 'within_90_days', 'valid', 'no_date', 'alerted_this_month']),
        ];
    }

    protected function params(): array
    {
        $values = ['radius_default' => 3, 'radius_max' => 10, 'response_timeout' => 30, 'code_validity_hours' => 24, 'unanswered_alert_after' => 5];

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
        $this->withSession(['api_token' => encrypt('jeton-api')])->actingAs($admin, 'admin');

        return $admin;
    }
}
