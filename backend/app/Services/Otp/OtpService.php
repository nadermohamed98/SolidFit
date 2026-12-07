<?php

namespace App\Services\Otp;

use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public function __construct(private OtpManager $manager) {}

    /**
     * Generate and send a code. Throws ValidationException (422/429-style message) on limits.
     *
     * @return int seconds until the user may request another code
     */
    public function request(string $phone, string $channel, string $locale, string $ip): int
    {
        $cfg = config('solidfit.otp');

        if (! $this->manager->channelEnabled($channel)) {
            throw ValidationException::withMessages(['channel' => __('otp.channel_unavailable')]);
        }

        $latest = OtpCode::where('phone', $phone)->latest('id')->first();
        if ($latest && $latest->created_at->diffInSeconds(now()) < $cfg['resend_cooldown_seconds']) {
            $wait = (int) ceil($cfg['resend_cooldown_seconds'] - $latest->created_at->diffInSeconds(now()));
            throw ValidationException::withMessages(['phone' => __('otp.wait', ['seconds' => $wait])]);
        }

        $window = $cfg['window_minutes'] * 60;
        foreach ([["otp:phone:{$phone}", $cfg['max_per_phone']], ["otp:ip:{$ip}", $cfg['max_per_ip']]] as [$key, $max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
                throw ValidationException::withMessages(['phone' => __('otp.too_many', ['minutes' => $minutes])]);
            }
        }

        $code = $this->testCodeFor($phone) ?? $this->generate($cfg['length']);

        OtpCode::where('phone', $phone)->whereNull('consumed_at')->update(['consumed_at' => now()]);
        OtpCode::create([
            'phone' => $phone,
            'channel' => $channel,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes($cfg['ttl_minutes']),
            'ip' => $ip,
        ]);

        foreach (["otp:phone:{$phone}", "otp:ip:{$ip}"] as $key) {
            RateLimiter::hit($key, $window);
        }

        if ($this->testCodeFor($phone) === null) {
            try {
                $this->manager->senderFor($channel)->send($phone, $code, $channel, $locale);
            } catch (OtpDeliveryException $e) {
                report($e);
                throw ValidationException::withMessages(['phone' => __('otp.send_failed')]);
            }
        }

        return $cfg['resend_cooldown_seconds'];
    }

    /** True when the code is valid; consumes it. Wrong guesses count towards max_attempts. */
    public function verify(string $phone, string $code): bool
    {
        $otp = OtpCode::where('phone', $phone)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $otp) {
            return false;
        }

        if ($otp->attempts >= config('solidfit.otp.max_attempts')) {
            $otp->update(['consumed_at' => now()]);

            return false;
        }

        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');

            return false;
        }

        $otp->update(['consumed_at' => now()]);

        return true;
    }

    private function generate(int $length): string
    {
        return str_pad((string) random_int(0, 10 ** $length - 1), $length, '0', STR_PAD_LEFT);
    }

    private function testCodeFor(string $phone): ?string
    {
        $code = config('solidfit.otp_test_code');

        return $code && in_array($phone, config('solidfit.otp_test_numbers'), true) ? (string) $code : null;
    }
}
