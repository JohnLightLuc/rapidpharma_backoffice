<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Admin\Concerns\ExportsCsv;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Patients vus par le support. Les données de santé n'y figurent pas. */
class ClientController extends Controller
{
    use ExportsCsv;

    public function __construct(private ApiClient $api) {}

    /** Onglets de la liste : offre (abonnés, libres) ou compte suspendu. */
    private const TABS = ['' => 'Tous', 'subscribed' => 'Abonnés', 'free' => 'Libres', 'suspended' => 'Suspendus'];

    public function index(Request $request)
    {
        $tab = array_key_exists((string) $request->query('status'), self::TABS) ? (string) $request->query('status') : '';
        $filters = array_filter([
            'plan' => in_array($tab, ['subscribed', 'free'], true) ? $tab : null,
            'status' => $tab === 'suspended' ? 'suspended' : null,
            'q' => $request->query('q'),
            'page' => $request->query('page'),
        ]);

        return view('clients.index', $this->api->get('clients', $filters) + ['status' => $tab, 'tabs' => self::TABS]);
    }

    /** Export sans nom ni téléphone : identifiant, offre, solde, nombre de recherches, statut. */
    public function export(Request $request)
    {
        $rows = array_map(fn ($c) => [$c['id'], $c['plan'] ?? 'libre', $c['wallet'], $c['searches'], substr($c['created_at'], 0, 10), $c['status']],
            $this->api->all('clients', array_filter(['q' => $request->query('q')])));

        return $this->csv('clients', ['Identifiant', 'Offre', 'Porte-monnaie (F)', 'Recherches', 'Inscrit le', 'Statut'], $rows);
    }

    public function subscription(Request $request, string $client)
    {
        $this->api->post("clients/{$client}/subscription", $request->only('action', 'days', 'reason'));

        return back()->with('status', $request->input('action') === 'extend' ? 'Abonnement prolongé de '.(int) $request->input('days').' jours. Le patient est notifié.' : 'Abonnement résilié. Le patient est notifié.');
    }

    public function show(string $client)
    {
        return view('clients.show', ['c' => $this->api->get("clients/{$client}")['data']]);
    }

    public function transactions(Request $request, string $client)
    {
        return view('clients.transactions', $this->api->get("clients/{$client}/transactions", $request->only('page')) + ['id' => $client]);
    }

    public function status(Request $request, string $client)
    {
        $data = $this->api->post("clients/{$client}/status", $request->only('status', 'reason'))['data'];

        return back()->with('status', $data['status'] === 'suspended' ? 'Compte suspendu : le patient est déconnecté.' : 'Compte réactivé.');
    }

    public function credit(Request $request, string $client)
    {
        $this->api->post("clients/{$client}/credit", ['amount' => (int) $request->input('amount'), 'reason' => $request->input('reason')]);

        return back()->with('status', number_format((int) $request->input('amount'), 0, ',', ' ').' F crédités. Le patient est notifié.');
    }
}
