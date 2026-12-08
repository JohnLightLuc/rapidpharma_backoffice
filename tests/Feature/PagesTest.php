<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Client;
use App\Models\CollectionBox;
use App\Models\Pharmacy;
use App\Models\Search;
use App\Models\Ticket;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Chaque écran s'affiche, base vide ou remplie, et respecte la matrice des rôles. */
class PagesTest extends TestCase
{
    use RefreshDatabase;

    /** Colonnes : super, support, ref, fin, lecture, tech (docs/04-roles-acces.md). */
    private const MATRIX = [
        'dash' => 'MLLLLL', 'kyc' => 'M-M-L-', 'pharmas' => 'M-M-L-', 'boxes' => 'M-M-L-', 'garde' => 'M-M-L-', 'orgs' => 'M-M-L-',
        'clients' => 'MM--L-', 'searches' => 'MML-L-', 'subs' => 'ML-LL-', 'sante' => 'ML--L-',
        'treso' => 'M--M--', 'pays' => 'M--M--', 'tarifs' => 'M--M--',
        'tickets' => 'MM--L-', 'content' => 'ML--L-', 'params' => 'M----M', 'admins' => 'M----L',
    ];

    public static function roles(): array
    {
        return ['super' => ['super', 0], 'support' => ['support', 1], 'ref' => ['ref', 2], 'fin' => ['fin', 3], 'lecture' => ['lecture', 4], 'tech' => ['tech', 5]];
    }

    #[DataProvider('roles')]
    public function test_role_matrix_is_enforced_on_every_module(string $role, int $column): void
    {
        $admin = Admin::factory()->role($role)->create();
        $items = collect(config('navigation'))->flatMap(fn ($s) => $s['items']);
        $this->assertEqualsCanonicalizing(array_keys(self::MATRIX), $items->pluck(0)->all());

        foreach ($items as [$module, , , $route]) {
            $expected = self::MATRIX[$module][$column];
            $this->assertSame(['M' => 'w', 'L' => 'r', '-' => null][$expected], $admin->accessTo($module), "$role / $module");
            $response = $this->actingAs($admin, 'admin')->get(route($route));
            $this->assertSame($expected === '-' ? 403 : 200, $response->status(), "$role / $route");
        }
    }

    public function test_every_page_renders_with_demo_data(): void
    {
        $this->seed(DemoSeeder::class);
        $this->actingAs(Admin::where('role', 'super')->first(), 'admin');
        $this->withoutExceptionHandling();

        foreach (collect(config('navigation'))->flatMap(fn ($s) => $s['items']) as [, , , $route]) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('admin.boxes.create'))->assertOk()->assertSee('Pharmacie Sans Box');
        $this->get(route('admin.admins.journal'))->assertOk();

        foreach ([
            'admin.admins.show' => Admin::all(), 'admin.clients.show' => Client::all(), 'admin.boxes.show' => CollectionBox::all(),
            'admin.kyc.show' => Pharmacy::where('status', 'pending')->get(), 'admin.pharmacies.show' => Pharmacy::where('status', 'active')->get(),
            'admin.searches.show' => Search::all(), 'admin.tickets.show' => Ticket::all(),
        ] as $route => $models) {
            $this->assertNotEmpty($models, $route);
            foreach ($models as $model) {
                $this->get(route($route, $model))->assertOk();
            }
        }
    }

    public function test_demo_seeder_can_run_twice(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);
        $this->assertSame(12, Client::count());
    }

    public function test_read_only_role_cannot_modify(): void
    {
        $client = Client::factory()->create();
        $this->actingAs(Admin::factory()->role('lecture')->create(), 'admin');

        $this->get(route('admin.clients.show', $client))->assertOk()->assertDontSee('Créditer');
        $this->post(route('admin.clients.credit', $client), ['amount' => 500, 'reason' => 'x'])->assertForbidden();
        $this->assertSame(0, $client->fresh()->wallet);
    }
}
