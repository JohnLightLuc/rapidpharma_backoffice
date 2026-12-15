<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Informations de l'entreprise que lisent les applications : contacts, réseaux, stores, textes légaux. */
class CompanyController extends Controller
{
    /** Champs par carte : clé => [libellé, type, indication]. */
    public const CARDS = [
        ['Entreprise', 'business', 'Affichés dans « À propos » des applications.', [
            'name' => ['Nom commercial', 'text', null],
            'legal_name' => ['Raison sociale', 'text', null],
            'rccm' => ['RCCM', 'text', 'Ex. CI-ABJ-2026-B-12345'],
            'address' => ['Adresse', 'text', null],
        ]],
        ['Contact', 'support_agent', 'Boutons « Appeler », « WhatsApp » et « E-mail » des applications. Vide : le bouton est masqué.', [
            'email' => ['E-mail', 'email', null],
            'phone' => ['Téléphone', 'tel', 'Ex. +225 07 00 00 00 00'],
            'whatsapp' => ['WhatsApp', 'tel', 'Numéro au format international'],
            'hours' => ['Horaires du support', 'text', 'Ex. Lun–Sam, 8h–20h'],
        ]],
        ['Réseaux sociaux', 'share', 'Liens complets, en https://.', [
            'facebook' => ['Facebook', 'url', null],
            'instagram' => ['Instagram', 'url', null],
            'linkedin' => ['LinkedIn', 'url', null],
        ]],
        ['Applications', 'install_mobile', 'Liens des stores, pour inviter à installer ou mettre à jour.', [
            'client_ios' => ['Patient · App Store', 'url', null],
            'client_android' => ['Patient · Google Play', 'url', null],
            'pharmacy_ios' => ['Pharmacie · App Store', 'url', null],
            'pharmacy_android' => ['Pharmacie · Google Play', 'url', null],
        ]],
        ['Textes légaux', 'gavel', 'Pages de la landing page, ouvertes dans les applications.', [
            'terms_url' => ["Conditions d'utilisation (CGU)", 'url', null],
            'privacy_url' => ['Politique de confidentialité', 'url', null],
            'legal_url' => ['Mentions légales', 'url', null],
            'terms_version' => ['Version des CGU en vigueur', 'date', 'La changer fait accepter de nouveau les CGU dans les applications'],
        ]],
    ];

    public function __construct(private ApiClient $api) {}

    public function edit()
    {
        return view('company.edit', $this->api->get('company')['data'] + ['cards' => self::CARDS]);
    }

    public function update(Request $request)
    {
        $keys = collect(self::CARDS)->flatMap(fn ($card) => array_keys($card[3]));
        $this->api->put('company', $keys->mapWithKeys(fn ($key) => [$key => $request->filled($key) ? trim($request->input($key)) : null])->all());

        return back()->with('status', "Informations de l'entreprise enregistrées.");
    }
}
