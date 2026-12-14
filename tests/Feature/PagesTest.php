<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Chaque écran s'affiche avec l'API vide et respecte la matrice des rôles. */
class PagesTest extends TestCase
{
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
        $admin = $this->signIn($role);
        $items = collect(config('navigation'))->flatMap(fn ($s) => $s['items']);
        $this->assertEqualsCanonicalizing(array_keys(self::MATRIX), $items->pluck(0)->unique()->values()->all()); // Messages du site : module tickets

        foreach ($items as [$module, , , $route]) {
            $expected = self::MATRIX[$module][$column];
            $this->assertSame([$expected !== '-', $expected === 'M'], [$admin->canRead($module), $admin->canWrite($module)], "$role / $module");
            $this->get(route($route))->assertStatus($expected === '-' ? 403 : 200);
        }
    }

    public function test_every_page_renders_with_an_empty_api(): void
    {
        $this->signIn();
        $this->withoutExceptionHandling();

        foreach (collect(config('navigation'))->flatMap(fn ($s) => $s['items']) as [, , , $route]) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('admin.admins.journal'))->assertRedirect(route('admin.admins.index'));
        foreach (array_keys(\App\Http\Controllers\Admin\ProfileController::TABS) as $tab) {
            $this->get(route('admin.profile', ['onglet' => $tab]))->assertOk();
        }
    }
}
