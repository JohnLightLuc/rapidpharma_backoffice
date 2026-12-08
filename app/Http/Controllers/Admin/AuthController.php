<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\AuditService;
use App\Services\OtpService;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function showLogin()
    {
        return view('auth.login');
    }

    public function sendCode(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $admin = Admin::where('email', mb_strtolower($data['email']))->first();

        // Réponse identique que le compte existe ou non (pas d'énumération).
        if ($admin && $admin->isActive()) {
            $this->otp->send($admin);
        }
        $request->session()->put('otp_email', $data['email']);

        return redirect()->route('admin.login.code');
    }

    public function showCode(Request $request)
    {
        abort_unless($request->session()->has('otp_email'), 302, '', ['Location' => route('admin.login')]);

        return view('auth.code', ['email' => $request->session()->get('otp_email'), 'resend' => config('rapidpharma.otp.resend')]);
    }

    public function verifyCode(Request $request)
    {
        $request->validate(['code' => ['required', 'digits:'.config('rapidpharma.otp.length')]]);
        $admin = Admin::where('email', $request->session()->get('otp_email'))->first();
        $result = $admin ? $this->otp->verify($admin, $request->code) : 'invalid';

        if ($result !== 'ok') {
            $msg = [
                'invalid' => 'Code incorrect.',
                'expired' => 'Code expiré. Demandez un nouveau code.',
                'locked' => 'Trop de tentatives. Réessayez dans '.config('rapidpharma.otp.lock').' minutes.',
            ][$result];

            return back()->withErrors(['code' => $msg]);
        }

        auth('admin')->login($admin, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->forget('otp_email');
        $admin->update(['last_login_at' => now()]);
        AuditService::log('Connexion', $admin->email);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function resend(Request $request)
    {
        if ($admin = Admin::where('email', $request->session()->get('otp_email'))->where('status', 'active')->first()) {
            $this->otp->send($admin);
        }

        return back()->with('status', 'Un nouveau code a été envoyé.');
    }

    public function acceptInvite(string $token)
    {
        $admin = Admin::where('invite_token', $token)->where('invite_expires_at', '>', now())->firstOrFail();
        $admin->update(['status' => 'active', 'invite_token' => null, 'invite_expires_at' => null]);
        session(['otp_email' => $admin->email]);
        $this->otp->send($admin);

        return redirect()->route('admin.login.code');
    }

    public function logout(Request $request)
    {
        AuditService::log('Déconnexion');
        auth('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
