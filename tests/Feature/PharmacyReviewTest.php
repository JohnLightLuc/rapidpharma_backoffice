<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Inscriptions et pharmacies, lues et modifiées par l'API. Aucune base locale. */
class PharmacyReviewTest extends TestCase
{
    private const META = ['current_page' => 1, 'last_page' => 1, 'total' => 1];

    private function application(array $data = [], string $check = 'pending'): array
    {
        return $data + [
            'code' => 'OFF-0200', 'status' => 'pending', 'review_note' => null, 'submitted_at' => '2026-12-10T08:00:00+00:00', 'validated_at' => null,
            'name' => 'Pharmacie <Azur>', 'agrement' => 'AG-12', 'ville' => 'Abidjan', 'commune' => 'Cocody', 'quartier' => null, 'address' => 'Rue 1',
            'phone' => null, 'email' => null, 'lat' => 5.4, 'lng' => -3.9, 'titulaire' => 'Dr Awa', 'titulaire_ordre' => 'O-1',
            'titulaire_phone' => '0700000000', 'titulaire_email' => null, 'same_agrement' => [],
            'documents' => array_map(fn ($type) => ['type' => $type, 'check' => $check, 'note' => null, 'url' => "http://api.test/storage/{$type}?signature=x", 'name' => "{$type}.png", 'size' => 2048, 'uploaded_at' => '2026-12-10T09:00:00+00:00'], ['carte_ordre', 'autorisation', 'facade']),
            'required_documents' => ['carte_ordre', 'autorisation', 'facade'],
            'official' => null,
            'official_list_size' => 0,
            'rccm' => null,
        ];
    }

    private function pharmacy(array $data = []): array
    {
        return $data + [
            'code' => 'OFF-0141', 'name' => 'Pharmacie Saint-Joseph', 'ville' => 'Abidjan', 'commune' => 'Cocody', 'quartier' => 'Angré', 'status' => 'active',
            'available' => true, 'unanswered_streak' => 6, 'garde_until' => null, 'box' => 'BX-0141', 'address' => null, 'landmark' => null, 'phone' => null,
            'mobile' => null, 'email' => null, 'agrement' => 'AG-1', 'review_note' => null, 'validated_at' => null, 'organismes' => ['MCI', 'SANLAM'], 'next_garde' => null,
            'team' => [['name' => 'Dr Koffi Jean', 'role' => 'titulaire', 'phone' => '0172305514', 'last_login_at' => null]],
            'titulaire' => 'Dr Koffi Jean', 'lat' => 5.4, 'lng' => -3.98, 'hours' => null, 'since' => '2026-01-10T08:00:00+00:00',
        ];
    }

    private function showPharmacy(array $data = [], array $stats = []): void
    {
        $this->api['GET pharmacies/OFF-0141'] = [200, ['data' => $this->pharmacy($data), 'stats' => $stats + [
            'period_days' => 30, 'inactive_after' => 5, 'codes' => 12, 'codes_prev' => 10, 'median_answer_seconds' => 95,
            'requests' => 10, 'responses' => 8, 'answer_rate' => 80, 'avg_answer_seconds' => 95, 'reservations_picked' => 3, 'rating' => 4.5, 'reviews' => 2,
        ]]];
        $this->api['GET pharmacies/OFF-0141/activity'] ??= [200, ['data' => [['id' => 1, 'member' => null, 'action' => 'Code remis', 'target' => 'RP-1', 'device' => null, 'created_at' => '2026-12-11T09:05:00+00:00']], 'meta' => self::META]];
    }

