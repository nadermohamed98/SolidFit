<?php

namespace App\Http\Controllers;

use App\Services\Nutrition\NutritionCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NutritionController extends Controller
{
    /** Current daily targets, recalculated from the latest profile, body scan and health screening. */
    public function targets(Request $request, NutritionCalculator $calculator): JsonResponse
    {
        $user = $this->subject($request);

        return response()->json([
            ...$calculator->forUser($user)->toArray(),
            'needs_caution' => (bool) $user->healthScreening?->needsCaution(),
        ]);
    }
}
