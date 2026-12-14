<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Api\ApiException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Box de collecte des médicaments, une par pharmacie. Son adresse est celle de la pharmacie. */
class BoxController extends Controller
{
    public function __construct(private ApiClient $api) {}

    private const FILTERS = ['' => 'Toutes', 'active' => 'Actives', 'to_empty' => 'À vider', 'inactive' => 'Désactivées'];

    private const TABS = ['depots' => 'Dépôts', 'medicaments' => 'Médicaments', 'deposants' => 'Déposants'];

    /** Liste, carte et fiche de la box choisie (?box=) sur la même page, comme le KYC. */
    public function index(Request $request)
    {
        $result = $this->api->get('boxes');
        $all = collect($result['data']);
        $filter = array_key_exists((string) $request->query('filtre'), self::FILTERS) ? (string) $request->query('filtre') : '';
        $boxes = $all->filter(fn ($b) => match ($filter) {
            'active' => $b['status'] === 'active' && ! $b['to_empty'],
            'to_empty' => $b['status'] === 'active' && $b['to_empty'],
            'inactive' => $b['status'] !== 'active',
            default => true,
        })->values();

        $selected = $request->query('box');
        $tab = array_key_exists((string) $request->query('onglet'), self::TABS) ? $request->query('onglet') : 'depots';
        $detail = null;
        if ($selected && $all->contains('code', $selected)) {
            $box = $this->api->get("boxes/{$selected}")['data'];
            // Dépôts depuis la dernière collecte : ceux que la box contient encore.
            $deposits = collect($this->api->all("boxes/{$selected}/deposits", [], 5))
                ->filter(fn ($d) => ! $box['last_collected_at'] || $d['deposited_at'] > $box['last_collected_at'])->values();
            $detail = [
                'box' => $box,
                'deposits' => $deposits,
                'products' => $deposits->flatMap(fn ($d) => collect($d['items'])->map(fn ($i) => $i + ['depositor' => $d['depositor'] ?? null, 'at' => $d['deposited_at']])),
                'depositors' => $deposits->groupBy('depositor')->map(fn ($ds, $key) => [
                    'key' => $key, 'deposits' => $ds->count(), 'products' => $ds->sum(fn ($d) => count($d['items'])), 'last' => $ds->max('deposited_at'),
                ])->sortByDesc('last')->values(),
                'collections' => $this->api->get("boxes/{$selected}/collections")['data'],
            ];
        }

        return view('boxes.index', [
            'boxes' => $boxes,
            'counts' => $result['counts'],
            'summary' => $result['summary'],
            'filters' => self::FILTERS,
            'filter' => $filter,
            'tabs' => self::TABS,
            'tab' => $tab,
            'detail' => $detail,
            'adding' => $request->boolean('ajouter') && auth('admin')->user()->canWrite('boxes'),
            // Une seule box par pharmacie : seules les pharmacies actives sans box sont proposées.
            'candidates' => $request->boolean('ajouter') ? collect($this->api->all('pharmacies', ['status' => 'active']))->whereNull('box')->sortBy('name')->values() : collect(),
            'markers' => $all->filter(fn ($b) => $b['pharmacy']['lat'] !== null)->map(fn ($b) => [
                'code' => $b['code'], 'name' => $b['pharmacy']['name'], 'lat' => $b['pharmacy']['lat'], 'lng' => $b['pharmacy']['lng'],
                'fill' => $b['fill_percent'], 'to_empty' => $b['to_empty'], 'status' => $b['status'], 'url' => route('admin.boxes.index', ['box' => $b['code']]),
            ])->values(),
        ]);
    }

    public function create()
    {
        return redirect()->route('admin.boxes.index', ['ajouter' => 1]);
    }

    public function store(Request $request)
    {
        $request->validate(['photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        $box = $this->api->post('boxes', array_filter($request->only('pharmacy', 'description', 'capacity')))['data'];

        // La box existe déjà : un refus de la photo ne doit pas faire recommencer la création.
        $message = "Box {$box['code']} créée.";
        if ($request->hasFile('photo')) {
            try {
                $this->api->upload("boxes/{$box['code']}/photo", 'photo', $request->file('photo'));
            } catch (ApiException $e) {
                if ($e->endsSession()) {
                    throw $e;
                }
                $message .= " La photo n'a pas été enregistrée : {$e->getMessage()}";
            }
        }

        return redirect()->route('admin.boxes.index', ['box' => $box['code']])->with('status', $message);
    }

    public function show(string $box)
    {
        return redirect()->route('admin.boxes.index', ['box' => $box]);
    }

    /** Fiche à imprimer et coller sur la box : QR code, code et pharmacie. */
    public function print(string $box)
    {
        return view('boxes.print', ['box' => $this->api->get("boxes/{$box}")['data']]);
    }

    public function update(Request $request, string $box)
    {
        $this->api->patch("boxes/{$box}", ['description' => $request->input('description'), 'capacity' => (int) $request->input('capacity')]);

        return back()->with('status', 'Box modifiée.');
    }

    public function toggle(Request $request, string $box)
    {
        $b = $this->api->patch("boxes/{$box}", $request->only('status'))['data'];

        return back()->with('status', $b['status'] === 'active' ? 'Box activée.' : 'Box désactivée : les patients ne peuvent plus y déposer.');
    }

    public function photo(Request $request, string $box)
    {
        $request->validate(['photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        $this->api->upload("boxes/{$box}/photo", 'photo', $request->file('photo'));

        return back()->with('status', 'Photo enregistrée.');
    }

    public function collect(string $box)
    {
        $this->api->post("boxes/{$box}/collect");

        return back()->with('status', 'Collecte enregistrée : niveau remis à 0 %.');
    }
}
