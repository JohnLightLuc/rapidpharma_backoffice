<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Client;
use App\Models\CollectionBox;
use App\Models\GardePlanning;
use App\Models\Organisme;
use App\Models\Pharmacy;
use App\Services\OrganismeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OfficinesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(Admin::factory()->role('ref')->create(), 'admin');
    }

    public function test_rg21_reason_is_required_to_refuse_a_pharmacy(): void
    {
        $p = Pharmacy::factory()->pending()->create();
        $this->post(route('admin.kyc.decide', $p), ['decision' => 'reject'])->assertSessionHasErrors('reason');
        $this->post(route('admin.kyc.decide', $p), ['decision' => 'reject', 'reason' => 'Document illisible'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $p->fresh()->status);
    }

    public function test_rg22_approval_requires_checked_documents(): void
    {
        $p = Pharmacy::factory()->pending()->create();
        $doc = $p->documents()->create(['type' => 'facade', 'path' => 'x.jpg']);
        $this->post(route('admin.kyc.decide', $p), ['decision' => 'approve'])->assertSessionHasErrors('decision');
        $this->assertSame('pending', $p->fresh()->status);

        $doc->update(['check' => 'ok']);
        $this->post(route('admin.kyc.decide', $p), ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->assertSame('active', $p->fresh()->status);
        $this->assertNotNull($p->fresh()->validated_at);
    }

    public function test_pharmacy_can_be_suspended_then_reactivated(): void
    {
        $p = Pharmacy::factory()->create(['unanswered_streak' => 5]);
        $this->post(route('admin.pharmacies.status', $p), ['status' => 'suspended', 'reason' => 'Ignore les recherches']);
        $this->assertSame('suspended', $p->fresh()->status);
        $this->post(route('admin.pharmacies.status', $p), ['status' => 'active']);
        $this->assertSame(0, $p->fresh()->unanswered_streak);
    }

    public function test_rg80_rg82_box_creation(): void
    {
        Storage::fake('public');
        $p = Pharmacy::factory()->create(['code' => 'OFF-0777']);
        $data = ['pharmacy_id' => $p->id, 'description' => 'À droite du comptoir', 'photo' => UploadedFile::fake()->image('box.jpg')];

        $this->post(route('admin.boxes.store'), ['description' => ''] + $data)->assertSessionHasErrors('description');
        $this->post(route('admin.boxes.store'), $data)->assertSessionHasNoErrors();
        $box = CollectionBox::firstOrFail();
        $this->assertSame(['BX-0777', 'RAPIDPHARMA-BOX-BX-0777', 40], [$box->code, $box->qr_payload, $box->capacity]);
        Storage::disk('public')->assertExists($box->photo_path);

        $this->post(route('admin.boxes.store'), $data)->assertSessionHasErrors('pharmacy_id');
    }

    public function test_rg85_rg86_fill_alert_and_collection(): void
    {
        $box = CollectionBox::create(['code' => 'BX-1', 'pharmacy_id' => Pharmacy::factory()->create()->id, 'qr_payload' => 'x', 'capacity' => 40, 'fill' => 33, 'status' => 'active', 'description' => 'Test', 'installed_at' => now()]);
        $this->assertFalse($box->needsEmptying()); // 82,5 %
        $box->update(['fill' => 34]);
        $this->assertTrue($box->needsEmptying()); // 85 %

        $this->post(route('admin.boxes.collect', $box));
        $this->assertSame(0, $box->fresh()->fill);
        $this->assertDatabaseHas('box_collections', ['collection_box_id' => $box->id, 'items' => 34]);
    }

    public function test_rg72_rg73_organisme_name_is_normalized_and_never_duplicated(): void
    {
        $service = app(OrganismeService::class);
        $a = $service->findOrDeclare('  mutuelle   générale ', 'mutuelle', 'client', 1);
        $b = $service->findOrDeclare('Mutuelle Générale', 'mutuelle', 'pharmacy', 1);
        $this->assertSame('MUTUELLE GÉNÉRALE', $a->name);
        $this->assertTrue($a->is($b));
    }

    public function test_rg74_merge_moves_links_to_target(): void
    {
        [$dup, $target] = Organisme::factory(2)->create();
        $client = Client::factory()->create();
        $pharmacy = Pharmacy::factory()->create();
        $dup->clients()->attach($client);
        $dup->pharmacies()->attach($pharmacy);
        $target->pharmacies()->attach($pharmacy); // déjà lié aux deux

        $this->post(route('admin.organismes.merge', $dup), ['target_id' => $target->id])->assertSessionHasNoErrors();
        $this->assertSame([1, 1, 0, 0], [$target->clients()->count(), $target->pharmacies()->count(), $dup->clients()->count(), $dup->pharmacies()->count()]);
        $this->assertSame(['merged', $target->id], [$dup->fresh()->status, $dup->fresh()->merged_into]);
    }

    public function test_rg101_garde_is_saved_as_draft_then_published(): void
    {
        $p = Pharmacy::factory()->create();
        $this->post(route('admin.garde.save', '2027-01'), ['weeks' => [[$p->id]]])->assertSessionHasNoErrors();
        $planning = GardePlanning::where('month', '2027-01')->firstOrFail();
        $this->assertSame('draft', $planning->status);
        $this->post(route('admin.garde.publish', '2027-01'));
        $this->assertSame('published', $planning->fresh()->status);
    }
}
