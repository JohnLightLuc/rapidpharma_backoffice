<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Tarification, paramètres de recherche, administrateurs et journal, lus et modifiés par l'API. */
class ConfigurationTest extends TestCase
{
    private function assertSentBody(string $method, string $path, array $body): void
    {
        Http::assertSent(fn (Request $r) => $r->method() === $method && str_ends_with($r->url(), $path) && $r->data() === $body);
    }

    private function member(array $data = []): array
    {
        return $data + [
            'id' => 9002, 'name' => 'Moussa <Traoré>', 'email' => 'moussa@rapidpharma.ci', 'phone' => null, 'role' => 'support', 'role_label' => 'Support client',
            'status' => 'active', 'last_login_at' => '2026-12-10T08:00:00+00:00', 'invite_expires_at' => null, 'access' => ['dash' => 'r', 'clients' => 'w'],
        ];
    }

    public function test_pricing_is_shown_and_sent_with_integers(): void
    {
        $this->signIn('fin');
        $this->api['PUT pricing'] = [200, ['data' => $this->pricing()]];

        $this->get(route('admin.pricing.edit'))->assertOk()
            ->assertSee('name="search_price" value="100"', false)->assertSeeInOrder(['Trimestriel', '1250', 'FCFA / 3 mois'])->assertSee('name="reservation[enabled]" value="1" checked', false);

        $this->put(route('admin.pricing.update'), [
            'search_price' => '150', 'recharge_min' => '500', 'reservation' => ['enabled' => '0', 'fee' => '200', 'pharmacy_share' => '40', 'hold_hours' => '6'],
            'plans' => ['mensuel' => ['price' => '600'], 'trimestriel' => ['price' => '1250'], 'annuel' => ['price' => '4000']],
        ])->assertSessionHas('status');
        $this->assertSentBody('PUT', 'admin/pricing', [
            'search_price' => 150, 'recharge_min' => 500, 'reservation' => ['enabled' => false, 'fee' => 200, 'pharmacy_share' => 40, 'hold_hours' => 6],
            'plans' => ['mensuel' => ['price' => 600], 'trimestriel' => ['price' => 1250], 'annuel' => ['price' => 4000]],
        ]);
    }

    public function test_pricing_validation_errors_come_back_on_the_field(): void
    {
        $this->signIn('fin');
        $this->api['PUT pricing'] = [422, ['error' => 'validation_failed', 'message' => 'Données invalides.', 'errors' => ['reservation.hold_hours' => ['Le délai doit être de 48 h au plus.']]]];
        $this->from(route('admin.pricing.edit'))->put(route('admin.pricing.update'), ['search_price' => '100', 'reservation' => ['hold_hours' => '99'], 'plans' => []])
            ->assertRedirect(route('admin.pricing.edit'))->assertSessionHasErrors(['reservation.hold_hours' => 'Le délai doit être de 48 h au plus.']);
    }

    public function test_search_params_are_shown_and_sent_as_numbers(): void
    {
        $this->signIn('tech');
        $this->api['PUT params'] = [200, ['data' => $this->params()]];

        $this->get(route('admin.params.edit'))->assertOk()->assertSee('name="radius_max" value="10" min="0.5" max="30" step="0.5" required', false)->assertSee('par défaut 5');
        $this->put(route('admin.params.update'), ['radius_default' => '2.5', 'radius_max' => '12', 'response_timeout' => '30', 'code_validity_hours' => '24', 'unanswered_alert_after' => '5', 'autre' => 'x']);
        $this->assertSentBody('PUT', 'admin/params', ['radius_default' => 2.5, 'radius_max' => 12, 'response_timeout' => 30, 'code_validity_hours' => 24, 'unanswered_alert_after' => 5]);
    }

    public function test_company_info_is_shown_and_sent_with_empty_fields_as_null(): void
    {
        $values = $this->company()['values'];
        $this->signIn('tech');
        $this->api['PUT company'] = [200, ['data' => ['values' => $values, 'defaults' => $values, 'updated_at' => '2026-12-15T08:00:00+00:00']]];

        $this->get(route('admin.company.edit'))->assertOk()
            ->assertSee('name="terms_version" value="2026-12-01"', false)->assertDontSee('par défaut SKATCHI SARL')->assertSee('Enregistrer les informations')
            ->assertSee('Informations de l’entreprise');
        $this->put(route('admin.company.update'), ['phone' => ' +225 07 00 00 00 00 ', 'facebook' => '', 'autre' => 'x'] + array_filter($values))->assertSessionHas('status');
        $this->assertSentBody('PUT', 'admin/company', array_replace($values, ['phone' => '+225 07 00 00 00 00']));
    }

