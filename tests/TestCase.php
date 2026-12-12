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
        ];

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

    /** Compte tel que l'API le renvoie, avec les droits du rôle. */
    protected function account(string $role = 'super', array $data = []): array
    {
        $modules = collect(config('navigation'))->flatMap(fn ($s) => $s['items'])->pluck(0);
        $access = config("roles.{$role}.access");

        return $data + [
            'id' => 9001, 'name' => 'Aïcha Koffi', 'email' => 'aicha.koffi@rapidpharma.ci', 'phone' => null,
            'role' => $role, 'role_label' => config("roles.{$role}.label"), 'status' => 'active',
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
