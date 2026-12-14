<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Api\ApiException;
use App\Http\Controllers\Controller;
use App\Support\SheetReader;
use Illuminate\Http\Request;

/** Référentiel des assurances, mutuelles, gestionnaires et bons. Les ajouts des applications sont contrôlés ici. */
class OrganismeController extends Controller
{
    public const TYPES = ['assurance' => 'Assurance', 'mutuelle' => 'Mutuelle', 'gestionnaire' => 'Gestionnaire', 'bon' => 'Bon de prise en charge'];

    public function __construct(private ApiClient $api) {}

    private const TABS = ['ok' => 'Actifs', 'to_review' => 'À valider', 'off' => 'Désactivés', 'all' => 'Tous'];

    /** Liste, chiffres et fiche de l'organisme choisi (?id=) sur la même page. */
    public function index(Request $request)
    {
        $status = array_key_exists((string) $request->query('status', 'ok'), self::TABS) ? (string) $request->query('status', 'ok') : 'ok';
        $filters = array_filter(['status' => $status === 'all' ? null : $status, 'type' => $request->query('type'), 'q' => $request->query('q')]);
        $result = $this->api->get('organismes', $filters);
        $list = collect($result['data'])->sortBy([['pharmacies', 'desc'], ['clients', 'desc'], ['name', 'asc']])->values();
        $id = (int) $request->query('id') ?: ($list->first()['id'] ?? null);

        return view('organismes.index', [
            'list' => $list,
            'counts' => $result['counts'],
            'summary' => $result['summary'],
            'status' => $status,
            'tabs' => self::TABS,
            'types' => self::TYPES,
            'detail' => $id ? $this->api->get("organismes/{$id}")['data'] : null,
            'view' => $request->query('voir') === 'clients' ? 'clients' : 'pharmacies',
            'targets' => collect($status === 'ok' ? $result['data'] : $this->api->get('organismes', ['status' => 'ok'])['data'])->sortBy('name')->values(),
        ]);
    }

    /** Modèle à remplir pour l'import. */
    public function template()
    {
        return response()->streamDownload(function () {
            echo "\xEF\xBB\xBFNom;Sigle;Type\nAllianz Côte d'Ivoire;;Assurance\nMutuelle générale des fonctionnaires;MUGEF-CI;Mutuelle\n";
        }, 'modele_referentiel_organismes.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Import Excel ou CSV : colonnes Nom, Sigle, Type. Les organismes déjà présents sont ignorés. */
    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'max:4096', 'extensions:csv,txt,xlsx']], ['file.extensions' => 'Envoyez un fichier Excel (.xlsx) ou CSV.']);
        $types = collect(self::TYPES)->mapWithKeys(fn ($l, $k) => [mb_strtolower($l) => $k, $k => $k])->put('bon', 'bon')->put('gestionnaire de santé', 'gestionnaire');
        [$added, $existing, $invalid] = [0, 0, 0];
        foreach (SheetReader::rows($request->file('file')) as $i => $row) {
            [$name, $sigle, $type] = array_pad($row, 3, '');
            if ($i === 0 && mb_strtolower($name) === 'nom') {
                continue;
            }
            $type = $types[mb_strtolower(trim($type))] ?? null;
            if (mb_strlen($name) < 2 || ! $type) {
                $invalid++;

                continue;
            }
            try {
                $this->api->post('organismes', array_filter(['name' => $name, 'sigle' => $sigle ?: null, 'type' => $type]));
                $added++;
            } catch (ApiException $e) {
                if ($e->endsSession()) {
                    throw $e;
                }
                $e->status === 409 ? $existing++ : $invalid++;
            }
        }

        return redirect()->route('admin.organismes.index')->with('status', "Import terminé : {$added} ajouté(s), {$existing} déjà présent(s)".($invalid ? ", {$invalid} ligne(s) ignorée(s) (nom ou type manquant)" : '').'.');
    }

    public function store(Request $request)
    {
        $o = $this->api->post('organismes', array_filter($request->only('name', 'sigle', 'type')))['data'];

        return redirect()->route('admin.organismes.index', ['id' => $o['id']])->with('status', "{$o['name']} ajouté au référentiel.");
    }

    public function update(Request $request, int $organisme)
    {
        $o = $this->api->patch("organismes/{$organisme}", $request->only('name', 'sigle', 'type'))['data'];

        return back()->with('status', "{$o['name']} modifié.");
    }

    /** Valider ou réactiver (`ok`), désactiver (`off`). */
    public function status(Request $request, int $organisme)
    {
        $o = $this->api->patch("organismes/{$organisme}", $request->only('status'))['data'];

        return back()->with('status', $o['status'] === 'off' ? "{$o['name']} désactivé : il n'est plus proposé dans les applications." : "{$o['name']} validé.");
    }

    public function merge(Request $request, int $organisme)
    {
        $target = $this->api->post("organismes/{$organisme}/merge", ['target_id' => (int) $request->input('target_id')])['data'];

        return back()->with('status', "Fusionné dans {$target['name']}.");
    }

    public function reject(int $organisme)
    {
        $this->api->post("organismes/{$organisme}/reject");

        return back()->with('status', 'Organisme rejeté : il est retiré des pharmacies et des patients qui l\'avaient choisi.');
    }
}
