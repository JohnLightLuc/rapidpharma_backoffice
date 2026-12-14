<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Gardes, organismes, box de collecte et modération, lus et modifiés par l'API. */
class NetworkTest extends TestCase
{
    private const META = ['current_page' => 1, 'last_page' => 1, 'total' => 1];

    private function assertSentBody(string $method, string $path, array $body): void
    {
        Http::assertSent(fn (Request $r) => $r->method() === $method && str_ends_with($r->url(), $path) && $r->data() === $body);
    }

    private function pharmacy(string $code, string $name, ?string $box = null): array
    {
        return ['code' => $code, 'name' => $name, 'ville' => 'Abidjan', 'commune' => 'Cocody', 'quartier' => null, 'status' => 'active', 'available' => true, 'unanswered_streak' => 0, 'garde_until' => null, 'box' => $box];
    }

    private function planning(?string $status, bool $started = false): array
    {
        $flamboyants = ['code' => 'OFF-0102', 'name' => 'Les Flamboyants', 'commune' => 'Cocody', 'quartier' => null, 'phone' => null, 'status' => 'active', 'stale' => false];

        return ['data' => ['month' => '2027-01', 'status' => $status, 'published_at' => $status === 'published' ? '2026-12-20T10:00:00+00:00' : null, 'changes' => [], 'weeks' => [
            ['starts_at' => '2027-01-02T08:00:00+00:00', 'ends_at' => '2027-01-09T08:00:00+00:00', 'started' => $started, 'ended' => false, 'pharmacies' => [$flamboyants]],
            ['starts_at' => '2027-01-09T08:00:00+00:00', 'ends_at' => '2027-01-16T08:00:00+00:00', 'started' => false, 'ended' => false, 'pharmacies' => []],
        ]]];
    }

    private function box(array $data = []): array
    {
        return $data + [
            'code' => 'BX-0141', 'status' => 'active', 'qr' => 'RAPIDPHARMA-BOX-BX-0141', 'capacity' => 40, 'fill' => 36, 'fill_percent' => 90, 'to_empty' => true, 'deposits_count' => 3,
            'photo_url' => null, 'description' => 'À droite du comptoir', 'installed_at' => '2026-11-01T10:00:00+00:00', 'last_collected_at' => null,
            'pharmacy' => ['code' => 'OFF-0141', 'name' => 'Saint-Joseph <b>', 'status' => 'active', 'ville' => 'Abidjan', 'commune' => 'Cocody', 'quartier' => 'Angré', 'address' => null, 'landmark' => null, 'lat' => 5.4, 'lng' => -3.98],
        ];
    }

    private function article(array $data = []): array
    {
        return $data + [
            'id' => 12, 'type' => 'conseil', 'theme' => 'Hydratation', 'title' => 'Boire en saison sèche', 'body' => "Ligne 1\n<script>x</script>", 'author' => 'Dr Koffi', 'shares' => 2,
            'minutes' => 3, 'pharmacy' => ['code' => 'OFF-0141', 'name' => 'Saint-Joseph'], 'cover_url' => null, 'likes' => 5, 'published_at' => null,
            'status' => 'review', 'views' => 40, 'reports' => 0, 'conversations' => 0, 'updated_at' => '2026-12-10T08:00:00.000000Z',
        ];
    }

