<?php

namespace App\Services\Otp;

class OtpMessage
{
    public static function text(string $code, string $locale): string
    {
        $minutes = (int) config('solidfit.otp.ttl_minutes');

        return $locale === 'ar'
            ? "كود الدخول لسوليد فِت: {$code}\nصالح لمدة {$minutes} دقائق. لا تشاركه مع أي شخص."
            : "Your SolidFit login code: {$code}\nValid for {$minutes} minutes. Don't share it with anyone.";
    }
}
