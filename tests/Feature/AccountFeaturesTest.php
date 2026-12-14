<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Cloche, profil, pièces KYC, liste officielle, virements et nouvelle formule. */
class AccountFeaturesTest extends TestCase
{
    private const ID = '9b1d2c3e-4f50-4a6b-8c7d-9e0f1a2b3c4d';

    public function test_the_bell_lists_my_notifications_and_opens_the_screen(): void
    {
        $this->signIn();
        $this->api['GET notifications'] = [200, ['data' => [
            ['id' => self::ID, 'category' => 'kyc', 'tab' => 'off', 'title' => 'Nouvelle inscription · Pharmacie Keneya', 'sub' => 'Dossier OFF-0287', 'link' => ['screen' => 'kyc', 'ref' => 'OFF-0287'], 'read' => false, 'today' => true, 'created_at' => now()->subMinutes(12)->toIso8601String()],
        ], 'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 1], 'counts' => ['all' => 1, 'unread' => 1, 'off' => 1, 'sup' => 0, 'fin' => 0]]];
        $this->get(route('admin.profile'))->assertOk()->assertSee('Nouvelle inscription · Pharmacie Keneya')->assertSee('Il y a 12 min')->assertSee('1 non lue')
            ->assertSee('data-notif-tab="fin"', false)->assertSee('Tout marquer comme lu');

        $this->api['POST notifications/'.self::ID.'/read'] = [200, ['data' => ['id' => self::ID, 'link' => ['screen' => 'kyc', 'ref' => 'OFF-0287'], 'read' => true]]];
        $this->get(route('admin.notifications.open', self::ID))->assertRedirect(route('admin.kyc.show', 'OFF-0287'));
        $this->api['POST notifications/read'] = [200, ['data' => ['marked' => 1]]];
        $this->from(route('admin.profile'))->post(route('admin.notifications.read-all'))->assertRedirect(route('admin.profile'));
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), 'notifications/read'));
    }

    public function test_profile_edits_name_preferences_and_sessions(): void
    {
        $this->signIn('support');
        $this->api['GET profile'] = [200, ['data' => $this->account('support') + [
            'notification_prefs' => ['kyc' => true, 'recl' => true, 'garde' => true, 'pay' => false, 'digest' => true],
            'sessions' => [
                ['id' => 2, 'current' => true, 'device' => ['label' => 'Chrome · macOS', 'kind' => 'laptop'], 'ip' => '41.202.10.5', 'created_at' => now()->toIso8601String(), 'last_used_at' => now()->toIso8601String()],
                ['id' => 1, 'current' => false, 'device' => ['label' => 'Safari · iPhone', 'kind' => 'phone'], 'ip' => '41.202.10.6', 'created_at' => now()->subHours(3)->toIso8601String(), 'last_used_at' => now()->subHours(3)->toIso8601String()],
            ],
        ]]];
        $this->get(route('admin.profile'))->assertOk()->assertSee('name="name"', false)->assertSee('name="phone"', false);
        $this->get(route('admin.profile', ['onglet' => 'notifications']))->assertOk()->assertSee('Échecs de paiement')->assertSee('name="prefs[digest]"', false);
        $this->get(route('admin.profile', ['onglet' => 'sessions']))->assertOk()->assertSee('Safari · iPhone')->assertSee('il y a 3 h')->assertSee('Déconnecter les autres');

        $this->api['PATCH profile'] = [200, ['data' => []]];
        $this->post(route('admin.profile.update'), ['name' => 'Yao Serge', 'phone' => '0707070707'])->assertRedirect(route('admin.profile', ['onglet' => 'info']));
        $this->post(route('admin.profile.preferences'), ['prefs' => ['kyc' => '1', 'pay' => '1']])->assertRedirect(route('admin.profile', ['onglet' => 'notifications']));
        Http::assertSent(fn (Request $r) => $r->method() === 'PATCH' && $r->data() === ['notification_prefs' => ['kyc' => true, 'recl' => false, 'garde' => false, 'pay' => true, 'digest' => false]]);

        $this->api['DELETE profile/sessions/1'] = [204, []];
        $this->post(route('admin.profile.sessions.revoke', 1))->assertRedirect(route('admin.profile', ['onglet' => 'sessions']))->assertSessionHas('status', 'Session déconnectée.');
    }

    public function test_a_piece_is_refused_with_a_reason_and_the_official_list_is_imported(): void
    {
        $this->signIn('ref');
        $this->api['PUT applications/OFF-0200/documents/rccm'] = [200, ['data' => []]];
        $this->post(route('admin.kyc.check', ['OFF-0200', 'rccm']), ['check' => 'ko', 'note' => 'Extrait de moins de 3 mois'])->assertRedirect(route('admin.kyc.show', 'OFF-0200'));
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r->data() === ['check' => 'ko', 'note' => 'Extrait de moins de 3 mois']);

        $this->api['POST official-pharmacies'] = [200, ['data' => ['count' => 2, 'updated_at' => now()->toIso8601String()]]];
        $csv = UploadedFile::fake()->createWithContent('liste.csv', "Autorisation;Nom;Commune;Quartier;Titulaire\nAO/1;Pharmacie A;Yopougon;Selmer;Dr A\nAO/2;Pharmacie B;;;\n;Sans numéro;;;\n");
        $this->from(route('admin.kyc.index'))->post(route('admin.kyc.official.import'), ['file' => $csv])->assertRedirect(route('admin.kyc.index'))
            ->assertSessionHas('status', 'Liste officielle importée : 2 officines (1 ligne ignorée).');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'official-pharmacies') && $r->data() === ['rows' => [
            ['agrement' => 'AO/1', 'name' => 'Pharmacie A', 'commune' => 'Yopougon', 'quartier' => 'Selmer', 'titulaire' => 'Dr A'], ['agrement' => 'AO/2', 'name' => 'Pharmacie B'],
        ]]);
    }

    public function test_a_payout_is_requested_then_executed_and_a_plan_is_created(): void
    {
        $this->signIn();
        $this->api['GET treasury/payouts'][1]['balance']['available'] = 220861;
        $this->api['GET treasury/payouts'][1]['data'] = [['ref' => 'VIR-2612-0003', 'amount' => 60000, 'status' => 'requested', 'note' => null, 'bank_reference' => null, 'requested_by' => 'Aïcha Koffi', 'handled_by' => null, 'created_at' => now()->toIso8601String(), 'paid_at' => null]];
        $this->get(route('admin.treasury.index'))->assertOk()->assertSee('Reversements vers SKATCHI SARL')->assertSee('220 861 F')->assertSee('VIR-2612-0003')->assertSee('data-open="#payout-new"', false);

        $this->api['POST treasury/payouts'] = [201, ['data' => ['ref' => 'VIR-2612-0004']]];
        $this->from(route('admin.treasury.index'))->post(route('admin.treasury.payouts.store'), ['amount' => 100000])->assertSessionHas('status', 'Demande de virement VIR-2612-0004 enregistrée.');
        $this->api['POST treasury/payouts/VIR-2612-0003/paid'] = [200, ['data' => []]];
        $this->from(route('admin.treasury.index'))->post(route('admin.treasury.payouts.paid', 'VIR-2612-0003'), ['bank_reference' => 'SGBCI-1'])->assertSessionHas('status', 'Virement VIR-2612-0003 marqué exécuté.');

        $this->api['POST subscriptions/plans'] = [201, ['data' => ['key' => 'semestriel', 'label' => 'Semestriel']]];
        $this->from(route('admin.subscriptions.index'))->post(route('admin.subscriptions.plans.store'), ['label' => 'Semestriel', 'price' => 2200, 'months' => 6, 'services' => ['recherche']])
            ->assertSessionHas('status', 'Formule Semestriel créée : elle est proposée aux patients.');
        $this->from(route('admin.subscriptions.index'))->post(route('admin.subscriptions.plans.store'), ['label' => 'X', 'price' => 1, 'months' => 6])->assertSessionHasErrors('services');
    }
}