    private function assertSentBody(string $path, array $body): void
    {
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), $path) && $r->data() === $body);
    }

    public function test_applications_list_keeps_filters_and_pages(): void
    {
        $this->signIn('ref');
        $this->api['GET applications'] = [200, ['data' => [$this->application()], 'meta' => ['current_page' => 2, 'last_page' => 3, 'total' => 45], 'counts' => ['pending' => 45, 'more' => 2, 'rejected' => 1, 'active' => 9]]];
        $this->api['GET applications/OFF-0200'] = [200, ['data' => $this->application()]];

        $this->get(route('admin.kyc.index', ['status' => 'pending', 'q' => 'azur', 'page' => 2, 'autre' => 'x']))->assertOk()
            ->assertSee('Pharmacie &lt;Azur&gt;', false)->assertSeeInOrder(['À examiner', '45', 'Complément demandé', '2', 'Validé', '9'])
            ->assertSee('10 déc. 2026')->assertSee('page 2 sur 3')->assertSee('q=azur&amp;page=3', false);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'applications?status=pending&q=azur&page=2'));
    }

    public function test_rg22_documents_are_checked_before_approval(): void
    {
        $this->signIn('ref');
        $this->api['GET applications/OFF-0200'] = [200, ['data' => $this->application(['same_agrement' => [['code' => 'OFF-0001', 'name' => 'Ancienne', 'status' => 'active']]])]];
        $this->get(route('admin.kyc.show', 'OFF-0200'))->assertOk()
            ->assertSee('0 validée sur 3')->assertSee('déjà utilisé')->assertSee('Ancienne (OFF-0001)')->assertDontSee('signature=x');

        // Le lien signé est demandé au moment de l'ouverture.
        $this->get(route('admin.kyc.document', ['OFF-0200', 'facade']))->assertRedirect('http://api.test/storage/facade?signature=x');
        $this->get(route('admin.kyc.document', ['OFF-0200', 'inconnu']))->assertNotFound();

        $this->api['PUT applications/OFF-0200/documents/facade'] = [200, ['data' => $this->application()]];
        $this->post(route('admin.kyc.check', ['OFF-0200', 'facade']), ['check' => 'ok'])->assertRedirect(route('admin.kyc.show', 'OFF-0200'));
        $this->assertSentBody('documents/facade', ['check' => 'ok']);

        $this->api['GET applications/OFF-0200'] = [200, ['data' => $this->application(check: 'ok')]];
        $this->get(route('admin.kyc.show', 'OFF-0200'))->assertSee('3 validées sur 3');
    }

    public function test_rg21_decision_reports_api_errors_and_sms_failure(): void
    {
        $this->signIn('ref');
        $show = route('admin.kyc.show', 'OFF-0200');
        $decide = fn (array $data) => $this->from($show)->post(route('admin.kyc.decide', 'OFF-0200'), $data);

        $this->api['POST applications/OFF-0200/decision'] = [422, ['message' => 'Motif obligatoire.', 'errors' => ['reason' => ['Motif obligatoire.']]]];
        $decide(['decision' => 'reject'])->assertRedirect($show)->assertSessionHasErrors(['reason' => 'Motif obligatoire.']);
        $this->api['POST applications/OFF-0200/decision'] = [409, ['error' => 'application_changed', 'message' => 'État changé.']];
        $decide(['decision' => 'approve'])->assertRedirect($show)->assertSessionHasErrors(['api' => 'État changé.']);

        $this->api['POST applications/OFF-0200/decision'] = [200, ['data' => $this->application(['status' => 'rejected']), 'notified' => false]];
        $decide(['decision' => 'reject', 'reason' => 'Document illisible'])->assertRedirect(route('admin.kyc.index'));
        $this->assertStringContainsString("SMS n'est pas parti", session('status'));
        $this->assertSentBody('OFF-0200/decision', ['decision' => 'reject', 'reason' => 'Document illisible']);
    }

    public function test_actions_follow_application_status(): void
    {
        $this->signIn('ref');
        foreach (['more' => [true, true], 'rejected' => [false, true], 'active' => [false, false]] as $status => [$approve, $more]) {
            $this->api['GET applications/OFF-0200'] = [200, ['data' => $this->application(['status' => $status])]];
            $page = $this->get(route('admin.kyc.show', 'OFF-0200'))->assertOk()->assertDontSee('name="check"', false);
            $approve ? $page->assertSee('value="approve"', false) : $page->assertDontSee('value="approve"', false);
            $more ? $page->assertSee('value="more"', false) : $page->assertDontSee('value="more"', false);
        }
    }

    public function test_pharmacies_list_sheet_and_activity(): void
    {
        $this->signIn('ref');
        $this->api['GET pharmacies'] = [200, ['data' => [$this->pharmacy(['garde_until' => '2026-12-12T08:00:00+00:00'])], 'meta' => self::META, 'counts' => ['active' => 1, 'inactive' => 0, 'suspended' => 2, 'removed' => 0, 'stale' => 0]] + $this->api['GET pharmacies'][1]];
        $this->get(route('admin.pharmacies.index'))->assertOk()->assertSeeInOrder(['Toutes', '3', 'Actives', '1', 'Suspendues', '2'])->assertSee('Pharmacie Saint-Joseph')->assertSee('De garde')
            ->assertSee('title="Pharmacies" class="nav on"', false)->assertDontSee('title="Tableau de bord" class="nav on"', false);

        $this->showPharmacy();
        $this->get(route('admin.pharmacies.show', 'OFF-0141'))->assertOk()
            ->assertSeeInOrder(['Codes remis · 30 j', '12', '+20 %', 'Taux de réponse', '80 %', 'Délai médian', '1 min 35'])->assertSee('6 requêtes successives sans réponse (seuil : 5)')
            ->assertSeeInOrder(['MCI', 'SANLAM'])->assertSee('Dr Koffi Jean')->assertSee('Code remis · RP-1')->assertDontSee('Réactiver');
        $this->showPharmacy(['status' => 'removed'], ['answer_rate' => null, 'avg_answer_seconds' => null, 'rating' => null]);
        $this->get(route('admin.pharmacies.show', 'OFF-0141'))->assertOk()->assertSee('refaire une inscription')->assertDontSee('name="status"', false);

        $this->api['GET pharmacies/OFF-0141/activity'] = [200, ['data' => [['id' => 1, 'member' => null, 'action' => 'Code remis', 'target' => 'RP-1', 'device' => null, 'created_at' => '2026-12-11T09:05:00+00:00']], 'meta' => self::META]];
        $this->get(route('admin.pharmacies.activity', 'OFF-0141'))->assertOk()->assertSee('Code remis')->assertSee('11 déc. 2026 · 09:05');

        $this->api['GET pharmacies/OFF-9999'] = [404, ['message' => 'Élément introuvable.']];
        $this->get(route('admin.pharmacies.show', 'OFF-9999'))->assertNotFound()->assertSee('Élément introuvable.');
    }

    public function test_pharmacy_is_suspended_with_a_reason(): void
    {
        $this->signIn('ref');
        $this->api['POST pharmacies/OFF-0141/status'] = [200, []];
        $this->post(route('admin.pharmacies.status', 'OFF-0141'), ['status' => 'suspended', 'reason' => 'Ne répond plus'])->assertRedirect(route('admin.pharmacies.show', 'OFF-0141'));
        $this->assertSentBody('OFF-0141/status', ['status' => 'suspended', 'reason' => 'Ne répond plus']);
    }

    public function test_rg12_read_only_role_sees_no_action_and_cannot_post(): void
    {
        $this->signIn('lecture');
        $this->api['GET applications/OFF-0200'] = [200, ['data' => $this->application()]];
        $this->get(route('admin.kyc.show', 'OFF-0200'))->assertOk()->assertDontSee('name="check"', false)->assertDontSee('name="decision"', false);
        $this->showPharmacy();
        $this->get(route('admin.pharmacies.show', 'OFF-0141'))->assertOk()->assertDontSee('name="status"', false);

        $this->post(route('admin.kyc.decide', 'OFF-0200'), ['decision' => 'approve'])->assertForbidden();
        $this->post(route('admin.kyc.check', ['OFF-0200', 'facade']), ['check' => 'ok'])->assertForbidden();
        $this->post(route('admin.pharmacies.status', 'OFF-0141'), ['status' => 'suspended'])->assertForbidden();
    }
}
