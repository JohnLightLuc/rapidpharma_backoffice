<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Tarifs des recherches, des réservations et des abonnements. Ils s'appliquent aux nouvelles opérations. */
class PricingController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function edit()
    {
        return view('pricing.edit', ['t' => $this->api->get('pricing')['data']]);
    }

    public function update(Request $request)
    {
        $int = fn ($v) => is_numeric($v) ? (int) $v : $v;
        $this->api->put('pricing', [
            'search_price' => $int($request->input('search_price')),
            ...($request->filled('recharge_min') ? ['recharge_min' => $int($request->input('recharge_min'))] : []),
            'reservation' => [
                'enabled' => $request->boolean('reservation.enabled'),
                'fee' => $int($request->input('reservation.fee')),
                'pharmacy_share' => $int($request->input('reservation.pharmacy_share')),
                'hold_hours' => $int($request->input('reservation.hold_hours')),
            ],
            'plans' => collect($request->input('plans', []))->map(fn ($p) => ['price' => $int($p['price'] ?? null)])->all(),
        ]);

        return back()->with('status', 'Tarifs enregistrés. Ils s\'appliquent aux nouvelles opérations.');
    }
}
