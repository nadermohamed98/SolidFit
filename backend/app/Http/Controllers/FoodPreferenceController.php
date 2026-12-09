<?php

namespace App\Http\Controllers;

use App\Models\FoodPreference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FoodPreferenceController extends Controller
{
    /** Replaces all of the user's food preferences: {like: [ids], dislike: [ids], allergy: [ids]}. */
    public function update(Request $request): JsonResponse
    {
        $rules = [];
        foreach (FoodPreference::TYPES as $type) {
            $rules[$type] = ['present', 'array', 'max:200'];
            $rules["{$type}.*"] = ['integer', 'distinct', 'exists:foods,id'];
        }
        $data = $request->validate($rules);

        $all = collect(FoodPreference::TYPES)->flatMap(fn ($t) => $data[$t]);
        if ($all->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages(['like' => __('profile.food_conflict')]);
        }

        $user = $this->subject($request);
        DB::transaction(function () use ($user, $data) {
            $user->foodPreferences()->delete();
            foreach (FoodPreference::TYPES as $type) {
                foreach ($data[$type] as $foodId) {
                    $user->foodPreferences()->create(['food_id' => $foodId, 'type' => $type]);
                }
            }
        });

        return response()->json(ProfileController::payload($user->refresh()));
    }
}
