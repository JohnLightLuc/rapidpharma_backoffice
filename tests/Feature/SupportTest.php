<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Patients, recherches et tickets, lus et modifiés par l'API. */
class SupportTest extends TestCase
{
    private function client(array $data = []): array
    {
        return $data + [
            'id' => 'RP-48213', 'name' => 'Awa <Koné>', 'phone' => '0708123456', 'status' => 'active', 'wallet' => 1500, 'created_at' => '2026-12-01T10:00:00+00:00',
            'email' => 'awa@example.test', 'birth_date' => '1990-05-04', 'last_login_at' => null, 'organismes' => ['MCI'],
            'subscription' => ['id' => 1, 'plan' => 'mensuel', 'price' => 500, 'starts_at' => '2026-12-02', 'ends_at' => '2027-01-01', 'paid_with' => 'wave'], 'searches_count' => 1,
            'transactions' => [['type' => 'recredit', 'label' => 'Geste commercial', 'amount' => 500, 'reference' => null, 'admin' => 'Aïcha Koffi', 'created_at' => '2026-12-02T10:00:00+00:00']],
            'searches' => [['ref' => 'RQ-77', 'mode' => 'liste', 'status' => 'answered', 'cost' => 100, 'created_at' => '2026-12-02T09:00:00+00:00', 'products' => 1, 'code' => 'ABC DEF']],
            'tickets' => [['ref' => 'TK-9', 'subject' => 'Recrédit', 'status' => 'new', 'created_at' => '2026-12-02T09:30:00+00:00']],
        ];
    }

    private function search(array $data = []): array
    {
        return $data + [
            'ref' => 'RQ-77', 'client' => ['id' => 'RP-48213', 'name' => 'Awa Koné'], 'issuer' => ['code' => 'OFF-0102', 'name' => 'Les Flamboyants'],
            'client_detail' => ['phone' => '0708123456', 'plan' => null, 'searches' => 4], 'code' => ['code' => 'ABC DEF', 'issued_at' => '2026-12-02T08:55:00+00:00'], 'first_answer_at' => '2026-12-02T09:01:35+00:00',
            'mode' => 'liste', 'zone' => 'Cocody', 'status' => 'answered', 'cost' => 100, 'created_at' => '2026-12-02T09:00:00+00:00',
            'products' => [['n' => 'Doliprane 1000', 'q' => 2]], 'has_media' => false, 'media_purged_at' => null, 'radius_km' => 3.0, 'coverage' => null,
            'closes_at' => '2026-12-02T09:30:00+00:00', 'ended_at' => '2026-12-02T09:30:00+00:00', 'stop_reason' => null, 'products_found' => 0, 'can_recredit' => true,
            'pharmacies' => [['code' => 'OFF-0102', 'name' => 'Les Flamboyants', 'distance_km' => 1.2, 'state' => 'answered', 'seen_at' => null,
                'response' => ['kind' => 'none', 'lines' => [['n' => 'Doliprane 1000', 'q' => 2, 'available' => false, 'unit_price' => null]], 'answer_seconds' => 95, 'created_at' => '2026-12-02T09:02:00+00:00']]],
            'reservations' => [],
        ];
    }

    private function ticket(array $data = []): array
    {
        return $data + [
            'ref' => 'TK-9', 'origin' => 'client', 'subject' => 'Recherche sans réponse', 'category' => 'recredit', 'priority' => 'normale', 'status' => 'new',
            'linked_ref' => 'RQ-77', 'close_reason' => null, 'recredit_amount' => 100, 'requester' => ['id' => 'RP-48213', 'name' => 'Awa Koné', 'phone' => '0708123456'], 'assignee' => null,
            'messages' => [['id' => 1, 'kind' => 'requester', 'body' => 'Aucune pharmacie <b>', 'admin' => null, 'sent_at' => '2026-12-02T09:31:00+00:00']],
            'created_at' => '2026-12-02T09:31:00+00:00', 'updated_at' => '2026-12-02T09:31:00+00:00', 'first_response_at' => null, 'closed_at' => null,
        ];
    }

