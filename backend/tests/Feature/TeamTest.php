<?php

namespace Tests\Feature;

use App\Models\AiUsage;
use App\Models\Food;
use App\Models\LegalDocument;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use App\Settings\AiSettings;
use Database\Seeders\FoodSeeder;
use Database\Seeders\LegalDocumentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Prism\Prism\Enums\FinishReason;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Testing\StructuredResponseFake;
use Prism\Prism\ValueObjects\Usage;
use Tests\TestCase;

/** Coach Bundle: teams, players managed by a coach, per-player allowances and coach suggestions. */
class TeamTest extends TestCase
{
    use RefreshDatabase;

    private User $coach;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([LegalDocumentSeeder::class, FoodSeeder::class]);
        $this->withHeaders(['Accept-Language' => 'en']);

        $s = app(AiSettings::class);
        $s->anthropic_key = 'test-key';
        $s->save();

        $this->coach = $this->member('+201011111111', 'Coach Hany');
        $this->grant($this->coach, 'coach_10');
        $this->actingAs($this->coach);
    }

    private function member(string $phone, string $name): User
    {
        $user = User::create(['phone' => $phone, 'name' => $name]);
        foreach (LegalDocument::all() as $doc) {
            $user->legalAcceptances()->create(['legal_document_id' => $doc->id, 'accepted_at' => now(), 'locale' => 'en']);
        }

        return $user;
    }

    private function grant(User $user, string $plan, int $days = 30): void
    {
        app(EntitlementService::class)->grant($user, Plan::where('key', $plan)->firstOrFail(), $days);
    }

    private function team(): int
    {
        return $this->postJson('/api/team/teams', ['name' => 'U14', 'sport' => 'football', 'season_phase' => 'in'])
            ->assertCreated()->json('id');
    }

    private function addPlayer(int $team, array $data = []): int
    {
        return $this->postJson("/api/team/teams/{$team}/players", $data + [
            'name' => 'Youssef', 'sex' => 'male', 'age' => 13, 'height_cm' => 158, 'goal' => 'lose_fat', 'position' => 'Winger',
        ])->assertCreated()->json('id');
    }

    private function scan(int $player, float $weight = 50, float $fat = 20): void
    {
        $this->postJson("/api/team/players/{$player}/inbody-scans", [
            'measured_on' => now()->toDateString(), 'weight_kg' => $weight, 'body_fat_percent' => $fat,
        ])->assertCreated();
    }

    private function aiPlan(): array
    {
        $id = fn (string $slug) => Food::where('slug', $slug)->value('id');
        $meals = [
            ['breakfast', [['whole-egg', 100], ['baladi-bread', 80], ['cucumber', 100]]],
            ['lunch', [['chicken-breast', 120], ['white-rice', 150], ['broccoli', 100]]],
            ['snack', [['greek-yogurt', 170], ['banana', 100]]],
            ['dinner', [['tuna-water', 100], ['baladi-bread', 60], ['cucumber', 100]]],
        ];
        $days = [];
        for ($d = 0; $d < 7; $d++) {
            $days[] = ['day_index' => $d, 'meals' => array_map(fn ($m) => [
                'type' => $m[0], 'name_en' => ucfirst($m[0]), 'name_ar' => 'وجبة',
                'instructions_en' => 'Cook.', 'instructions_ar' => 'اطبخ.',
                'items' => array_map(fn ($i) => ['food_id' => $id($i[0]), 'grams' => $i[1]], $m[1]),
            ], $meals)];
        }

        return ['days' => $days];
    }

    private function fakeAi(int $times = 4): void
    {
        Prism::fake(array_fill(0, $times, StructuredResponseFake::make()->withStructured($this->aiPlan())
            ->withFinishReason(FinishReason::Stop)->withUsage(new Usage(3000, 4000))));
    }

    public function test_a_coach_adds_a_kid_without_a_phone_and_sees_them_in_the_team(): void
    {
        $team = $this->team();
        $player = $this->addPlayer($team);

        $this->assertNull(User::find($player)->phone);
        $this->assertSame('home', User::find($player)->profile->training_location); // kids: bodyweight by default

        $this->getJson('/api/team')->assertOk()
            ->assertJsonPath('active', true)
            ->assertJsonPath('limits.players.used', 1)
            ->assertJsonPath('limits.players.limit', 10)
            ->assertJsonPath('limits.per_player.meal_plans', 8)
            ->assertJsonPath('limits.per_player.inbody', 4)
            ->assertJsonPath('teams.0.players.0.name', 'Youssef')
            ->assertJsonPath('teams.0.players.0.can_log_in', false)
            ->assertJsonPath('teams.0.players.0.flags.0', 'no_recent_inbody');
    }

    public function test_a_coach_only_reaches_their_own_current_players(): void
    {
        $team = $this->team();
        $player = $this->addPlayer($team);
        $this->getJson("/api/team/players/{$player}")->assertOk()->assertJsonPath('team.sport', 'football');

        // Another coach, and plain members, can't reach the player.
        $other = $this->member('+201022222222', 'Other');
        $this->grant($other, 'coach_10');
        $this->actingAs($other)->getJson("/api/team/players/{$player}")->assertNotFound();
        $this->actingAs($other)->postJson("/api/team/players/{$player}/inbody-scans", ['measured_on' => now()->toDateString(), 'weight_kg' => 60])->assertNotFound();

        // A removed player is out of reach too.
        $this->actingAs($this->coach)->deleteJson("/api/team/teams/{$team}/players/{$player}")->assertOk();
        $this->getJson("/api/team/players/{$player}")->assertNotFound();
    }

    public function test_inbody_scans_follow_the_per_player_monthly_allowance(): void
    {
        $player = $this->addPlayer($this->team());
        $feature = Plan::where('key', 'coach_10')->first()->features()->where('feature_key', 'player_inbody');
        $feature->update(['limit' => 1]);
        app(EntitlementService::class)->forget($this->coach); // plans are cached per request

        $this->scan($player);
        $this->postJson("/api/team/players/{$player}/inbody-scans", ['measured_on' => now()->toDateString(), 'weight_kg' => 51])
            ->assertStatus(429)->assertJsonPath('code', 'quota_exceeded');

        // The admin raises the allowance: it applies straight away.
        $feature->update(['limit' => 2]);
        app(EntitlementService::class)->forget($this->coach);
        $this->scan($player, 51);
    }

    public function test_the_player_limit_of_the_tier(): void
    {
        Plan::where('key', 'coach_10')->first()->features()->where('feature_key', 'team_players')->update(['limit' => 1]);
        app(EntitlementService::class)->forget($this->coach);
        $team = $this->team();
        $this->addPlayer($team);

        $this->postJson("/api/team/teams/{$team}/players", ['name' => 'Ali', 'sex' => 'male', 'age' => 12, 'height_cm' => 150, 'goal' => 'maintain'])
            ->assertStatus(429);
    }

    public function test_a_suggested_plan_is_billed_to_the_coach_and_hidden_until_confirmed(): void
    {
        $player = $this->addPlayer($this->team(), ['phone' => '01033333333', 'age' => 24, 'goal' => 'build_muscle', 'height_cm' => 178]);
        $this->scan($player, 75, 15);
        $this->fakeAi();

        $this->postJson("/api/team/players/{$player}/meal-plans")->assertStatus(202);
        $plan = $this->getJson("/api/team/players/{$player}/meal-plans/latest")->assertOk()
            ->assertJsonPath('status', 'ready')
            ->assertJsonPath('by_coach', true)
            ->assertJsonPath('awaiting_confirmation', true)
            ->assertJsonPath('coach_name', 'Coach Hany')
            ->json();

        $usage = AiUsage::latest('id')->first();
        $this->assertSame($player, $usage->user_id);
        $this->assertSame($this->coach->id, $usage->billed_to_user_id);

        // The player (who can log in with the phone) doesn't see it yet.
        $playerUser = User::find($player);
        $this->actingAs($playerUser)->getJson('/api/meal-plans/latest')->assertOk()->assertContent('{}');

        $this->actingAs($this->coach)->postJson("/api/team/players/{$player}/meal-plans/{$plan['id']}/confirm")->assertOk();
        $this->actingAs($playerUser)->getJson('/api/meal-plans/latest')->assertOk()
            ->assertJsonPath('id', $plan['id'])
            ->assertJsonPath('awaiting_confirmation', false);
        $this->actingAs($playerUser)->getJson('/api/me')->assertJsonPath('team.coach_name', 'Coach Hany');
    }

    public function test_the_coach_edits_a_suggested_meal_and_the_cost_is_recalculated(): void
    {
        $player = $this->addPlayer($this->team(), ['age' => 24, 'goal' => 'maintain', 'height_cm' => 178]);
        $this->scan($player, 75, 15);
        $this->fakeAi();
        $this->postJson("/api/team/players/{$player}/meal-plans")->assertStatus(202);
        $plan = $this->getJson("/api/team/players/{$player}/meal-plans/latest")->json();

        $item = $plan['days'][0]['meals'][1]['items'][0];
        $res = $this->patchJson("/api/team/players/{$player}/meal-plans/{$plan['id']}/items/{$item['id']}", ['grams' => $item['grams'] + 100])
            ->assertOk()
            ->assertJsonPath('days.0.meals.1.items.0.grams', $item['grams'] + 100);
        $this->assertGreaterThan($plan['est_weekly_cost_egp'], $res->json('est_weekly_cost_egp'));
        $this->assertGreaterThan($item['kcal'], $res->json('days.0.meals.1.items.0.kcal'));

        $this->patchJson("/api/team/players/{$player}/meal-plans/{$plan['id']}/meals/{$plan['days'][0]['meals'][1]['id']}", ['name' => 'Big chicken lunch'])
            ->assertOk()->assertJsonPath('days.0.meals.1.name', 'Big chicken lunch');
    }

    public function test_meal_plans_follow_the_per_player_allowance(): void
    {
        Plan::where('key', 'coach_10')->first()->features()->where('feature_key', 'player_meal_plans')->update(['limit' => 1]);
        app(EntitlementService::class)->forget($this->coach);
        $player = $this->addPlayer($this->team(), ['age' => 24, 'height_cm' => 178]);
        $this->scan($player, 75, 15);
        $this->fakeAi();

        $this->postJson("/api/team/players/{$player}/meal-plans")->assertStatus(202);
        $this->postJson("/api/team/players/{$player}/meal-plans")->assertStatus(429)->assertJsonPath('code', 'quota_exceeded');
    }

    public function test_kids_never_get_a_calorie_deficit(): void
    {
        $player = $this->addPlayer($this->team(), ['age' => 13, 'goal' => 'lose_fat']);
        $this->scan($player, 60, 28);

        $this->getJson("/api/team/players/{$player}/nutrition/targets")->assertOk()
            ->assertJsonPath('goal', 'maintain')
            ->assertJson(fn ($json) => $json->where('notes', fn ($notes) => collect($notes)->contains('youth_no_deficit'))->etc());
    }

    public function test_when_the_plan_ends_the_team_is_read_only(): void
    {
        $team = $this->team();
        $player = $this->addPlayer($team);
        app(EntitlementService::class)->revoke($this->coach);

        $this->getJson('/api/team')->assertOk()->assertJsonPath('active', false)->assertJsonPath('teams.0.players.0.name', 'Youssef');
        $this->getJson("/api/team/players/{$player}")->assertForbidden()->assertJsonPath('code', 'team_expired');
        $this->postJson('/api/team/teams', ['name' => 'U16', 'sport' => 'football'])->assertForbidden();
        $this->postJson("/api/team/teams/{$team}/players", ['name' => 'Ali', 'sex' => 'male', 'age' => 12, 'height_cm' => 150, 'goal' => 'maintain'])->assertForbidden();
    }

    public function test_members_without_a_coach_plan_cannot_create_teams(): void
    {
        $member = $this->member('+201044444444', 'Member');
        $this->grant($member, 'pro');
        $this->actingAs($member)->postJson('/api/team/teams', ['name' => 'X', 'sport' => 'football'])->assertForbidden();
        $this->actingAs($member)->getJson('/api/me')->assertJsonPath('coach', null);
    }

    public function test_coach_tiers_are_listed_apart_from_the_member_plans(): void
    {
        $res = $this->getJson('/api/plans')->assertOk();

        $this->assertSame(['free', 'pro'], collect($res->json('plans'))->pluck('key')->all());
        $this->assertSame(['coach_10', 'coach_25', 'coach_50'], collect($res->json('coach_plans'))->pluck('key')->all());
        $res->assertJsonPath('coach_plans.0.players', 10)
            ->assertJsonPath('coach_plans.0.per_player.meal_plans', 8)
            ->assertJsonPath('coach_plans.0.per_player.inbody', 4)
            ->assertJsonPath('coach_plans.0.prices.0.duration_days', 30);
        $this->assertArrayNotHasKey('team_players', $res->json('features'));
    }

    public function test_switching_from_pro_to_a_coach_tier_carries_over_the_unused_days(): void
    {
        $member = $this->member('+201055555555', 'Switcher');
        $this->grant($member, 'pro', 30);
        $this->grant($member, 'coach_10', 30);

        $this->assertSame(Subscription::STATUS_CANCELLED, $member->subscriptions()->whereHas('plan', fn ($q) => $q->where('key', 'pro'))->value('status'));
        $coachSub = $member->subscriptions()->whereHas('plan', fn ($q) => $q->where('key', 'coach_10'))->first();
        // 30 unused Pro days at 700/30 a day ≈ 14 days at 1,500/30 a day.
        $this->assertEqualsWithDelta(44, now()->diffInDays($coachSub->ends_at), 1);
        $this->assertTrue(app(EntitlementService::class)->isActiveCoach($member->fresh()));
    }
}
