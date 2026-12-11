<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'aicha.koffi@rapidpharma.ci';

    private function requestCode(): void
    {
        $this->api['POST auth/code'] = [200, ['data' => ['expires_in' => 600, 'resend_in' => 42]]];
        $this->post(route('admin.login.send'), ['email' => self::EMAIL])->assertRedirect(route('admin.login.code'));
    }

    private function logIn(string $role = 'super'): void
    {
        $this->requestCode();
        $this->api['POST auth/verify'] = [200, ['data' => ['token' => 'jeton-api', 'admin' => $this->account($role)]]];
        $this->api['GET me'] = [200, ['data' => $this->account($role)]];
        $this->post(route('admin.login.verify'), ['code' => '123456'])->assertRedirect(route('admin.dashboard'));
        auth('admin')->forgetUser();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/admin');
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get(route('admin.login'))->assertOk();
        $this->get(route('admin.login.code'))->assertRedirect(route('admin.login'));
        Http::assertNothingSent();
    }

    public function test_rg01_login_with_code_then_logout(): void
    {
        $this->requestCode();
        $this->get(route('admin.login.code'))->assertOk()->assertSee(self::EMAIL)->assertSee('Valable 10 minutes')->assertSee('Renvoyer dans 42 s');
        $this->logIn();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'auth/verify') && $r->data() === ['email' => self::EMAIL, 'code' => '123456']);

        // Le jeton n'est jamais gardé en clair ni envoyé au navigateur.
        $this->assertNotSame('jeton-api', session('api_token'));
        $this->get('/admin')->assertOk()->assertSee('Aïcha Koffi')->assertSee('Super-administrateur')->assertDontSee('jeton-api');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'admin/me') && $r->hasHeader('Authorization', 'Bearer jeton-api') && $r->hasHeader('X-Forwarded-For', '127.0.0.1'));

        $this->api['POST auth/logout'] = [204, []];
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertNull(session('api_token'));
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_logout_works_when_api_is_down(): void
    {
        $this->logIn();
        $this->api['GET me'] = $this->api['POST auth/logout'] = null;
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertNull(session('api_token'));
    }

    public function test_rg03_api_errors_are_shown(): void
    {
        $this->requestCode();
        $verify = fn () => $this->post(route('admin.login.verify'), ['code' => '000000']);

        $this->api['POST auth/verify'] = [422, ['error' => 'otp_invalid', 'message' => 'Code incorrect.', 'attempts_left' => 2]];
        $verify()->assertSessionHasErrors(['code' => 'Code incorrect. Essais restants : 2.']);
        $this->api['POST auth/verify'] = [429, ['error' => 'otp_locked', 'message' => 'Trop de codes incorrects. Réessayez dans 15 min.', 'retry_after' => 900]];
        $verify()->assertSessionHasErrors(['code' => 'Trop de codes incorrects. Réessayez dans 15 min.']);
        $this->assertNull(session('api_token'));

        $this->api['POST auth/code'] = [429, ['error' => 'otp_too_many_requests', 'message' => 'Patientez.']];
        $this->post(route('admin.login.resend'))->assertSessionHasErrors(['api' => 'Patientez.']);
        $this->api['POST auth/code'] = null;
        $this->from(route('admin.login'))->followingRedirects()->post(route('admin.login.send'), ['email' => self::EMAIL])
            ->assertOk()->assertSee('momentanément indisponible');
    }

    public function test_rg07_invitation_is_accepted_only_after_confirmation(): void
    {
        // Ouvrir le lien n'appelle pas l'API : une messagerie qui le visite ne consomme pas l'invitation.
        $this->get('/invitation/abc')->assertOk()->assertSee('Activer mon compte');
        Http::assertNothingSent();

        $this->api['POST auth/invitation'] = [422, ['error' => 'invitation_invalid', 'message' => "Cette invitation n'est plus valable."]];
        $this->from('/invitation/abc')->post('/invitation/abc')->assertRedirect('/invitation/abc')->assertSessionHasErrors('api');

        $this->api['POST auth/invitation'] = [200, ['data' => ['email' => self::EMAIL]]];
        $this->api['POST auth/code'] = [503, ['error' => 'code_not_sent', 'message' => 'Non envoyé.']];
        $this->post('/invitation/abc')->assertRedirect(route('admin.login'));

        $this->api['POST auth/code'] = [200, ['data' => ['expires_in' => 600, 'resend_in' => 42]]];
        $this->post('/invitation/abc')->assertRedirect(route('admin.login.code'));
        $this->get(route('admin.login.code'))->assertSee(self::EMAIL)->assertSee('Votre compte est activé.');
    }

    public function test_rg15_account_is_read_again_on_each_page(): void
    {
        $this->logIn();
        $this->get(route('admin.treasury.index'))->assertOk();

        $this->api['GET me'] = [200, ['data' => $this->account('support')]];
        auth('admin')->forgetUser();
        $this->get(route('admin.treasury.index'))->assertForbidden();

        $this->api['GET me'] = [403, ['error' => 'account_disabled', 'message' => 'Désactivé.']];
        auth('admin')->forgetUser();
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_expired_token_or_api_down(): void
    {
        $this->logIn();
        $this->api['GET me'] = null;
        $this->get('/admin')->assertStatus(503)->assertSee('momentanément indisponible');

        $this->api['GET me'] = [401, ['message' => 'Unauthenticated.']];
        auth('admin')->forgetUser();
        $this->get('/admin')->assertRedirect(route('admin.login'));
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
