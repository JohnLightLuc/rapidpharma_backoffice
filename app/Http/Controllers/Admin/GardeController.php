<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Planning des gardes par mois : brouillon, puis publié dans les applications. */
class GardeController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $month = preg_match('/\A\d{4}-(0[1-9]|1[0-2])\z/', (string) $request->get('month')) ? $request->get('month') : now()->addMonth()->format('Y-m');
        $planning = $this->api->get("garde/{$month}")['data'];

        return view('garde.index', [
            'month' => $month,
            'label' => Carbon::createFromFormat('!Y-m', $month)->locale('fr')->translatedFormat('F Y'),
            'previous' => Carbon::createFromFormat('!Y-m', $month)->subMonth()->format('Y-m'),
            'next' => Carbon::createFromFormat('!Y-m', $month)->addMonth()->format('Y-m'),
            'planning' => $planning,
            'pharmacies' => auth('admin')->user()->canWrite('garde') ? $this->api->all('pharmacies', ['status' => 'active']) : [],
        ]);
    }

    public function save(Request $request, string $month)
    {
        // Chaque semaine du formulaire est envoyée, même vide : une semaine vidée retire ses pharmacies.
        $weeks = collect($request->input('weeks', []))->map(fn ($codes) => array_values(array_filter((array) $codes)));
        $this->api->put("garde/{$month}", ['weeks' => $weeks->all()]);

        return back()->with('status', 'Planning enregistré.');
    }

    public function publish(string $month)
    {
        $this->api->post("garde/{$month}/publish");

        return back()->with('status', 'Planning publié : visible dans les applications. Les pharmacies de garde sont notifiées.');
    }
}
