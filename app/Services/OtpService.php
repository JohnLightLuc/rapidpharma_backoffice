<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\AdminOtp;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class OtpService
{
    public function send(Admin $admin): AdminOtp
    {
        $cfg = config('rapidpharma.otp');
        $code = str_pad((string) random_int(0, 10 ** $cfg['length'] - 1), $cfg['length'], '0', STR_PAD_LEFT);

        AdminOtp::where('admin_id', $admin->id)->whereNull('consumed_at')->update(['consumed_at' => now()]);
        $otp = AdminOtp::create([
            'admin_id' => $admin->id,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes($cfg['ttl']),
        ]);

        // À remplacer par l'envoi e-mail / SMS réel.
        Log::info("OTP RapidPharma pour {$admin->email} : {$code}");

        return $otp;
    }

    /** @return 'ok'|'invalid'|'expired'|'locked' */
    public function verify(Admin $admin, string $code): string
    {
        $cfg = config('rapidpharma.otp');
        $otp = AdminOtp::where('admin_id', $admin->id)->whereNull('consumed_at')->latest()->first();

        if (! $otp) {
            return 'expired';
        }
        if ($otp->locked_until && $otp->locked_until->isFuture()) {
            return 'locked';
        }
        if ($otp->expires_at->isPast()) {
            return 'expired';
        }
        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');
            if ($otp->attempts >= $cfg['max_attempts']) {
                $otp->update(['locked_until' => now()->addMinutes($cfg['lock'])]);

                return 'locked';
            }

            return 'invalid';
        }
        $otp->update(['consumed_at' => now()]);

        return 'ok';
    }
}