    public function test_garde_planning_draft_is_edited_then_published(): void
    {
        $this->signIn('ref');
        $this->api['GET garde/2027-01'] = [200, $this->planning('draft')];
        $this->api['GET pharmacies'] = [200, ['data' => [$this->pharmacy('OFF-0102', 'Les Flamboyants'), $this->pharmacy('OFF-0141', 'Saint-Joseph')], 'meta' => self::META] + $this->api['GET pharmacies'][1]];
        $this->api['PUT garde/2027-01'] = [200, $this->planning('draft')];
        $this->api['POST garde/2027-01/publish'] = [200, $this->planning('published')];

        $this->get(route('admin.garde.index', ['mois' => '2027-01']))->assertOk()
            ->assertSee('Planning · janvier 2027')->assertSee('Brouillon')->assertSee('Les Flamboyants')
            ->assertSee('<input type="hidden" name="week" value="2027-01-02">', false)->assertSee('<option value="OFF-0141">Saint-Joseph', false)
            ->assertSee('Publier le planning de janvier 2027');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'pharmacies?page=1&status=active'));

        $this->post(route('admin.garde.save', '2027-01'), ['week' => '2027-01-02', 'codes' => ['OFF-0102'], 'add' => 'OFF-0141'])->assertSessionHas('status', 'Officine ajoutée à la semaine.');
        $this->assertSentBody('PUT', 'garde/2027-01', ['weeks' => ['2027-01-02' => ['OFF-0102', 'OFF-0141']]]);
        $this->post(route('admin.garde.save', '2027-01'), ['week' => '2027-01-09', 'codes' => ['OFF-0102', 'OFF-0141'], 'remove' => 'OFF-0102'])->assertSessionHas('status', 'Officine retirée de la semaine.');
        $this->assertSentBody('PUT', 'garde/2027-01', ['weeks' => ['2027-01-09' => ['OFF-0141']]]);
        $this->post(route('admin.garde.publish', '2027-01'))->assertSessionHas('status');
    }

    public function test_started_week_of_a_published_planning_is_read_only(): void
    {
        $this->signIn('ref');
        $this->api['GET garde/2027-01'] = [200, $this->planning('published', started: true)];
        $this->api['GET pharmacies'] = [200, ['data' => [], 'meta' => self::META] + $this->api['GET pharmacies'][1]];
        $this->get(route('admin.garde.index', ['mois' => '2027-01']))->assertOk()
            ->assertSee('Publié')->assertSee('Période en cours : utilisez « Reporter une modification »')
            ->assertDontSee('<input type="hidden" name="week" value="2027-01-02">', false)->assertSee('<input type="hidden" name="week" value="2027-01-09">', false)->assertDontSee('Publier le planning');
    }

    public function test_garde_errors_from_the_api_are_shown(): void
    {
        $this->signIn('ref');
        $this->api['POST garde/2027-01/publish'] = [422, ['error' => 'planning_empty', 'message' => 'Aucune pharmacie de garde à publier.']];
        $this->post(route('admin.garde.publish', '2027-01'))->assertSessionHasErrors(['api' => 'Aucune pharmacie de garde à publier.']);
        $this->get('/admin/garde?month=../x')->assertOk(); // mois invalide : mois suivant
        $this->post('/admin/garde/2027-13/publish')->assertNotFound();
    }

    public function test_organismes_are_filtered_and_moderated(): void
    {
        $this->signIn('ref');
        $new = ['id' => 7, 'name' => 'MUTUELLE <X>', 'sigle' => null, 'type' => 'mutuelle', 'status' => 'new', 'merged_into' => null, 'declared_by' => 'client', 'pharmacies' => 0, 'clients' => 3, 'created_at' => '2026-12-01T10:00:00+00:00'];
        $ok = ['id' => 2, 'name' => 'MCI', 'sigle' => 'MCI', 'type' => 'assurance', 'status' => 'ok'] + $new;
        $this->api['GET organismes'] = [200, ['data' => [$new, $ok], 'counts' => ['to_review' => 1, 'ok' => 1, 'off' => 0, 'all' => 2]] + $this->api['GET organismes'][1]];
        $this->api['GET organismes/7'] = [200, ['data' => $new + ['pharmacies_list' => [], 'clients_list' => [['public_id' => 'RP-1', 'name' => 'Awa', 'status' => 'active']]]]];
        $this->api['GET organismes/2'] = [200, ['data' => $ok + ['pharmacies_list' => [], 'clients_list' => []]]];
        foreach (['POST organismes', 'PATCH organismes/7', 'POST organismes/7/merge', 'POST organismes/7/reject'] as $call) {
            $this->api[$call] = [200, ['data' => $ok]];
        }

        $this->get(route('admin.organismes.index', ['status' => 'to_review', 'type' => 'mutuelle', 'id' => 7]))->assertOk()
            ->assertSee('MUTUELLE &lt;X&gt;', false)->assertSeeInOrder(['À valider', '1'])->assertSee('Ajouté par un patient')->assertSeeInOrder(['3', 'clients couverts'])
            ->assertSee('Fusionner')->assertSee('<option value="2">MCI', false);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'organismes?status=to_review&type=mutuelle'));
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'organismes/7'));
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'organismes?status=ok'));

        $this->post(route('admin.organismes.store'), ['name' => 'Sanlam', 'sigle' => '', 'type' => 'assurance']);
        $this->assertSentBody('POST', 'admin/organismes', ['name' => 'Sanlam', 'type' => 'assurance']);
        $this->post(route('admin.organismes.status', 7), ['status' => 'ok'])->assertSessionHas('status', 'MCI validé.');
        $this->assertSentBody('PATCH', 'organismes/7', ['status' => 'ok']);
        $this->post(route('admin.organismes.update', 7), ['name' => 'Mutuelle X', 'sigle' => 'MX', 'type' => 'mutuelle']);
        $this->assertSentBody('PATCH', 'organismes/7', ['name' => 'Mutuelle X', 'sigle' => 'MX', 'type' => 'mutuelle']);
        $this->post(route('admin.organismes.merge', 7), ['target_id' => '2'])->assertSessionHas('status', 'Fusionné dans MCI.');
        $this->assertSentBody('POST', 'organismes/7/merge', ['target_id' => 2]);
        $this->post(route('admin.organismes.reject', 7))->assertSessionHas('status');
    }

    public function test_boxes_list_and_detail(): void
    {
        $this->signIn('ref');
        $this->api['GET boxes'] = [200, ['data' => [$this->box()], 'counts' => ['total' => 1, 'active' => 1, 'inactive' => 0, 'to_empty' => 1]] + $this->api['GET boxes'][1]];
        $this->api['GET boxes/BX-0141'] = [200, ['data' => $this->box()]];
        $this->api['GET boxes/BX-0141/deposits'] = [200, ['data' => [['id' => 1, 'deposited_at' => '2026-12-05T10:00:00+00:00', 'items' => [['product' => 'Amoxicilline', 'quantity' => 2, 'state' => 'expired', 'expires_on' => null]]]], 'meta' => self::META]];
        $this->api['GET boxes/BX-0141/collections'] = [200, ['data' => [['id' => 1, 'items' => 30, 'by' => 'RapidPharma', 'collected_at' => '2026-11-20T10:00:00+00:00']], 'current_page' => 1, 'last_page' => 1, 'total' => 1]];

        $this->get(route('admin.boxes.index'))->assertOk()->assertSee('Saint-Joseph &lt;b&gt;', false)->assertSee('90 % (36/40 produits)')->assertSee('Ajouter une box')->assertSee('box-map');
        $this->get(route('admin.boxes.show', 'BX-0141'))->assertRedirect(route('admin.boxes.index', ['box' => 'BX-0141']));
        $this->get(route('admin.boxes.index', ['box' => 'BX-0141']))->assertOk()
            ->assertSeeInOrder(['Emplacement', 'À droite du comptoir', 'Remplissage', '90 % (36/40 produits)', 'Marquer collectée', 'Désactiver', 'Amoxicilline', 'Périmé', '30 produits', 'RapidPharma']);
    }

    public function test_box_creation_with_photo_and_actions(): void
    {
        $this->signIn('ref');
        $this->api['GET pharmacies'] = [200, ['data' => [$this->pharmacy('OFF-0141', 'Saint-Joseph', 'BX-0141'), $this->pharmacy('OFF-0777', 'Sans Box')], 'meta' => self::META] + $this->api['GET pharmacies'][1]];
        $this->api['POST boxes'] = [201, ['data' => $this->box(['code' => 'BX-0777'])]];
        $this->api['POST boxes/BX-0777/photo'] = [200, ['data' => $this->box(['code' => 'BX-0777'])]];
        foreach (['PATCH boxes/BX-0141', 'POST boxes/BX-0141/collect', 'POST boxes/BX-0141/photo'] as $call) {
            $this->api[$call] = [200, ['data' => $this->box(['status' => 'inactive'])]];
        }

        $this->get(route('admin.boxes.create'))->assertRedirect(route('admin.boxes.index', ['ajouter' => 1]));
        $this->get(route('admin.boxes.index', ['ajouter' => 1]))->assertOk()->assertSee('name="pharmacy" value="OFF-0777"', false)->assertDontSee('name="pharmacy" value="OFF-0141"', false);
        $this->post(route('admin.boxes.store'), ['pharmacy' => 'OFF-0777', 'description' => 'À gauche de l\'entrée', 'capacity' => '', 'photo' => UploadedFile::fake()->image('box.jpg')])
            ->assertRedirect(route('admin.boxes.index', ['box' => 'BX-0777']))->assertSessionHas('status', 'Box BX-0777 créée.');
        $this->assertSentBody('POST', 'admin/boxes', ['pharmacy' => 'OFF-0777', 'description' => 'À gauche de l\'entrée']);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'boxes/BX-0777/photo') && $r->isMultipart() && $r[0]['name'] === 'photo');

        $this->post(route('admin.boxes.store'), ['pharmacy' => 'OFF-0777', 'description' => 'x', 'photo' => UploadedFile::fake()->create('doc.pdf')])->assertSessionHasErrors('photo');

        $this->post(route('admin.boxes.toggle', 'BX-0141'), ['status' => 'inactive'])->assertSessionHas('status', 'Box désactivée : les patients ne peuvent plus y déposer.');
        $this->assertSentBody('PATCH', 'boxes/BX-0141', ['status' => 'inactive']);
        $this->post(route('admin.boxes.update', 'BX-0141'), ['description' => 'Nouvelle place au fond', 'capacity' => '50']);
        $this->assertSentBody('PATCH', 'boxes/BX-0141', ['description' => 'Nouvelle place au fond', 'capacity' => 50]);
        $this->post(route('admin.boxes.collect', 'BX-0141'))->assertSessionHas('status');
    }

    public function test_box_is_kept_when_its_photo_is_refused(): void
    {
        $this->signIn('ref');
        $this->api['POST boxes'] = [201, ['data' => $this->box(['code' => 'BX-0777'])]];
        $this->api['POST boxes/BX-0777/photo'] = [422, ['error' => 'validation_failed', 'message' => 'La photo est trop petite.']];
        $this->post(route('admin.boxes.store'), ['pharmacy' => 'OFF-0777', 'description' => 'À gauche de l\'entrée', 'photo' => UploadedFile::fake()->image('box.jpg')])
            ->assertRedirect(route('admin.boxes.index', ['box' => 'BX-0777']))->assertSessionHas('status', "Box BX-0777 créée. La photo n'a pas été enregistrée : La photo est trop petite.");
    }

    public function test_articles_are_read_then_published_or_removed(): void
    {
        $this->signIn();
        $this->api['GET articles'] = [200, ['data' => [$this->article()], 'meta' => self::META, 'counts' => ['review' => 4, 'reported' => 1, 'published' => 9, 'removed' => 0, 'all' => 14]] + $this->api['GET articles'][1]];
        $this->api['GET articles/12'] = [200, ['data' => $this->article()]];
        $this->api['POST articles/12/decision'] = [200, ['data' => $this->article(['status' => 'removed'])]];

        $this->get(route('admin.content.index'))->assertOk()->assertSeeInOrder(['Tous', '14', 'Signalés', '1', 'En revue', '4', 'Publiés', '9'])->assertSee('Boire en saison sèche');
        $this->get(route('admin.content.show', 12))->assertOk()
            ->assertSee('&lt;script&gt;x&lt;/script&gt;', false)->assertSee('Publier')->assertSee('Retirer')
            ->assertSee('name="updated_at" value="2026-12-10T08:00:00.000000Z"', false);

        $this->post(route('admin.content.decide', 12), ['decision' => 'remove', 'reason' => 'Contenu promotionnel', 'updated_at' => '2026-12-10T08:00:00.000000Z'])
            ->assertRedirect(route('admin.content.index'))->assertSessionHas('status', '« Boire en saison sèche » est retiré. La pharmacie reçoit le motif.');
        $this->assertSentBody('POST', 'articles/12/decision', ['decision' => 'remove', 'reason' => 'Contenu promotionnel', 'updated_at' => '2026-12-10T08:00:00.000000Z']);

        $this->api['POST articles/12/decision'] = [409, ['error' => 'article_changed', 'message' => "Cet article a été modifié depuis l'ouverture. Relisez-le."]];
        $this->post(route('admin.content.decide', 12), ['decision' => 'publish', 'updated_at' => 'x'])->assertSessionHasErrors('api');
    }

    public function test_read_only_role_sees_no_action(): void
    {
        $this->signIn('lecture');
        $this->api['GET garde/2027-01'] = [200, $this->planning('draft')];
        $this->api['GET boxes/BX-0141'] = [200, ['data' => $this->box()]];
        $this->api['GET boxes/BX-0141/deposits'] = [200, ['data' => [], 'meta' => self::META]];
        $this->api['GET boxes/BX-0141/collections'] = [200, ['data' => []]];
        $this->api['GET boxes'][1]['data'] = [$this->box()];
        $this->api['GET articles/12'] = [200, ['data' => $this->article()]];

        $this->get(route('admin.garde.index', ['mois' => '2027-01']))->assertOk()->assertSee('Les Flamboyants')->assertDontSee('name="add"', false)->assertDontSee('Publier le planning');
        $this->get(route('admin.boxes.index', ['box' => 'BX-0141']))->assertOk()->assertSee('À droite du comptoir')->assertDontSee('Marquer collectée');
        $this->get(route('admin.content.show', 12))->assertOk()->assertDontSee('Retirer');
        $this->get(route('admin.organismes.index'))->assertOk()->assertDontSee('Ajouter au référentiel');
        $this->get(route('admin.boxes.create'))->assertForbidden();
        $this->post(route('admin.boxes.collect', 'BX-0141'))->assertForbidden();
        Http::assertNotSent(fn (Request $r) => $r->method() !== 'GET');
    }
}
