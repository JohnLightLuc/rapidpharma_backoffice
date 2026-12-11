<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Pharmacies validées. Les dossiers en cours ou refusés sont dans les inscriptions. */
class PharmacyController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $filters = $request->only('status', 'q', 'page');

        return view('pharmacies.index', $this->api->get('pharmacies', $filters) + ['status' => $filters['status'] ?? null]);
    }

    public function show(string $code)
    {
        $result = $this->api->get("pharmacies/{$code}");

        return view('pharmacies.show', ['p' => $result['data'], 'stats' => $result['stats']]);
    }

    public function activity(Request $request, string $code)
    {
        return view('pharmacies.activity', $this->api->get("pharmacies/{$code}/activity", $request->only('q', 'page')) + ['code' => $code]);
    }

    public function status(Request $request, string $code)
    {
        $this->api->post("pharmacies/{$code}/status", $request->only('status', 'reason'));

        return redirect()->route('admin.pharmacies.show', $code)->with('status', 'Statut mis à jour. Le titulaire est notifié.');
    }
}
