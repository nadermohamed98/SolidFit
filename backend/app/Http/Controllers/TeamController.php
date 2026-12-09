<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Models\InbodyScan;
use App\Models\MealPlan;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\Team;
use App\Models\TeamPlayer;
use App\Models\User;
use App\Models\WorkoutPlan;
use App\Services\Billing\EntitlementService;
use App\Services\Team\CoachAccess;
use App\Services\Team\TeamContext;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Coach Bundle: a coach's teams and players. The player's own data (profile, InBody, plans) is handled by the
 * member controllers on /team/players/{player}/… routes (see ActAsTeamPlayer); this controller covers the rest.
 */
class TeamController extends Controller
{
    /** Default profile values for a new player; the coach can change them on the player's page. */
    public const PLAYER_DEFAULTS = ['activity_level' => 'active', 'training_days_per_week' => 4, 'meals_per_day' => 4, 'monthly_food_budget_egp' => 4500];

    public function __construct(private CoachAccess $access, private EntitlementService $entitlements) {}

    /** The coach's teams with every player's latest numbers. Still shown (read-only) after the plan expires. */
    public function index(Request $request): JsonResponse
    {
        $coach = $request->user();
        $active = $this->access->isActive($coach);
        $teams = $coach->coachedTeams()->orderBy('created_at')->get();

        $memberships = TeamPlayer::query()
            ->whereNull('removed_at')
            ->whereIn('team_id', $teams->pluck('id'))
            ->with(['player.profile', 'player.inbodyScans' => fn ($q) => $q->orderByDesc('measured_on')->orderByDesc('id')])
            ->orderBy('added_at')
            ->get()
            ->groupBy('team_id');

        $plan = $this->entitlements->planFor($coach);
        $lastCoachPlan = $active ? $plan : $coach->subscriptions()->whereHas('plan', fn ($q) => $q->coachTiers())->latest('ends_at')->with('plan')->first()?->plan;

        return response()->json([
            'active' => $active,
            'plan' => $lastCoachPlan ? ['key' => $lastCoachPlan->key, 'name' => $lastCoachPlan->name()] : null,
            'ends_at' => $active ? $this->entitlements->activeUntil($coach)?->toIso8601String() : null,
            'limits' => $active ? $this->limits($coach) : null,
            'teams' => $teams->map(fn (Team $team) => [
                ...$this->teamData($team),
                'players' => ($memberships[$team->id] ?? collect())->map(fn (TeamPlayer $m) => $this->playerRow($m, $active ? $coach : null))->values(),
            ]),
            'sports' => collect(config('sports.sports'))->map(fn ($s, $key) => ['key' => $key, 'label' => $s['label'][app()->getLocale()] ?? $s['label']['en']])->values(),
            'phases' => collect(config('sports.phases'))->map(fn ($p, $key) => ['key' => $key, 'label' => $p['label'][app()->getLocale()] ?? $p['label']['en']])->values(),
        ]);
    }

    public function storeTeam(Request $request): JsonResponse
    {
        $coach = $request->user();
        $this->access->ensureActive($coach);
        $team = $coach->coachedTeams()->create($this->validateTeam($request));

        return response()->json([...$this->teamData($team), 'players' => []], 201);
    }

    public function updateTeam(Request $request, int $team): JsonResponse
    {
        $coach = $request->user();
        $this->access->ensureActive($coach);
        $model = $this->access->team($coach, $team);
        $model->update($this->validateTeam($request, partial: true));

        return response()->json($this->teamData($model));
    }

