<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Services\OrganismeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficinesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(Admin::factory()->role('ref')->create(), 'admin');
    }

    public function test_rg72_rg73_organisme_name_is_normalized_and_never_duplicated(): void
    {
        $service = app(OrganismeService::class);
        $a = $service->findOrDeclare('  mutuelle   générale ', 'mutuelle', 'client', 1);
        $b = $service->findOrDeclare('Mutuelle Générale', 'mutuelle', 'pharmacy', 1);
        $this->assertSame('MUTUELLE GÉNÉRALE', $a->name);
        $this->assertTrue($a->is($b));
    }
}