    private function ticketOptions(): array
    {
        return ['data' => [
            'statuses' => ['new' => 'Nouveau', 'in_progress' => 'En cours', 'waiting' => 'En attente du demandeur', 'solved' => 'Résolu', 'closed' => 'Clôturé'],
            'categories' => ['recredit', 'autre'], 'priorities' => ['haute', 'normale', 'basse'], 'close_reasons' => ['Résolu', 'Doublon'],
            'assignees' => [['id' => 9001, 'name' => 'Aïcha Koffi'], ['id' => 9002, 'name' => 'Moussa Traoré']],
        ]];
    }

    private function assertSentBody(string $method, string $path, array $body): void
    {
        Http::assertSent(fn (Request $r) => $r->method() === $method && str_ends_with($r->url(), $path) && $r->data() === $body);
    }

    public function test_clients_list_and_card_come_from_the_api(): void
    {
        $this->signIn('support');
        $this->api['GET clients'] = [200, ['data' => [array_merge($this->client(), ['searches' => 4, 'plan' => 'mensuel'])], 'meta' => ['current_page' => 1, 'last_page' => 2, 'total' => 30]] + $this->api['GET clients'][1]];
        $this->api['GET clients/RP-48213'] = [200, ['data' => $this->client()]];

        $this->get(route('admin.clients.index', ['status' => 'subscribed', 'q' => '07 08']))->assertOk()
            ->assertSee('Awa &lt;Koné&gt;', false)->assertSee('1 500 F')->assertSee('page 1 sur 2')->assertDontSee('pas encore relié');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'clients?plan=subscribed&q=07%2008'));

        $this->get(route('admin.clients.show', 'RP-48213'))->assertOk()
            ->assertSeeInOrder(['Créditer le porte-monnaie', 'Suspendre', '1 500 F', 'Mensuel', '01 janv. 2027', 'RQ-77', 'Geste commercial', 'Aïcha Koffi', '+500 F', 'awa@example.test', 'MCI', 'TK-9']);
    }

    public function test_credit_and_suspension_are_sent_to_the_api(): void
    {
        $this->signIn('support');
        $this->api['POST clients/RP-48213/credit'] = [200, ['data' => $this->client()]];
        $this->api['POST clients/RP-48213/status'] = [200, ['data' => $this->client(['status' => 'suspended'])]];

        $this->from(route('admin.clients.show', 'RP-48213'))->post(route('admin.clients.credit', 'RP-48213'), ['amount' => '2000', 'reason' => 'Geste'])
            ->assertRedirect(route('admin.clients.show', 'RP-48213'))->assertSessionHas('status', '2 000 F crédités. Le patient est notifié.');
        $this->assertSentBody('POST', 'clients/RP-48213/credit', ['amount' => 2000, 'reason' => 'Geste']);

        $this->post(route('admin.clients.status', 'RP-48213'), ['status' => 'suspended', 'reason' => 'Fraude'])->assertSessionHas('status', 'Compte suspendu : le patient est déconnecté.');
        $this->assertSentBody('POST', 'clients/RP-48213/status', ['status' => 'suspended', 'reason' => 'Fraude']);
    }

    public function test_api_validation_errors_are_shown_on_the_form(): void
    {
        $this->signIn('support');
        $this->api['POST clients/RP-48213/credit'] = [422, ['error' => 'validation_failed', 'message' => 'Données invalides.', 'errors' => ['reason' => ['Le motif est obligatoire.']]]];

        $this->from(route('admin.clients.show', 'RP-48213'))->post(route('admin.clients.credit', 'RP-48213'), ['amount' => '500'])
            ->assertRedirect(route('admin.clients.show', 'RP-48213'))->assertSessionHasErrors(['reason' => 'Le motif est obligatoire.'])->assertSessionHasInput('amount', '500');
    }

    public function test_deleted_account_cannot_be_credited_or_suspended(): void
    {
        $this->signIn('support');
        $this->api['GET clients/RP-48213'] = [200, ['data' => $this->client(['name' => 'Compte supprimé', 'phone' => null, 'email' => null, 'status' => 'deleted'])]];
        $this->get(route('admin.clients.show', 'RP-48213'))->assertOk()->assertSee('Compte supprimé')->assertDontSee('Créditer')->assertDontSee('Suspendre');
    }

    public function test_wallet_history_is_paginated(): void
    {
        $this->signIn('support');
        $this->api['GET clients/RP-48213/transactions'] = [200, ['data' => $this->client()['transactions'], 'meta' => ['current_page' => 2, 'last_page' => 2, 'total' => 31]]];
        $this->get(route('admin.clients.transactions', ['client' => 'RP-48213', 'page' => 2]))->assertOk()->assertSee('Geste commercial')->assertSee('page 2 sur 2');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'clients/RP-48213/transactions?page=2'));
    }

    public function test_searches_list_filters_and_detail(): void
    {
        $this->signIn('support');
        $this->api['GET searches'] = [200, ['data' => [array_merge($this->search(), ['pharmacies' => 5, 'responses' => 1, 'first_answer_seconds' => 95])], 'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 1]] + $this->api['GET searches'][1]];
        $this->api['GET searches/RQ-77'] = [200, ['data' => $this->search()]];

        $this->get(route('admin.searches.index', ['status' => 'answered', 'pharmacy' => 'OFF-0102', 'from' => '2026-12-01', 'to' => '']))->assertOk()->assertSee('RQ-77')->assertSee('Les Flamboyants');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'searches?status=answered&pharmacy=OFF-0102&from=2026-12-01'));

        $this->get(route('admin.searches.show', 'RQ-77'))->assertOk()
            ->assertSeeInOrder(['Recréditer 100 F', 'Première réponse', '1 min 35', 'Doliprane 1000', 'Les Flamboyants', '1,2 km', 'Rien de disponible', 'RP-48213']);

        $this->api['GET searches/RQ-77'] = [200, ['data' => $this->search(['can_recredit' => false])]];
        $this->get(route('admin.searches.show', 'RQ-77'))->assertOk()->assertDontSee('Recréditer');
    }

    public function test_search_recredit(): void
    {
        $this->signIn('support');
        $this->api['POST searches/RQ-77/recredit'] = [200, ['data' => $this->search(['status' => 'recredited'])]];
        $this->post(route('admin.searches.recredit', 'RQ-77'))->assertSessionHas('status', '100 F recrédités au patient. Il est notifié.');

        $this->api['POST searches/RQ-77/recredit'] = [409, ['error' => 'recredit_refused', 'message' => 'Recherche déjà recréditée.']];
        $this->post(route('admin.searches.recredit', 'RQ-77'))->assertSessionHasErrors(['api' => 'Recherche déjà recréditée.']);
    }

    public function test_tickets_list_sends_filters(): void
    {
        $this->signIn('support');
        $this->api['GET tickets'] = [200, ['data' => [$this->ticket()], 'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 1], 'counts' => ['new' => 3, 'in_progress' => 2, 'unassigned' => 4, 'waiting' => 0]] + $this->api['GET tickets'][1]];

        $this->api['GET tickets/TK-9'] = [200, ['data' => $this->ticket()]];
        $this->get(route('admin.tickets.index'))->assertOk()->assertSeeInOrder(['3', '2', '4', 'TK-9', 'Awa Koné', 'Non assigné']);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/admin/tickets'));
        $this->get(route('admin.tickets.index', ['status' => 'closed', 'origin' => 'pharmacy', 'mine' => 1, 'q' => 'TK']))->assertOk();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'tickets?status=closed&origin=pharmacy&mine=1&q=TK'));
    }

    public function test_ticket_detail_and_actions(): void
    {
        $this->signIn('support');
        $this->api['GET tickets/TK-9'] = [200, ['data' => $this->ticket()]];
        $this->api['GET tickets/options'] = [200, $this->ticketOptions()];
        foreach (['POST tickets/TK-9/take', 'PATCH tickets/TK-9', 'POST tickets/TK-9/messages', 'POST tickets/TK-9/recredit', 'POST tickets/TK-9/close', 'POST tickets/TK-9/reopen'] as $call) {
            $this->api[$call] = [200, ['data' => $this->ticket()]];
        }

        $this->get(route('admin.tickets.index', ['t' => 'TK-9']))->assertOk()
            ->assertSee('Aucune pharmacie &lt;b&gt;', false)->assertSee('Prendre en charge')->assertSee('Moussa Traoré')->assertSee('Recréditer 100 F')->assertSee('Doublon');

        $this->post(route('admin.tickets.take', 'TK-9'))->assertSessionHas('status');
        $this->post(route('admin.tickets.assign', 'TK-9'), ['admin_id' => '9002']);
        $this->assertSentBody('PATCH', 'tickets/TK-9', ['assigned_to' => 9002]);
        $this->post(route('admin.tickets.assign', 'TK-9'), ['admin_id' => '']);
        $this->assertSentBody('PATCH', 'tickets/TK-9', ['assigned_to' => null]);
        $this->post(route('admin.tickets.status', 'TK-9'), ['status' => 'waiting']);
        $this->assertSentBody('PATCH', 'tickets/TK-9', ['status' => 'waiting']);
        $this->post(route('admin.tickets.priority', 'TK-9'), ['priority' => 'haute']);
        $this->assertSentBody('PATCH', 'tickets/TK-9', ['priority' => 'haute']);

        $this->post(route('admin.tickets.reply', 'TK-9'), ['body' => 'Bonjour'])->assertSessionHas('status', 'Réponse envoyée au demandeur.');
        $this->assertSentBody('POST', 'tickets/TK-9/messages', ['body' => 'Bonjour', 'internal' => false]);
        $this->post(route('admin.tickets.reply', 'TK-9'), ['body' => 'À voir', 'internal' => '1'])->assertSessionHas('status', 'Note interne ajoutée.');
        $this->assertSentBody('POST', 'tickets/TK-9/messages', ['body' => 'À voir', 'internal' => true]);

        $this->post(route('admin.tickets.recredit', 'TK-9'))->assertSessionHas('status');
        $this->from(route('admin.tickets.index', ['t' => 'TK-9']))->post(route('admin.tickets.close', 'TK-9'), ['reason' => 'Résolu', 'message' => ''])->assertRedirect(route('admin.tickets.index', ['t' => 'TK-9']));
        $this->assertSentBody('POST', 'tickets/TK-9/close', ['reason' => 'Résolu']);
        $this->post(route('admin.tickets.reopen', 'TK-9'))->assertSessionHas('status', 'Ticket rouvert.');
    }

    public function test_closed_ticket_shows_reason_and_reopen_only(): void
    {
        $this->signIn('support');
        $this->api['GET tickets/TK-9'] = [200, ['data' => $this->ticket(['status' => 'closed', 'close_reason' => 'Doublon', 'closed_at' => '2026-12-03T10:00:00+00:00'])]];
        $this->api['GET tickets/options'] = [200, $this->ticketOptions()];
        $this->get(route('admin.tickets.index', ['t' => 'TK-9']))->assertOk()->assertSee('Doublon')->assertSee('Rouvrir')->assertDontSee('Prendre en charge')->assertDontSee('Votre réponse');
    }

    public function test_read_only_role_sees_no_action_and_cannot_post(): void
    {
        $this->signIn('lecture');
        $this->api['GET clients/RP-48213'] = [200, ['data' => $this->client()]];
        $this->api['GET searches/RQ-77'] = [200, ['data' => $this->search()]];
        $this->api['GET tickets/TK-9'] = [200, ['data' => $this->ticket()]];
        $this->api['GET tickets/options'] = [200, $this->ticketOptions()];

        $this->get(route('admin.clients.show', 'RP-48213'))->assertOk()->assertDontSee('Créditer')->assertDontSee('Suspendre');
        $this->get(route('admin.searches.show', 'RQ-77'))->assertOk()->assertDontSee('Recréditer');
        $this->get(route('admin.tickets.index', ['t' => 'TK-9']))->assertOk()->assertDontSee('Prendre en charge')->assertDontSee('Votre réponse');

        $this->post(route('admin.clients.credit', 'RP-48213'), ['amount' => 500, 'reason' => 'x'])->assertForbidden();
        $this->post(route('admin.searches.recredit', 'RQ-77'))->assertForbidden();
        $this->post(route('admin.tickets.reply', 'TK-9'), ['body' => 'x'])->assertForbidden();
        Http::assertNotSent(fn (Request $r) => $r->method() === 'POST');
    }

    public function test_route_parameters_cannot_reach_other_api_paths(): void
    {
        $this->signIn('support');
        $this->get('/admin/clients/..%2Fadmins')->assertNotFound();
        $this->get('/admin/tickets/a.b')->assertNotFound();
    }
}
