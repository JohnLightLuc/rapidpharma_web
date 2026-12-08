<?php

namespace App\Services;

use App\Models\PharmacyUser;
use App\Models\PharmacyUserOtp;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class OtpService
{
    public function send(PharmacyUser $user, string $channel): void
    {
        $c = config('rapidpharma.otp');
        $code = str_pad((string) random_int(0, 10 ** $c['length'] - 1), $c['length'], '0', STR_PAD_LEFT);
        PharmacyUserOtp::where('pharmacy_user_id', $user->id)->whereNull('consumed_at')->update(['consumed_at' => now()]);
        PharmacyUserOtp::create(['pharmacy_user_id' => $user->id, 'code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes($c['ttl'])]);
        Log::info("OTP officine ({$channel}) pour {$user->phone} : {$code}"); // À remplacer par SMS / e-mail.
    }

    /** @return 'ok'|'invalid'|'expired'|'locked' */
    public function verify(PharmacyUser $user, string $code): string
    {
        $c = config('rapidpharma.otp');
        $otp = PharmacyUserOtp::where('pharmacy_user_id', $user->id)->whereNull('consumed_at')->latest()->first();
        if (! $otp || $otp->expires_at->isPast()) {
            return 'expired';
        }
        if ($otp->locked_until?->isFuture()) {
            return 'locked';
        }
        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');
            if ($otp->attempts >= $c['max_attempts']) {
                $otp->update(['locked_until' => now()->addMinutes($c['lock'])]);

                return 'locked';
            }

            return 'invalid';
        }
        $otp->update(['consumed_at' => now()]);

        return 'ok';
    }
}
