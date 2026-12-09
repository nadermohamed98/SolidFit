<?php

namespace App\Http\Controllers;

use App\Models\HealthScreening;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class HealthScreeningController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $rules = array_fill_keys(HealthScreening::FLAGS, ['required', 'boolean']) + [
            'medications' => ['nullable', 'string', 'max:1000'],
            'other_allergies' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'consult_acknowledged' => ['sometimes', 'boolean'],
        ];
        $data = $request->validate($rules);

        $user = $this->subject($request);
        $acknowledged = (bool) ($data['consult_acknowledged'] ?? false);
        unset($data['consult_acknowledged']);

        $screening = $user->healthScreening()->firstOrNew();
        $screening->fill($data);

        if ($screening->needsCaution() && ! $acknowledged) {
            throw ValidationException::withMessages(['consult_acknowledged' => __('profile.consult_required')]);
        }

        $screening->consult_acknowledged_at = $screening->needsCaution()
            ? ($screening->consult_acknowledged_at ?? now())
            : null;
        $screening->save();

        return response()->json(ProfileController::payload($user->refresh()));
    }
}