    public function test_company_info_is_read_only_without_write_access(): void
    {
        $this->signIn('lecture');
        $this->get(route('admin.company.edit'))->assertForbidden();
    }

    public function test_admins_list_detail_and_changes(): void
    {
        $this->signIn();
        $this->api['GET admins'] = [200, ['data' => [$this->account(), $this->member(), $this->member(['id' => 9003, 'status' => 'invited', 'invite_expires_at' => '2026-12-13T08:00:00+00:00'])]]];
        foreach (['POST admins', 'PATCH admins/9002', 'POST admins/9003/invitation'] as $call) {
            $this->api[$call] = [200, ['data' => $this->member(['status' => 'disabled'])]];
        }

        $this->get(route('admin.admins.index', ['onglet' => 'equipe']))->assertOk()->assertSee('Moussa &lt;Traoré&gt;', false)->assertSee('Support patients')->assertSee('Inviter');
        $this->get(route('admin.admins.show', 9002))->assertOk()
            ->assertSee('Modifier le rôle')->assertSee('Désactiver le compte')->assertDontSee('Renvoyer')->assertSeeInOrder(['Clients', 'Modification', 'Recherches', 'Aucun']);
        $this->get(route('admin.admins.show', 9003))->assertOk()->assertSee('Renvoyer l\'invitation', false)->assertSee('13/12/2026');
        $this->get(route('admin.admins.show', 9001))->assertOk()->assertDontSee('Modifier le rôle'); // son propre compte
        $this->get(route('admin.admins.show', 4242))->assertNotFound();

        $this->post(route('admin.admins.invite'), ['name' => 'Awa', 'email' => 'awa@rapidpharma.ci', 'phone' => '', 'role' => 'support'])->assertSessionHas('status');
        $this->assertSentBody('POST', 'admin/admins', ['name' => 'Awa', 'email' => 'awa@rapidpharma.ci', 'role' => 'support']);
        $this->post(route('admin.admins.role', 9002), ['role' => 'ref']);
        $this->assertSentBody('PATCH', 'admins/9002', ['role' => 'ref']);
        $this->post(route('admin.admins.status', 9002), ['status' => 'disabled'])->assertSessionHas('status', 'Compte désactivé : ses connexions sont fermées.');
        $this->assertSentBody('PATCH', 'admins/9002', ['status' => 'disabled']);
        $this->post(route('admin.admins.resend', 9003))->assertSessionHas('status');
    }

    public function test_rg13_rg14_api_refusals_are_shown(): void
    {
        $this->signIn();
        $this->api['PATCH admins/9001'] = [422, ['error' => 'own_account', 'message' => 'Vous ne pouvez pas modifier votre propre rôle ni désactiver votre compte.']];
        $this->from(route('admin.admins.show', 9001))->post(route('admin.admins.status', 9001), ['status' => 'disabled'])
            ->assertRedirect(route('admin.admins.show', 9001))->assertSessionHasErrors(['api' => 'Vous ne pouvez pas modifier votre propre rôle ni désactiver votre compte.']);
    }

    public function test_journal_is_searched_and_paginated(): void
    {
        $this->signIn('tech');
        $this->api['GET journal'] = [200, ['data' => [['id' => 1, 'admin' => 'Aïcha Koffi', 'action' => 'Rôle modifié', 'target' => 'moussa@rapidpharma.ci', 'meta' => ['from' => 'support', 'to' => 'ref'], 'ip' => '10.0.0.1', 'created_at' => '2026-12-10T08:00:00+00:00']], 'meta' => ['current_page' => 1, 'last_page' => 3, 'total' => 120]]];
        $this->get(route('admin.admins.journal', ['q' => 'moussa']))->assertRedirect(route('admin.admins.index', ['q' => 'moussa']));
        $this->get(route('admin.admins.index', ['q' => 'moussa']))->assertOk()->assertSee('Rôle modifié')->assertSee('from : support · to : ref')->assertSee('page 1 sur 3');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'journal?q=moussa'));
    }

    public function test_read_only_roles_see_no_form(): void
    {
        $this->signIn('tech'); // lecture seule sur les administrateurs
        $this->get(route('admin.admins.index'))->assertOk()->assertDontSee('Inviter');
        $this->get(route('admin.admins.show', 9001))->assertOk()->assertDontSee('Modifier le rôle');
        $this->post(route('admin.admins.status', 9001), ['status' => 'disabled'])->assertForbidden();

        $this->signIn('lecture');
        $this->get(route('admin.pricing.edit'))->assertForbidden();
        Http::assertNotSent(fn (Request $r) => $r->method() !== 'GET');
    }
}
