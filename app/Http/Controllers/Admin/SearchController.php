<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Admin\Concerns\ExportsCsv;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Recherches des patients. L'ordonnance et la photo du bon ne sont jamais montrées. */
class SearchController extends Controller
{
    use ExportsCsv;

    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $filters = array_filter($request->only('status', 'q', 'pharmacy', 'from', 'to', 'page'), fn ($v) => $v !== null && $v !== '');

        return view('searches.index', $this->api->get('searches', $filters) + ['status' => $filters['status'] ?? null]);
    }

    /** Export sans patient : référence, officine qui a remis le code, demande, diffusion, réponses, paiement, statut. */
    public function export(Request $request)
    {
        $rows = array_map(fn ($s) => [$s['ref'], substr($s['created_at'], 0, 16), $s['issuer']['name'] ?? '', $s['mode'], $s['pharmacies'], $s['responses'], $s['first_answer_seconds'] ?? '', $s['cost'], $s['status']],
            $this->api->all('searches', array_filter($request->only('status', 'q', 'pharmacy', 'from', 'to')), 20));

        return $this->csv('recherches', ['Référence', 'Date', 'Code remis par', 'Demande', 'Officines', 'Réponses', 'Première réponse (s)', 'Payé (F)', 'Statut'], $rows);
    }

    public function close(string $search)
    {
        $this->api->post("searches/{$search}/close");

        return back()->with('status', 'Recherche clôturée.');
    }

    public function show(string $search)
    {
        return view('searches.show', ['s' => $this->api->get("searches/{$search}")['data']]);
    }

    public function recredit(string $search)
    {
        $s = $this->api->post("searches/{$search}/recredit")['data'];

        return back()->with('status', "{$s['cost']} F recrédités au patient. Il est notifié.");
    }
}
