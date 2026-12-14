<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Messages du formulaire de la landing page, traités par le support. */
class ContactMessageTest extends TestCase
{
    private function message(array $data = []): array
    {
        return $data + [
            'ref' => 'CT-2612-04821', 'name' => 'Aya <Kouassi>', 'contact' => '07 00 00 00 01', 'contact_type' => 'phone', 'profile' => 'pharmacie',
            'excerpt' => 'Je voudrais inscrire ma pharmacie…', 'status' => 'new', 'assignee' => null,
            'created_at' => '2026-12-12T10:00:00+00:00', 'handled_at' => null,
            'message' => "Je voudrais inscrire ma pharmacie à Bouaké.\nMerci.", 'note' => null,
        ];
    }

    private function formOptions(): array
    {
        return ['data' => [
            'statuses' => ['new' => 'Nouveau', 'in_progress' => 'En cours', 'done' => 'Traité'],
            'profiles' => ['patient' => 'Patient', 'pharmacie' => 'Pharmacie', 'partenaire' => 'Partenaire', 'autre' => 'Autre'],
            'assignees' => [['id' => 9001, 'name' => 'Aïcha Koffi'], ['id' => 9002, 'name' => 'Moussa Traoré']],
        ]];
    }

    public function test_liste_avec_filtres(): void
    {
        $this->signIn('support');
        $this->api['GET contact-messages'] = [200, ['data' => [$this->message()], 'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 1], 'counts' => ['new' => 3, 'in_progress' => 2, 'unassigned' => 4]]];

        $this->get(route('admin.contact-messages.index'))->assertOk()
            ->assertSeeInOrder(['Messages du site', '3', '2', '4', 'CT-2612-04821', 'Aya &lt;Kouassi&gt;', 'Pharmacie', 'Non assigné', 'Nouveau'], false);
        $this->api['GET contact-messages'][1]['data'] = [$this->message(['status' => 'done', 'handled_at' => '2026-12-12T15:00:00+00:00'])];
        $this->get(route('admin.contact-messages.index', ['status' => 'done', 'profile' => 'patient', 'mine' => 1, 'q' => 'Bouaké']))->assertOk()->assertSee('Traité le 12 déc.')->assertSee('Traité');
        Http::assertSent(fn (Request $r) => str_ends_with(urldecode($r->url()), 'contact-messages?status=done&profile=patient&mine=1&q=Bouaké'));
    }

    public function test_fiche_prise_en_charge_et_traitement(): void
    {
        $this->signIn('support');
        $this->api['GET contact-messages/CT-2612-04821'] = [200, ['data' => $this->message()]];
        $this->api['GET contact-messages/options'] = [200, $this->formOptions()];
        $this->api['POST contact-messages/CT-2612-04821/take'] = [200, ['data' => $this->message()]];
        $this->api['PATCH contact-messages/CT-2612-04821'] = [200, ['data' => $this->message()]];

        $this->get(route('admin.contact-messages.show', 'CT-2612-04821'))->assertOk()
            ->assertSee('href="tel:0700000001"', false)->assertSee('Prendre en charge')->assertSee('Moussa Traoré')->assertSee('Bouaké');

        $this->post(route('admin.contact-messages.take', 'CT-2612-04821'))->assertSessionHas('status', 'Message pris en charge.');
        $this->post(route('admin.contact-messages.update', 'CT-2612-04821'), ['status' => 'in_progress', 'admin_id' => '9002', 'note' => 'Rappeler lundi'])->assertSessionHas('status', 'Message mis à jour.');
        Http::assertSent(fn (Request $r) => $r->method() === 'PATCH' && $r->data() === ['status' => 'in_progress', 'assigned_to' => 9002, 'note' => 'Rappeler lundi']);
        $this->post(route('admin.contact-messages.update', 'CT-2612-04821'), ['status' => 'done', 'admin_id' => ''])->assertRedirect(route('admin.contact-messages.index'));
        Http::assertSent(fn (Request $r) => $r->method() === 'PATCH' && $r->data() === ['status' => 'done', 'assigned_to' => null, 'note' => null]);
    }

    public function test_reponse_par_e_mail_et_lecture_seule(): void
    {
        $this->signIn('lecture');
        $this->api['GET contact-messages/CT-2612-04821'] = [200, ['data' => $this->message(['contact' => 'aya@example.test', 'contact_type' => 'email', 'note' => 'Déjà rappelée'])]];
        $this->api['GET contact-messages/options'] = [200, $this->formOptions()];

        $this->get(route('admin.contact-messages.show', 'CT-2612-04821'))->assertOk()
            ->assertSee('href="mailto:aya@example.test', false)->assertSee('Déjà rappelée')->assertDontSee('Prendre en charge')->assertDontSee('Enregistrer');
        $this->post(route('admin.contact-messages.take', 'CT-2612-04821'))->assertForbidden();
    }

    public function test_pastille_du_menu(): void
    {
        $this->signIn('support');
        $this->api['GET dashboard'] = [200, ['data' => $this->dashboard(['alerts' => [['key' => 'tickets', 'label' => 'Tickets', 'count' => 0], ['key' => 'contact_messages', 'label' => 'Messages du site non traités', 'count' => 5]]])]];

        $this->get(route('admin.tickets.index'))->assertOk()->assertSeeInOrder(['Messages du site', '<span class="nav-b">5</span>'], false);
    }
}
