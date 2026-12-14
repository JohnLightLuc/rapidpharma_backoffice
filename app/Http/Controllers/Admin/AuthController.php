<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiAdmin;
use App\Api\ApiClient;
use App\Api\ApiException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Connexion par code. Les règles (durée, essais, blocage) sont appliquées par l'API. */
class AuthController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function showLogin()
    {
        return view('auth.login');
    }

    public function sendCode(Request $request)
    {
        $this->requestCode($request, $request->validate(['email' => ['required', 'email']])['email']);

        return redirect()->route('admin.login.code');
    }

    public function showCode(Request $request)
    {
        if (! $request->session()->has('otp')) {
            return redirect()->route('admin.login');
        }
        $otp = $request->session()->get('otp');

        return view('auth.code', [
            'email' => $otp['email'],
            'minutes' => intdiv($otp['expires_in'], 60),
            'resend' => max(0, $otp['resend_at'] - now()->timestamp),
        ]);
    }

    public function verifyCode(Request $request)
    {
        $code = $request->validate(['code' => ['required', 'digits:6']])['code'];
        if (! $request->session()->has('otp')) {
            return redirect()->route('admin.login');
        }

        try {
            // Appareil de l'administrateur, montré dans ses sessions actives.
            $data = $this->api->post('auth/verify', ['email' => $request->session()->get('otp.email'), 'code' => $code,
                'client_ip' => $request->ip(), 'client_agent' => mb_substr((string) $request->userAgent(), 0, 255) ?: null])['data'];
        } catch (ApiException $e) {
            $left = $e->body['attempts_left'] ?? null;

            return back()->withErrors(['code' => $e->getMessage().($left ? " Essais restants : {$left}." : '')]);
        }

        auth('admin')->login(new ApiAdmin($data['admin']));
        $this->api->remember($data['token']);
        $request->session()->forget('otp');

        return redirect()->intended(route('admin.dashboard'));
    }

    public function resend(Request $request)
    {
        if (! $request->session()->has('otp')) {
            return redirect()->route('admin.login');
        }
        $this->requestCode($request, $request->session()->get('otp.email'));

        return back()->with('status', 'Un nouveau code a été envoyé.');
    }

    /** Simple page de confirmation : les messageries qui ouvrent les liens ne doivent pas consommer l'invitation. */
    public function showInvite(string $token)
    {
        return view('auth.invitation', ['token' => $token]);
    }

    public function acceptInvite(Request $request, string $token)
    {
        $email = $this->api->post('auth/invitation', ['token' => $token])['data']['email'];

        try {
            $this->requestCode($request, $email);
        } catch (ApiException) {
            return redirect()->route('admin.login')->with('status', 'Votre compte est activé. Demandez un code pour vous connecter.');
        }

        return redirect()->route('admin.login.code')->with('status', 'Votre compte est activé.');
    }

    public function logout(Request $request)
    {
        // La sortie reste possible même si l'API ne répond pas.
        if ($this->api->hasToken()) {
            rescue(fn () => $this->api->post('auth/logout'));
        }
        auth('admin')->forgetUser();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    private function requestCode(Request $request, string $email): void
    {
        $data = $this->api->post('auth/code', ['email' => $email])['data'];
        $request->session()->put('otp', [
            'email' => $email,
            'expires_in' => $data['expires_in'],
            'resend_at' => now()->timestamp + $data['resend_in'],
        ]);
    }
}
