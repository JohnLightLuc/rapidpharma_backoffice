<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditService;
use Illuminate\Http\Request;

class PricingController extends Controller
{
    public function edit()
    {
        return view('pricing.edit', [
            'searchPrice' => Setting::get('search_price', config('rapidpharma.search_price')),
            'reservation' => Setting::get('reservation', config('rapidpharma.reservation')),
            'plans' => Setting::get('plans', config('rapidpharma.plans')),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'search_price' => ['required', 'integer', 'min:0'],
            'reservation.fee' => ['required', 'integer', 'min:0'], // montant fixe, jamais un pourcentage
            'reservation.hold_hours' => ['required', 'integer', 'min:1', 'max:48'],
            'plans.*.price' => ['required', 'integer', 'min:0'],
        ]);
        $id = auth('admin')->id();
        Setting::put('search_price', (int) $data['search_price'], $id);
        Setting::put('reservation', array_merge(config('rapidpharma.reservation'), $data['reservation']), $id);
        $plans = config('rapidpharma.plans');
        foreach ($data['plans'] ?? [] as $k => $p) {
            $plans[$k]['price'] = (int) $p['price'];
        }
        Setting::put('plans', $plans, $id);
        AuditService::log('Tarification modifiée', null, $data);

        return back()->with('status', 'Tarifs enregistrés. Applicables aux nouvelles opérations.');
    }
}
