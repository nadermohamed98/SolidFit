<?php

namespace App\Http\Controllers;

use App\Http\Resources\MeResource;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OnboardingController extends Controller
{
    public function complete(Request $request): MeResource
    {
        $user = $request->user();

        if ($user->pendingLegalDocuments()->isNotEmpty()) {
            throw ValidationException::withMessages(['legal' => __('profile.legal_required')]);
        }

        $missing = ProfileController::missing($user);
        if ($missing !== []) {
            throw ValidationException::withMessages(['missing' => [__('profile.incomplete')], 'sections' => $missing]);
        }

        if (! $user->profile->onboarding_completed_at) {
            $user->profile->update(['onboarding_completed_at' => now()]);
        }

        return new MeResource($user->refresh());
    }
}
