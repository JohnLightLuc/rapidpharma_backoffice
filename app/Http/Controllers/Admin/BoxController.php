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

    public function index()
    {
        $result = $this->api->get('boxes');

        return view('boxes.index', [
            'boxes' => $result['data'],
            'counts' => $result['counts'],
            'markers' => collect($result['data'])->filter(fn ($b) => $b['pharmacy']['lat'] !== null)->map(fn ($b) => [
                'code' => $b['code'], 'name' => $b['pharmacy']['name'], 'lat' => $b['pharmacy']['lat'], 'lng' => $b['pharmacy']['lng'],
                'fill' => $b['fill_percent'], 'to_empty' => $b['to_empty'], 'status' => $b['status'], 'url' => route('admin.boxes.show', $b['code']),
            ])->values(),
        ]);
    }

    public function create()
    {
        // Une seule box par pharmacie : seules les pharmacies actives sans box sont proposées.
        $pharmacies = collect($this->api->all('pharmacies', ['status' => 'active']))->whereNull('box')->sortBy('name')->values();

        return view('boxes.create', ['pharmacies' => $pharmacies]);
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

        return redirect()->route('admin.boxes.show', $box['code'])->with('status', $message);
    }

    public function show(Request $request, string $box)
    {
        return view('boxes.show', [
            'box' => $this->api->get("boxes/{$box}")['data'],
            'deposits' => $this->api->get("boxes/{$box}/deposits", $request->only('page')),
            'collections' => $this->api->get("boxes/{$box}/collections")['data'],
        ]);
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
