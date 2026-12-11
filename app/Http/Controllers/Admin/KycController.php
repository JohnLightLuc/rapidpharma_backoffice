<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Api\Dashboard;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Dossiers d'inscription des pharmacies (RG-20 à RG-23). Les règles sont appliquées par l'API. */
class KycController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $filters = $request->only('status', 'q', 'page');

        return view('kyc.index', $this->api->get('applications', $filters) + ['status' => $filters['status'] ?? 'pending']);
    }

    public function show(string $code)
    {
        return view('kyc.show', ['p' => $this->api->get("applications/{$code}")['data']]);
    }

    /** Le lien d'une pièce n'est valable que 15 minutes : on en demande un neuf à chaque ouverture. */
    public function document(string $code, string $type)
    {
        $documents = $this->api->get("applications/{$code}")['data']['documents'];
        $url = collect($documents)->firstWhere('type', $type)['url'] ?? null;
        abort_unless($url, 404);

        return redirect()->away($url);
    }

    public function check(Request $request, string $code, string $type)
    {
        $this->api->put("applications/{$code}/documents/{$type}", $request->only('check'));

        return redirect()->route('admin.kyc.show', $code)->with('status', 'Vérification enregistrée.');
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