    /** Deleting a team removes its players from it; their accounts and data stay. */
    public function destroyTeam(Request $request, int $team): JsonResponse
    {
        $coach = $request->user();
        $this->access->ensureActive($coach);
        $this->access->team($coach, $team)->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * Add a player with their main data. Kids need no phone. With a phone, the player can later log in by OTP and
     * lands on this same account; a phone that already has an account links that account.
     */
    public function storePlayer(Request $request, int $team): JsonResponse
    {
        $coach = $request->user();
        $this->access->ensureActive($coach);
        $model = $this->access->team($coach, $team);
        $this->entitlements->check($coach, 'team_players');

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['nullable', 'string', 'max:20'],
            'sex' => ['required', Rule::in(Profile::SEXES)],
            'age' => ['required', 'integer', 'between:5,80'],
            'height_cm' => ['required', 'numeric', 'between:90,230'],
            'goal' => ['required', Rule::in(Profile::GOALS)],
            'position' => ['nullable', 'string', 'max:40'],
            'training_location' => ['nullable', Rule::in(Profile::TRAINING_LOCATIONS)],
        ]);

        $phone = null;
        if (filled($data['phone'] ?? null)) {
            $phone = Phone::normalize($data['phone']) ?? throw ValidationException::withMessages(['phone' => __('team.phone_invalid')]);
        }

        $player = DB::transaction(function () use ($coach, $model, $data, $phone) {
            $existing = $phone ? User::withTrashed()->where('phone', $phone)->first() : null;
            if ($existing && ($existing->id === $coach->id || $existing->isAdmin())) {
                throw ValidationException::withMessages(['phone' => __('team.phone_not_allowed')]);
            }
            if ($existing && TeamPlayer::where('team_id', $model->id)->where('player_id', $existing->id)->whereNull('removed_at')->exists()) {
                throw ValidationException::withMessages(['phone' => __('team.already_in_team')]);
            }

            $player = $existing ?? User::create(['name' => $data['name'], 'phone' => $phone, 'locale' => $coach->locale ?? app()->getLocale()]);
            if ($player->trashed()) {
                $player->restore();
            }

            // The coach's numbers become the player's profile; an existing member's other settings are kept.
            $age = (int) $data['age'];
            $player->profile()->updateOrCreate([], array_merge(
                $player->profile ? [] : self::PLAYER_DEFAULTS,
                [
                    'sex' => $data['sex'],
                    'birthdate' => now()->subYears($age)->subMonths(6)->toDateString(),
                    'height_cm' => $data['height_cm'],
                    'goal' => $data['goal'],
                    // Kids train with their bodyweight by default.
                    'training_location' => $data['training_location'] ?? ($player->profile?->training_location ?? ($age < 18 ? 'home' : 'gym')),
                    'onboarding_completed_at' => $player->profile?->onboarding_completed_at ?? now(),
                ],
            ));

            TeamPlayer::updateOrCreate(
                ['team_id' => $model->id, 'player_id' => $player->id],
                ['position' => $data['position'] ?? null, 'added_at' => now(), 'removed_at' => null],
            );

            return $player;
        });

        $membership = TeamPlayer::where('team_id', $model->id)->where('player_id', $player->id)->with('player.profile', 'player.inbodyScans')->first();

