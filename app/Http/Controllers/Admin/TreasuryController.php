<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Trésorerie du mois : encaissements, revenus de RapidPharma et part due aux pharmacies. */
class TreasuryController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $month = preg_match('/\A\d{4}-(0[1-9]|1[0-2])\z/', (string) $request->get('month')) ? $request->get('month') : now()->format('Y-m');
        $start = Carbon::createFromFormat('!Y-m', $month);

        return view('treasury.index', [
            't' => $this->api->get('treasury', ['month' => $month])['data'],
            'label' => $start->locale('fr')->translatedFormat('F Y'),
            'previous' => $start->copy()->subMonth()->format('Y-m'),
            'next' => $start->copy()->addMonth()->format('Y-m'),
        ]);
    }
}
