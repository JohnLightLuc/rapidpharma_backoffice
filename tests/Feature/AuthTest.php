<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AdminOtp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /** Demande un code par le formulaire et le relit dans le journal applicatif. */
    private function requestCode(Admin $admin): string
    {
        $code = null;
        Log::shouldReceive('info')->andReturnUsing(function (string $message) use (&$code) {
            $code = substr($message, -6);
        });
        $this->post(route('admin.login.send'), ['email' => $admin->email])->assertRedirect(route('admin.login.code'));
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $code);

        return $code;
    }

    private function wrong(string $code): string
    {
        return $code === '000000' ? '111111' : '000000';
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/admin');
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get(route('admin.login'))->assertOk();
        $this->get(route('admin.login.code'))->assertRedirect(route('admin.login'));
    }

    public function test_rg01_rg08_login_with_code_then_logout_are_audited(): void
    {
        $admin = Admin::factory()->create();
        $code = $this->requestCode($admin);
        $this->get(route('admin.login.code'))->assertOk()->assertSee($admin->email);

        $this->post(route('admin.login.verify'), ['code' => $code])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertNotNull($admin->fresh()->last_login_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Connexion', 'admin_id' => $admin->id]);

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
        $this->assertDatabaseHas('audit_logs', ['action' => 'Déconnexion', 'admin_id' => $admin->id]);
    }

    public function test_rg02_code_expires_after_10_minutes(): void
    {
        $code = $this->requestCode(Admin::factory()->create());
        $this->travel(11)->minutes();
        $this->post(route('admin.login.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest('admin');
    }

    public function test_rg02_new_code_invalidates_previous_one(): void
    {
        $admin = Admin::factory()->create();
        $this->requestCode($admin);
        $this->post(route('admin.login.resend'));
        $this->assertSame(1, AdminOtp::where('admin_id', $admin->id)->whereNull('consumed_at')->count());
    }

    public function test_rg03_three_errors_lock_the_code(): void
    {
        $code = $this->requestCode(Admin::factory()->create());
        for ($i = 0; $i < 3; $i++) {
            $this->post(route('admin.login.verify'), ['code' => $this->wrong($code)])->assertSessionHasErrors('code');
        }
        $this->post(route('admin.login.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest('admin');
    }

    public function test_rg05_rg06_unknown_or_inactive_accounts_get_same_answer_and_no_code(): void
    {
        Admin::factory()->create(['email' => 'off@rapidpharma.ci', 'status' => 'disabled']);
        Admin::factory()->create(['email' => 'invite@rapidpharma.ci', 'status' => 'invited']);

        foreach (['off@rapidpharma.ci', 'invite@rapidpharma.ci', 'inconnu@rapidpharma.ci'] as $email) {
            $this->post(route('admin.login.send'), ['email' => $email])->assertRedirect(route('admin.login.code'));
        }
        $this->assertDatabaseCount('admin_otps', 0);
    }

    public function test_rg07_invitation_activates_account_within_48_hours(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin')
            ->post(route('admin.admins.invite'), ['name' => 'Awa', 'email' => 'awa@rapidpharma.ci', 'role' => 'support'])->assertSessionHasNoErrors();
        auth('admin')->logout();
        $invited = Admin::where('email', 'awa@rapidpharma.ci')->firstOrFail();
        $url = route('admin.invite.accept', $invited->invite_token);

        $this->travel(49)->hours();
        $this->get($url)->assertNotFound();
        $this->travelBack();
        $this->get($url)->assertRedirect(route('admin.login.code'));
        $this->assertSame('active', $invited->fresh()->status);
    }

    public function test_disabled_admin_loses_access_on_next_request(): void
    {
        $admin = Admin::factory()->create();
        $admin->update(['status' => 'disabled']);
        $this->actingAs($admin, 'admin')->get('/admin')->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
    }

    public function test_rg13_rg14_protect_last_super_and_own_account(): void
    {
        $me = Admin::factory()->create();
        $this->actingAs($me, 'admin');
        $this->post(route('admin.admins.role', $me), ['role' => 'support'])->assertStatus(422);
        $this->post(route('admin.admins.status', $me), ['status' => 'disabled'])->assertStatus(422);

        $other = Admin::factory()->create();
        $this->post(route('admin.admins.status', $other), ['status' => 'disabled'])->assertRedirect();
        $this->assertSame('disabled', $other->fresh()->status);
    }
}