        return response()->json($this->playerRow($membership, $coach), 201);
    }

    public function updatePlayer(Request $request, int $team, int $player): JsonResponse
    {
        $coach = $request->user();
        $this->access->ensureActive($coach);
        $model = $this->access->team($coach, $team);
        $data = $request->validate(['position' => ['nullable', 'string', 'max:40']]);
        $membership = $model->memberships()->whereNull('removed_at')->where('player_id', $player)->firstOrFail();
        $membership->update($data);

        return response()->json($this->playerRow($membership->load('player.profile', 'player.inbodyScans'), $coach));
    }

    /** The player leaves the team. Their account and history stay; the coach just can't reach them any more. */
    public function removePlayer(Request $request, int $team, int $player): JsonResponse
    {
        $coach = $request->user();
        $this->access->ensureActive($coach);
        $this->access->team($coach, $team)->memberships()->whereNull('removed_at')->where('player_id', $player)->firstOrFail()
            ->update(['removed_at' => now()]);

        return response()->json(['ok' => true]);
    }

    /** One player's page: data, progress over time and this month's allowance. (team.player: active coaches only.) */
    public function player(Request $request): JsonResponse
    {
        $context = app(TeamContext::class);
        $player = $context->player->load(['profile', 'healthScreening']);
        $coach = $context->coach;
        $membership = TeamPlayer::whereNull('removed_at')->where('player_id', $player->id)
            ->whereIn('team_id', $coach->coachedTeams()->select('id'))->with('team')->first();
        $scans = $player->inbodyScans()->orderBy('measured_on')->orderBy('id')->get();

        return response()->json([
            'id' => $player->id,
            'name' => $player->name,
            'phone' => $player->phone,
            'can_log_in' => $player->phone !== null,
            'team' => $this->teamData($membership->team),
            'position' => $membership->position,
            'profile' => ProfileController::payload($player),
            'age' => $player->profile?->age(),
            'progress' => $scans->map(fn (InbodyScan $s) => [
                'id' => $s->id,
                'date' => $s->measured_on?->toDateString(),
                'weight_kg' => $s->weight_kg,
                'muscle_kg' => $s->skeletal_muscle_mass_kg,
                'fat_percent' => $s->bodyFatPercent(),
                'fat_kg' => $s->body_fat_mass_kg,
                'visceral' => $s->visceral_fat_level,
                'source' => $s->source,
            ]),
            'change' => $this->change($scans->last(), $scans->first()),
            'usage' => $this->usage($coach, $player),
        ]);
    }

    /** The exercise catalog, for swapping an exercise in a suggested training plan. */
    public function exercises(): JsonResponse
    {
        $ar = app()->getLocale() === 'ar';

        return response()->json(Exercise::active()->orderBy('muscle')->orderBy('name_en')->get()->map(fn ($e) => [
            'id' => $e->id,
            'name' => $ar ? $e->name_ar : $e->name_en,
            'muscle' => $e->muscle,
            'equipment' => $e->equipment,
            'pattern' => $e->pattern,
            'timed' => $e->timed,
        ]));
    }

    /** The coach approves their suggested meal plan; from now on the player sees it. */
    public function confirmMealPlan(Request $request, int $id): JsonResponse
    {
        $plan = $this->subject($request)->mealPlans()->where('status', MealPlan::STATUS_READY)->findOrFail($id);
        $plan->update(['confirmed_at' => $plan->confirmed_at ?? now()]);

        return response()->json(['ok' => true, 'confirmed_at' => $plan->confirmed_at->toIso8601String()]);
    }

    public function confirmWorkout(Request $request, int $id): JsonResponse
    {
        $plan = $this->subject($request)->workoutPlans()->where('status', WorkoutPlan::STATUS_READY)->findOrFail($id);
        $plan->update(['confirmed_at' => $plan->confirmed_at ?? now()]);

        return response()->json(['ok' => true, 'confirmed_at' => $plan->confirmed_at->toIso8601String()]);
    }

    private function validateTeam(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'string', 'min:2', 'max:80'],
            'sport' => [$required, Rule::in(Team::sports())],
            'season_phase' => [$partial ? 'sometimes' : 'nullable', Rule::in(Team::PHASES)],
        ]) + ($partial ? [] : ['season_phase' => $request->input('season_phase') ?? 'in']);
    }

    private function teamData(Team $team): array
    {
        return [
            'id' => $team->id,
            'name' => $team->name,
            'sport' => $team->sport,
            'sport_label' => $team->sportLabel(),
            'season_phase' => $team->season_phase,
            'phase_label' => $team->phaseLabel(),
        ];
    }

    /** One row of the team table. $coach is null when the plan has expired (no allowance shown). */
    private function playerRow(TeamPlayer $m, ?User $coach): array
    {
        $p = $m->player;
        $scans = $p->inbodyScans; // newest first
        $latest = $scans->first();
        $previous = $scans->skip(1)->first();
        $mealPlan = $p->mealPlans()->latest('id')->first(['id', 'status', 'created_by_id', 'user_id', 'confirmed_at']);
        $workout = $p->workoutPlans()->latest('id')->first(['id', 'status', 'created_by_id', 'user_id', 'confirmed_at']);

        $flags = [];
        if (! $latest || $latest->measured_on?->lt(now()->subDays(30))) {
            $flags[] = 'no_recent_inbody';
        }
        if ($mealPlan?->awaitingConfirmation() || $workout?->awaitingConfirmation()) {
            $flags[] = 'awaiting_confirmation';
        }
        if (! $mealPlan) {
            $flags[] = 'no_plan';
        }
        if ($latest && $previous && $latest->bodyFatPercent() !== null && $previous->bodyFatPercent() !== null && $latest->bodyFatPercent() - $previous->bodyFatPercent() >= 1) {
            $flags[] = 'fat_rising';
        }

        return [
            'id' => $p->id,
            'name' => $p->name,
            'age' => $p->profile?->age(),
            'sex' => $p->profile?->sex,
            'goal' => $p->profile?->goal,
            'position' => $m->position,
            'can_log_in' => $p->phone !== null,
            'latest' => $latest ? [
                'date' => $latest->measured_on?->toDateString(),
                'weight_kg' => $latest->weight_kg,
                'fat_percent' => $latest->bodyFatPercent(),
                'muscle_kg' => $latest->skeletal_muscle_mass_kg,
            ] : null,
            'change' => $this->change($latest, $previous),
            'meal_plan' => $mealPlan ? ['status' => $mealPlan->status, 'awaiting_confirmation' => $mealPlan->awaitingConfirmation()] : null,
            'workout' => $workout ? ['status' => $workout->status, 'awaiting_confirmation' => $workout->awaitingConfirmation()] : null,
            'flags' => $flags,
            'usage' => $coach ? $this->usage($coach, $p) : null,
        ];
    }

    /** Difference between two scans (newer minus older), or null with fewer than two. */
    private function change(?InbodyScan $newer, ?InbodyScan $older): ?array
    {
        if (! $newer || ! $older || $newer->is($older)) {
            return null;
        }
        $diff = fn ($a, $b) => $a !== null && $b !== null ? round((float) $a - (float) $b, 1) : null;

        return [
            'since' => $older->measured_on?->toDateString(),
            'weight_kg' => $diff($newer->weight_kg, $older->weight_kg),
            'fat_percent' => $diff($newer->bodyFatPercent(), $older->bodyFatPercent()),
            'muscle_kg' => $diff($newer->skeletal_muscle_mass_kg, $older->skeletal_muscle_mass_kg),
        ];
    }

    /** This month's per-player allowance, e.g. meal plans 5 / 8. */
    private function usage(User $coach, User $player): array
    {
        return collect(['player_meal_plans' => 'meal_plans', 'player_inbody' => 'inbody', 'player_workouts' => 'workouts'])
            ->mapWithKeys(fn ($name, $feature) => [$name => [
                'used' => $this->entitlements->usedForPlayer($player, $feature),
                'limit' => $this->entitlements->enforcedLimit($coach, $feature),
            ]])
            ->all() + ['resets_at' => $this->entitlements->periodEnd('player_meal_plans')->toIso8601String()];
    }

    private function limits(User $coach): array
    {
        return [
            'players' => ['used' => $this->entitlements->activePlayers($coach), 'limit' => $this->entitlements->limit($coach, 'team_players')],
            'per_player' => [
                'meal_plans' => $this->entitlements->enforcedLimit($coach, 'player_meal_plans'),
                'inbody' => $this->entitlements->enforcedLimit($coach, 'player_inbody'),
                'workouts' => $this->entitlements->enforcedLimit($coach, 'player_workouts'),
            ],
        ];
    }
}
