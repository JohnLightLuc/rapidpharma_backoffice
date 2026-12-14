<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Api\Dashboard;
use App\Http\Controllers\Controller;
use App\Support\SheetReader;
use Illuminate\Http\Request;

/** Dossiers d'inscription des pharmacies (RG-20 à RG-23). Les règles sont appliquées par l'API. */
class KycController extends Controller
{
    public function __construct(private ApiClient $api) {}

    /** Liste d'une catégorie de dossiers, avec le premier ouvert à droite. */
    public function index(Request $request)
    {
        $filters = $request->only('status', 'q', 'page');
        $list = $this->api->get('applications', $filters);
        $first = $list['data'][0]['code'] ?? null;

        return view('kyc.index', $list + [
            'status' => $filters['status'] ?? 'pending',
            'p' => $first ? $this->api->get("applications/{$first}")['data'] : null,
        ]);
    }

    /** Un dossier ouvert, à côté des autres dossiers de sa catégorie. */
    public function show(Request $request, string $code)
    {
        $p = $this->api->get("applications/{$code}")['data'];
        $status = $p['status'] === 'rejected' || $p['status'] === 'active' ? $p['status'] : $p['status'];
        $list = $this->api->get('applications', ['status' => $status] + $request->only('q', 'page'));

        return view('kyc.index', $list + ['status' => $status, 'p' => $p]);
    }

    /** Le lien d'une pièce n'est valable que 15 minutes : on en demande un neuf à chaque ouverture. */
    public function document(string $code, string $type)
    {
        $documents = $this->api->get("applications/{$code}")['data']['documents'];
        $url = collect($documents)->firstWhere('type', $type)['url'] ?? null;
        abort_unless($url, 404);

        return redirect()->away($url);
    }

    /** Valider, refuser (avec le motif montré au titulaire) ou demander une pièce facultative non envoyée. */
    public function check(Request $request, string $code, string $type)
    {
        $data = $request->validate(['check' => ['required', 'in:pending,ok,ko'], 'note' => ['nullable', 'string', 'max:300']]);
        $this->api->put("applications/{$code}/documents/{$type}", array_filter($data, fn ($v) => $v !== null));

        return redirect()->route('admin.kyc.show', $code)->with('status', $data['check'] === 'ko' ? 'Pièce refusée : le motif sera transmis avec la demande de complément.' : 'Vérification enregistrée.');
    }

    /** Modèle de la liste officielle des officines. */
    public function officialTemplate()
    {
        return response()->streamDownload(function () {
            echo "\xEF\xBB\xBFAutorisation;Nom;Commune;Quartier;Titulaire\nAO/MSHP/2019/0447;Pharmacie Keneya;Yopougon;Selmer;Dr Coulibaly Mariam\n";
        }, 'modele_liste_officielle_officines.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Import de la liste officielle (Excel ou CSV) : elle remplace la précédente. */
    public function officialImport(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'max:8192', 'extensions:csv,txt,xlsx']], ['file.extensions' => 'Envoyez un fichier Excel (.xlsx) ou CSV.']);
        $rows = [];
        $invalid = 0;
        foreach (SheetReader::rows($request->file('file')) as $i => $row) {
            [$agrement, $name, $commune, $quartier, $titulaire] = array_map(fn ($v) => trim((string) $v), array_pad($row, 5, ''));
            if ($i === 0 && str_starts_with(mb_strtolower($agrement), 'autorisation')) {
                continue;
            }
            if ($agrement === '' || mb_strlen($name) < 2) {
                $invalid++;

                continue;
            }
            $rows[] = array_filter(compact('agrement', 'name', 'commune', 'quartier', 'titulaire'), fn ($v) => $v !== '');
        }
        if (! $rows) {
            return back()->withErrors(['file' => 'Aucune officine lisible dans ce fichier : vérifiez les colonnes Autorisation et Nom.']);
        }
        $count = $this->api->post('official-pharmacies', ['rows' => $rows])['data']['count'];

        return back()->with('status', "Liste officielle importée : {$count} officine".($count > 1 ? 's' : '').($invalid ? " ({$invalid} ligne".($invalid > 1 ? 's' : '').' ignorée'.($invalid > 1 ? 's' : '').')' : '').'.');
    }

    public function decide(Request $request, string $code, Dashboard $dashboard)
    {
        $result = $this->api->post("applications/{$code}/decision", $request->only('decision', 'reason'));
        $dashboard->forgetBadges();
        $message = 'Décision enregistrée pour '.$result['data']['name'].'. ';
        $message .= $result['notified'] ? 'Le titulaire est prévenu par SMS.' : "Le SMS n'est pas parti : prévenez le titulaire par téléphone.";

        return redirect()->route('admin.kyc.index')->with('status', $message);
    }
}
