<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Services\AuditService;
use App\Services\WalletService;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $q = Client::query()->withCount('searches');
        if ($s = $request->get('q')) {
            $q->where(fn ($w) => $w->where('public_id', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")->orWhere('nom', 'like', "%$s%")->orWhere('prenoms', 'like', "%$s%"));
        }

        return view('clients.index', ['clients' => $q->latest()->paginate(25)->withQueryString()]);
    }

    public function show(Client $client)
    {
        return view('clients.show', [
            'c' => $client->load('addresses', 'organismes'),
            'subscription' => $client->activeSubscription(),
            'transactions' => $client->walletTransactions()->latest()->limit(15)->get(),
            'searches' => $client->searches()->latest()->limit(10)->get(),
        ]);
    }

    public function status(Request $request, Client $client)
    {
        $client->update(['status' => $request->validate(['status' => ['required', 'in:active,suspended']])['status']]);
        AuditService::log('Client · '.$client->status, $client->public_id);

        return back();
    }

    public function credit(Request $request, Client $client, WalletService $wallet)
    {
        $data = $request->validate(['amount' => ['required', 'integer', 'min:100', 'max:10000'], 'reason' => ['required', 'string', 'max:200']]);
        $wallet->credit($client, $data['amount'], $data['reason']);
        AuditService::log('Crédit porte-monnaie', $client->public_id, $data);

        return back()->with('status', number_format($data['amount'], 0, ',', ' ').' F crédités.');
    }
}
