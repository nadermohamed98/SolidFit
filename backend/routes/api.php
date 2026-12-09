<?php

use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\CoachController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\FoodController;
use App\Http\Controllers\FoodPreferenceController;
use App\Http\Controllers\HealthScreeningController;
use App\Http\Controllers\InbodyScanController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\MealPlanController;
use App\Http\Controllers\MeController;
use App\Http\Controllers\NutritionController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicConfigController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamPlanEditController;
use App\Http\Controllers\WorkoutController;
use App\Http\Middleware\EnsureOnboarded;
use Illuminate\Support\Facades\Route;

// Public
Route::get('/config', PublicConfigController::class);
Route::get('/legal/{type}', [LegalController::class, 'show']);
Route::get('/plans', [PlanController::class, 'index']);

Route::prefix('auth')->group(function () {
    Route::post('/otp/request', [OtpController::class, 'request'])->middleware('throttle:20,1');
    Route::post('/otp/verify', [OtpController::class, 'verify'])->middleware('throttle:20,1');
    Route::post('/logout', [OtpController::class, 'logout'])->middleware('auth:sanctum');
});

// Authenticated
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [MeController::class, 'show']);
    Route::patch('/me', [MeController::class, 'update']);
    Route::delete('/me', [MeController::class, 'destroy']);

    Route::post('/legal/accept', [LegalController::class, 'accept']);

    // Paying for Pro by InstaPay
    Route::get('/payments/checkout', [PaymentController::class, 'checkout']);
    Route::post('/payments', [PaymentController::class, 'store'])->middleware('throttle:5,1');
    Route::post('/payments/{id}/cancel', [PaymentController::class, 'cancel'])->whereNumber('id');

    // Onboarding & profile
    Route::get('/foods', [FoodController::class, 'index']);
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::patch('/profile', [ProfileController::class, 'update']);
    Route::put('/health-screening', [HealthScreeningController::class, 'update']);
    Route::put('/food-preferences', [FoodPreferenceController::class, 'update']);
    Route::get('/inbody-scans', [InbodyScanController::class, 'index']);
    Route::post('/inbody-scans', [InbodyScanController::class, 'store']);
    Route::post('/inbody-scans/read-photo', [InbodyScanController::class, 'readPhoto'])
        ->middleware(['entitled:inbody_photo', 'throttle:10,60']);
    Route::delete('/inbody-scans/{id}', [InbodyScanController::class, 'destroy'])->whereNumber('id');
    Route::post('/onboarding/complete', [OnboardingController::class, 'complete']);

    // Nutrition & meal plans (need a completed profile)
    Route::middleware(EnsureOnboarded::class)->group(function () {
        Route::get('/nutrition/targets', [NutritionController::class, 'targets']);

        // Personal workouts (Pro)
        Route::middleware('entitled:personal_workouts')->group(function () {
            Route::post('/workouts', [WorkoutController::class, 'store'])->middleware('throttle:6,60');
            Route::get('/workouts/latest', [WorkoutController::class, 'latest']);
        });

        // AI coach chat (quota: coach_chat per day)
        Route::get('/coach/messages', [CoachController::class, 'index']);
        Route::post('/coach/messages', [CoachController::class, 'store'])->middleware('throttle:15,1');
        Route::delete('/coach/messages', [CoachController::class, 'destroy']);
        Route::post('/meal-plans', [MealPlanController::class, 'store'])->middleware('throttle:10,1');
        Route::get('/meal-plans/latest', [MealPlanController::class, 'latest']);
        Route::get('/meal-plans/{id}', [MealPlanController::class, 'show'])->whereNumber('id');
        Route::post('/meal-plans/{id}/meals/{mealId}/swap', [MealPlanController::class, 'swapMeal'])
            ->whereNumber(['id', 'mealId'])->middleware('throttle:10,1');
        Route::middleware('entitled:plan_feedback')->group(function () {
            Route::put('/meal-plans/{id}/feedback', [FeedbackController::class, 'plan'])->whereNumber('id');
            Route::put('/meal-plans/{id}/meals/{mealId}/feedback', [FeedbackController::class, 'meal'])->whereNumber(['id', 'mealId']);
        });
        Route::get('/meal-plans/{id}/grocery-list', [MealPlanController::class, 'groceryList'])
            ->whereNumber('id')
            ->middleware('entitled:budget_insights');
    });

    // Coach Bundle: a coach's teams and players. The list stays readable after the plan expires;
    // everything else needs a current coach plan.
    Route::prefix('team')->group(function () {
        Route::get('/', [TeamController::class, 'index']);
        Route::get('/exercises', [TeamController::class, 'exercises']);
        Route::post('/teams', [TeamController::class, 'storeTeam']);
        Route::patch('/teams/{team}', [TeamController::class, 'updateTeam'])->whereNumber('team');
        Route::delete('/teams/{team}', [TeamController::class, 'destroyTeam'])->whereNumber('team');
        Route::post('/teams/{team}/players', [TeamController::class, 'storePlayer'])->whereNumber('team')->middleware('throttle:30,1');
        Route::patch('/teams/{team}/players/{player}', [TeamController::class, 'updatePlayer'])->whereNumber(['team', 'player']);
        Route::delete('/teams/{team}/players/{player}', [TeamController::class, 'removePlayer'])->whereNumber(['team', 'player']);

        // One player: the member endpoints, acting on the player (see ActAsTeamPlayer).
        Route::prefix('players/{player}')->whereNumber('player')->middleware('team.player')->group(function () {
            Route::get('/', [TeamController::class, 'player']);
            Route::get('/profile', [ProfileController::class, 'show']);
            Route::patch('/profile', [ProfileController::class, 'update']);
            Route::put('/health-screening', [HealthScreeningController::class, 'update']);
            Route::put('/food-preferences', [FoodPreferenceController::class, 'update']);
            Route::get('/inbody-scans', [InbodyScanController::class, 'index']);
            Route::post('/inbody-scans', [InbodyScanController::class, 'store']);
            Route::post('/inbody-scans/read-photo', [InbodyScanController::class, 'readPhoto'])->middleware('throttle:20,60');
            Route::delete('/inbody-scans/{id}', [InbodyScanController::class, 'destroy'])->whereNumber('id');
            Route::get('/nutrition/targets', [NutritionController::class, 'targets']);

            Route::post('/meal-plans', [MealPlanController::class, 'store'])->middleware('throttle:10,1');
            Route::get('/meal-plans/latest', [MealPlanController::class, 'latest']);
            Route::get('/meal-plans/{id}', [MealPlanController::class, 'show'])->whereNumber('id');
            Route::get('/meal-plans/{id}/grocery-list', [MealPlanController::class, 'groceryList'])->whereNumber('id');
            Route::post('/meal-plans/{id}/meals/{mealId}/swap', [MealPlanController::class, 'swapMeal'])->whereNumber(['id', 'mealId'])->middleware('throttle:10,1');
            Route::post('/meal-plans/{id}/confirm', [TeamController::class, 'confirmMealPlan'])->whereNumber('id');
            Route::patch('/meal-plans/{id}/meals/{mealId}', [TeamPlanEditController::class, 'updateMeal'])->whereNumber(['id', 'mealId']);
            Route::post('/meal-plans/{id}/meals/{mealId}/items', [TeamPlanEditController::class, 'storeItem'])->whereNumber(['id', 'mealId']);
            Route::patch('/meal-plans/{id}/items/{itemId}', [TeamPlanEditController::class, 'updateItem'])->whereNumber(['id', 'itemId']);
            Route::delete('/meal-plans/{id}/items/{itemId}', [TeamPlanEditController::class, 'destroyItem'])->whereNumber(['id', 'itemId']);

            Route::post('/workouts', [WorkoutController::class, 'store'])->middleware('throttle:6,60');
            Route::get('/workouts/latest', [WorkoutController::class, 'latest']);
            Route::post('/workouts/{id}/confirm', [TeamController::class, 'confirmWorkout'])->whereNumber('id');
            Route::patch('/workouts/{id}/exercises/{exerciseId}', [TeamPlanEditController::class, 'updateExercise'])->whereNumber(['id', 'exerciseId']);
            Route::delete('/workouts/{id}/exercises/{exerciseId}', [TeamPlanEditController::class, 'destroyExercise'])->whereNumber(['id', 'exerciseId']);
        });
    });
});
