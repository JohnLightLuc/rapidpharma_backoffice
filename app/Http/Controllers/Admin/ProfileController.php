<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Profil de l'administrateur connecté : informations, connexion, notifications et sessions. */
class ProfileController extends Controller
{
    public const TABS = [
        'info' => ['person', 'Mon profil'],
        'securite' => ['lock', 'Sécurité et connexion'],
        'notifications' => ['notifications', 'Notifications'],
        'sessions' => ['devices', 'Sessions actives'],
    ];

    /** Préférences de la maquette : clé de l'API, libellé, précision. */
    public const PREFERENCES = [
        'kyc' => ['Nouveaux dossiers KYC', 'Dès qu’une officine soumet son inscription ou un complément'],
        'recl' => ['Réclamations et signalements', 'À la réception d’un ticket ou d’un message du site'],
        'garde' => ['Planning de garde', 'Alerte 5 jours avant la fin du mois si le suivant n’est pas publié'],
        'pay' => ['Échecs de paiement', 'Au-delà de 5 % sur une heure'],
        'digest' => ['Synthèse quotidienne', 'Chaque matin à 08 h par e-mail'],
    ];

    public function __construct(private ApiClient $api) {}

    public function show(Request $request)
    {
        $tab = array_key_exists($request->query('onglet'), self::TABS) ? $request->query('onglet') : 'info';

        return view('profile', ['tab' => $tab, 'tabs' => self::TABS, 'prefs' => self::PREFERENCES, 'me' => auth('admin')->user(), 'profile' => $this->api->get('profile')['data']]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'min:2', 'max:120'], 'phone' => ['nullable', 'string', 'max:20']]);

        return $this->send(fn () => $this->api->patch('profile', ['name' => $data['name'], 'phone' => $data['phone'] ?? null]), 'info', 'Profil enregistré.');
    }

    public function preferences(Request $request)
    {
        $prefs = collect(self::PREFERENCES)->mapWithKeys(fn ($p, $k) => [$k => $request->boolean("prefs.{$k}")])->all();

        return $this->send(fn () => $this->api->patch('profile', ['notification_prefs' => $prefs]), 'notifications', 'Préférences enregistrées.');
    }

    public function revoke(int $session)
    {
        return $this->send(fn () => $this->api->delete("profile/sessions/{$session}"), 'sessions', 'Session déconnectée.');
    }

    public function revokeOthers()
    {
        return $this->send(fn () => $this->api->delete('profile/sessions'), 'sessions', 'Les autres sessions sont déconnectées.');
    }

    /** Une erreur de l'API revient sur la page avec son message (ApiException::render). */
    private function send(callable $call, string $tab, string $done)
    {
        $call();

        return redirect()->route('admin.profile', ['onglet' => $tab])->with('status', $done);
    }
}
