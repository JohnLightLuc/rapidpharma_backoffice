<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Admin\Concerns\ExportsCsv;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Pharmacies validées. Les dossiers en cours ou refusés sont dans les inscriptions. */
class PharmacyController extends Controller
{
    use ExportsCsv;

    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $filters = $request->only('status', 'q', 'page');

        return view('pharmacies.index', $this->api->get('pharmacies', $filters) + ['status' => $filters['status'] ?? null]);
    }

    public function export(Request $request)
    {
        $rows = array_map(fn (array $x) => [$x['code'], $x['name'], $x['quartier'] ?? $x['commune'], $x['status'], $x['codes'] ?? 0, $x['requests'] ?? 0, $x['answer_rate'] ?? '', $x['avg_answer_seconds'] ?? '', $x['unanswered_streak'], $x['garde_until'] ? 'oui' : 'non'],
            $this->api->all('pharmacies', $request->only('status', 'q')));

        return $this->csv('pharmacies', ['Code', 'Officine', 'Quartier', 'Statut', 'Codes remis', 'Requêtes reçues', 'Taux de réponse (%)', 'Délai moyen (s)', 'Sans réponse de suite', 'De garde'], $rows);
    }

    public function show(string $code)
    {
        $result = $this->api->get("pharmacies/{$code}");

        return view('pharmacies.show', [
            'p' => $result['data'],
            'stats' => $result['stats'],
            'events' => array_slice($this->api->get("pharmacies/{$code}/activity")['data'], 0, 5),
        ]);
    }

    public function activity(Request $request, string $code)
    {
        return view('pharmacies.activity', $this->api->get("pharmacies/{$code}/activity", $request->only('q', 'page')) + ['code' => $code]);
    }

    public function remind(string $code)
    {
        $sms = $this->api->post("pharmacies/{$code}/remind")['data']['sms_sent'];

        return back()->with('status', $sms ? 'Relance envoyée au titulaire par SMS et dans son espace.' : 'Relance envoyée dans l’espace du titulaire. Le SMS n’a pas pu partir.');
    }

    public function status(Request $request, string $code)
    {
        $this->api->post("pharmacies/{$code}/status", $request->only('status', 'reason'));

        return redirect()->route('admin.pharmacies.show', $code)->with('status', 'Statut mis à jour. Le titulaire est notifié.');
    }
}
