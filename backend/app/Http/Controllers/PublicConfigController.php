<?php

namespace App\Http\Controllers;

use App\Services\Otp\OtpManager;
use Illuminate\Http\JsonResponse;

/** Non-secret settings the frontend needs before login. */
class PublicConfigController extends Controller
{
    public function __invoke(OtpManager $otp): JsonResponse
    {
        return response()->json([
            'otp' => [
                'channels' => $otp->enabledChannels(),
                'length' => config('solidfit.otp.length'),
            ],
        ]);
    }
}
