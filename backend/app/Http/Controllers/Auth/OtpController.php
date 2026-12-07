<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\MeResource;
use App\Models\User;
use App\Services\Otp\OtpService;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class OtpController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function request(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:25'],
            'channel' => ['required', 'in:sms,whatsapp'],
        ]);

        $phone = $this->phoneOrFail($data['phone']);
        $cooldown = $this->otp->request($phone, $data['channel'], app()->getLocale(), $request->ip());

        return response()->json([
            'phone' => $phone,
            'channel' => $data['channel'],
            'resend_in' => $cooldown,
            'expires_in' => config('solidfit.otp.ttl_minutes') * 60,
        ]);
    }

    public function verify(Request $request): MeResource
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:25'],
            'code' => ['required', 'digits:'.config('solidfit.otp.length')],
        ]);

        $phone = $this->phoneOrFail($data['phone']);

        if (! $this->otp->verify($phone, $data['code'])) {
            throw ValidationException::withMessages(['code' => __('otp.invalid_code')]);
        }

        $user = User::withTrashed()->firstOrNew(['phone' => $phone]);
        if ($user->trashed()) {
            // A deleted account signing up again starts fresh.
            $user->restore();
        }
        if (! $user->is_active && $user->exists) {
            throw ValidationException::withMessages(['phone' => __('otp.blocked')]);
        }

        $user->fill([
            'phone_verified_at' => $user->phone_verified_at ?? now(),
            'last_login_at' => now(),
            'locale' => $user->exists ? $user->locale : app()->getLocale(),
        ])->save();

        Auth::guard('web')->login($user, remember: true);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return new MeResource($user->fresh());
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['ok' => true]);
    }

    private function phoneOrFail(string $input): string
    {
        return Phone::normalize($input)
            ?? throw ValidationException::withMessages(['phone' => __('otp.invalid_phone')]);
    }
}
