<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Référentiel des assurances, mutuelles, gestionnaires et bons. Les ajouts des applications sont contrôlés ici. */
class OrganismeController extends Controller
{
    public const TYPES = ['assurance' => 'Assurance', 'mutuelle' => 'Mutuelle', 'gestionnaire' => 'Gestionnaire', 'bon' => 'Bon de prise en charge'];

    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $filters = array_filter($request->only('status', 'type', 'q'));
        $result = $this->api->get('organismes', $filters);
        $targets = ($filters['status'] ?? null) === 'ok' ? $result['data'] : $this->api->get('organismes', ['status' => 'ok'])['data'];

        return view('organismes.index', $result + [
            'status' => $filters['status'] ?? null,
            'types' => self::TYPES,
            'targets' => $targets,
        ]);
    }

    public function store(Request $request)
    {
        $o = $this->api->post('organismes', array_filter($request->only('name', 'sigle', 'type')))['data'];

        return back()->with('status', "{$o['name']} ajouté au référentiel.");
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
