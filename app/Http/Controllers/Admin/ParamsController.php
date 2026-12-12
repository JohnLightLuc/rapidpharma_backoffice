<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Paramètres des recherches. Le prix d'une recherche se règle dans la tarification. */
class ParamsController extends Controller
{
    public const FIELDS = [
        'radius_default' => ['Rayon proposé (km)', 0.5, 20, 0.5],
        'radius_max' => ['Rayon maximal (km)', 0.5, 30, 0.5],
        'response_timeout' => ['Délai de réponse des pharmacies (min)', 5, 240, 1],
        'code_validity_hours' => ["Validité d'un code de recherche (h)", 1, 72, 1],
        'unanswered_alert_after' => ['Requêtes sans réponse de suite avant une alerte', 1, 50, 1],
    ];

    public function __construct(private ApiClient $api) {}

    public function edit()
    {
        return view('params.edit', $this->api->get('params')['data'] + ['fields' => self::FIELDS]);
    }

    public function update(Request $request)
    {
        $values = collect(self::FIELDS)->map(fn ($f, $key) => is_numeric($v = $request->input($key)) ? $v + 0 : $v)->all();
        $this->api->put('params', $values);

        return back()->with('status', 'Paramètres enregistrés.');
    }
}
