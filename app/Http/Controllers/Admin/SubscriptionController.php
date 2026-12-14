<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Admin\Concerns\ExportsCsv;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Formules d'abonnement (prix, durée, services, suspension) et abonnés. Le patient souscrit depuis l'application. */
class SubscriptionController extends Controller
{
    use ExportsCsv;

    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $filters = array_filter($request->only('status', 'plan', 'page'));

        return view('subscriptions.index', $this->api->get('subscriptions', $filters) + ['status' => $filters['status'] ?? null]);
    }

    public function plan(Request $request, string $plan)
    {
        $data = $request->has('active')
            ? ['active' => $request->boolean('active')]
            : ['price' => (int) $request->input('price'), 'months' => (int) $request->input('months'), 'description' => (string) $request->input('description'), 'services' => (array) $request->input('services', [])];
        $p = $this->api->patch("subscriptions/plans/{$plan}", $data)['data'];

        return back()->with('status', match (true) {
            isset($data['active']) && ! $data['active'] => "Formule {$p['label']} suspendue : elle n'est plus proposée. Les abonnés en cours la gardent jusqu'à l'échéance.",
            isset($data['active']) => "Formule {$p['label']} de nouveau proposée.",
            default => "Formule {$p['label']} enregistrée.",
        });
    }

    public function storePlan(Request $request)
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:60'], 'price' => ['required', 'integer', 'min:0'], 'months' => ['required', 'integer', 'between:1,24'],
            'services' => ['required', 'array', 'min:1'], 'description' => ['nullable', 'string', 'max:300'],
        ], ['services.required' => 'Choisissez au moins un service.'], ['label' => 'nom', 'price' => 'prix', 'months' => 'durée']);
        $p = $this->api->post('subscriptions/plans', array_filter($data, fn ($v) => $v !== null))['data'];

        return back()->with('status', "Formule {$p['label']} créée : elle est proposée aux patients.");
    }

    /** Export sans nom ni téléphone. */
    public function export(Request $request)
    {
        $rows = array_map(fn ($s) => [$s['client']['id'], $s['plan'], $s['price'], $s['starts_at'], $s['ends_at'], $s['paid_with'], $s['status']],
            $this->api->all('subscriptions', array_filter($request->only('status', 'plan'))));

        return $this->csv('abonnements', ['Patient', 'Formule', 'Prix (F)', 'Début', 'Échéance', 'Moyen de paiement', 'Statut'], $rows);
    }
}
