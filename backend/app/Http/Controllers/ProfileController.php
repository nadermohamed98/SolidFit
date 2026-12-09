<?php

namespace App\Http\Controllers;

use App\Models\FoodPreference;
use App\Models\HealthScreening;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /** Everything onboarding collects, so the wizard can resume where the user left off. */
    public function show(Request $request): JsonResponse
    {
        return response()->json($this->payload($this->subject($request)));
    }

    /** Partial update: each onboarding step sends only its own fields. */
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:80'],
            'sex' => ['sometimes', 'required', Rule::in(Profile::SEXES)],
            // Members must be 18+ (Terms). A coach's players can be kids (5+). 1920 is a sanity floor.
            'birthdate' => ['sometimes', 'required', 'date', 'before_or_equal:'.now()->subYears($this->actingCoach() ? 5 : 18)->toDateString(), 'after:1920-01-01'],
            'height_cm' => ['sometimes', 'required', 'numeric', 'between:'.($this->actingCoach() ? 90 : 120).',230'],
            'activity_level' => ['sometimes', 'required', Rule::in(Profile::ACTIVITY_LEVELS)],
            'goal' => ['sometimes', 'required', Rule::in(Profile::GOALS)],
            'target_weight_kg' => ['sometimes', 'nullable', 'numeric', 'between:35,250'],
            'training_days_per_week' => ['sometimes', 'required', 'integer', 'between:0,7'],
            'training_location' => ['sometimes', 'required', Rule::in(Profile::TRAINING_LOCATIONS)],
            'meals_per_day' => ['sometimes', 'required', 'integer', 'between:2,6'],
            'monthly_food_budget_egp' => ['sometimes', 'required', 'integer', 'between:500,200000'],
        ], [
            'birthdate.before_or_equal' => __('profile.under_18'),
        ]);

        $user = $this->subject($request);

        if (array_key_exists('name', $data)) {
            $user->update(['name' => $data['name']]);
            unset($data['name']);
        }

        $user->profile()->updateOrCreate([], $data);

        return response()->json($this->payload($user->refresh()));
    }

    public static function payload(User $user): array
    {
        $user->loadMissing(['profile', 'healthScreening', 'latestInbodyScan']);
        $health = $user->healthScreening;
        $prefs = $user->foodPreferences()->get(['food_id', 'type'])->groupBy('type');

        return [
            'name' => $user->name,
            'profile' => $user->profile,
            'health' => $health ? [
                ...$health->only([...HealthScreening::FLAGS, 'medications', 'other_allergies', 'notes']),
                'needs_caution' => $health->needsCaution(),
                'consult_acknowledged' => $health->consult_acknowledged_at !== null,
            ] : null,
            'latest_inbody' => $user->latestInbodyScan,
            'food_preferences' => collect(FoodPreference::TYPES)
                ->mapWithKeys(fn (string $type) => [$type => $prefs->get($type, collect())->pluck('food_id')->values()]),
            'missing' => self::missing($user),
            'onboarded' => $user->isOnboarded(),
        ];
    }

    /** @return list<string> onboarding sections still incomplete */
    public static function missing(User $user): array
    {
        $missing = [];
        $profile = $user->profile;

        if (blank($user->name)) {
            $missing[] = 'name';
        }
        if (! $profile || $profile->missingFields() !== []) {
            $missing[] = 'profile';
        }
        if (! $user->latestInbodyScan) {
            $missing[] = 'body';
        }
        $health = $user->healthScreening;
        if (! $health || ($health->needsCaution() && ! $health->consult_acknowledged_at)) {
            $missing[] = 'health';
        }

        return $missing;
    }
}
