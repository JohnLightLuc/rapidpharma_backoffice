<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Patients vus par le support. Les données de santé n'y figurent pas. */
class ClientController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $filters = $request->only('status', 'q', 'page');

        return view('clients.index', $this->api->get('clients', $filters) + ['status' => $filters['status'] ?? null]);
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
