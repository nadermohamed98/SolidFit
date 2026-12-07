<?php

namespace Tests\Feature;

use App\Models\AiUsage;
use App\Models\Food;
use App\Models\HealthScreening;
use App\Models\LegalDocument;
use App\Models\MealPlan;
use App\Models\User;
use App\Settings\AiSettings;
use Database\Seeders\FoodSeeder;
use Database\Seeders\LegalDocumentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Prism\Prism\Enums\FinishReason;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Testing\PrismFake;
use Prism\Prism\Testing\StructuredResponseFake;
use Prism\Prism\ValueObjects\Usage;
use Tests\TestCase;

class MealPlanGenerationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([LegalDocumentSeeder::class, FoodSeeder::class]);
        $this->withHeaders(['Accept-Language' => 'en']);

        $settings = app(AiSettings::class);
        $settings->anthropic_key = 'test-key';
        $settings->save();

        $this->user = User::create(['phone' => '+201012345678', 'name' => 'Omar']);
        foreach (LegalDocument::all() as $doc) {
            $this->user->legalAcceptances()->create(['legal_document_id' => $doc->id, 'accepted_at' => now(), 'locale' => 'en']);
        }
        $this->user->profile()->create([
            'sex' => 'male', 'birthdate' => '1995-05-10', 'height_cm' => 178, 'activity_level' => 'moderate',
            'goal' => 'lose_fat', 'training_days_per_week' => 4, 'training_location' => 'gym', 'meals_per_day' => 4,
            'monthly_food_budget_egp' => 9000, 'onboarding_completed_at' => now(),
        ]);
        $this->user->inbodyScans()->create(['measured_on' => now()->toDateString(), 'weight_kg' => 90, 'body_fat_percent' => 25]);
        $this->user->healthScreening()->create(array_fill_keys(HealthScreening::FLAGS, false));
        $this->actingAs($this->user);
    }

    private function id(string $slug): int
    {
        return Food::where('slug', $slug)->value('id');
    }

    /** A sensible plan like the model would return; portions are deliberately rough so the balancer has work to do. */
    private function aiPlan(?int $extraFoodId = null): array
    {
        $meals = [
            ['breakfast', [['whole-egg', 150], ['baladi-bread', 80], ['cucumber', 100]]],
            ['lunch', [['chicken-breast', 150], ['white-rice', 150], ['broccoli', 150]]],
            ['snack', [['greek-yogurt', 170], ['banana', 100]]],
            ['dinner', [['tuna-water', 120], ['baladi-bread', 60], ['cucumber', 100]]],
        ];

        $days = [];
        for ($d = 0; $d < 7; $d++) {
            $days[] = ['day_index' => $d, 'meals' => array_map(fn ($m) => [
                'type' => $m[0],
                'name_en' => ucfirst($m[0]).' plate',
                'name_ar' => 'وجبة',
                'instructions_en' => 'Cook and serve.',
                'instructions_ar' => 'اطبخ وقدّم.',
                'items' => array_merge(
                    array_map(fn ($i) => ['food_id' => $this->id($i[0]), 'grams' => $i[1]], $m[1]),
                    $extraFoodId && $m[0] === 'lunch' ? [['food_id' => $extraFoodId, 'grams' => 50]] : [],
                ),
            ], $meals)];
        }

        return ['days' => $days];
    }

    private function fake(array ...$plans): PrismFake
    {
        return Prism::fake(array_map(fn ($p) => StructuredResponseFake::make()
            ->withStructured($p)
            ->withFinishReason(FinishReason::Stop)
            ->withUsage(new Usage(3000, 4000)), $plans));
    }

    public function test_targets_require_onboarding(): void
    {
        $this->user->profile->update(['onboarding_completed_at' => null]);
        $this->getJson('/api/nutrition/targets')->assertForbidden()->assertJsonPath('code', 'onboarding_required');
    }

    public function test_targets_are_calculated(): void
    {
        $this->getJson('/api/nutrition/targets')
            ->assertOk()
            ->assertJsonPath('bmr_method', 'katch_mcardle')
            ->assertJsonPath('daily_budget_egp', 300)
            ->assertJsonCount(4, 'meals');
    }

    public function test_valid_ai_plan_is_balanced_and_saved(): void
    {
        $this->fake($this->aiPlan());

        $this->postJson('/api/meal-plans')->assertStatus(202);

        $plan = MealPlan::firstOrFail();
        $this->assertSame(MealPlan::STATUS_READY, $plan->status, (string) $plan->error);
        $this->assertSame('claude-haiku-5-5', $plan->model);
        $this->assertSame(1, $plan->attempts);

        $res = $this->getJson('/api/meal-plans/latest')->assertOk()->assertJsonCount(7, 'days')->assertJsonCount(4, 'days.0.meals');
        $target = $plan->targets['calories'];
        foreach ($res->json('days') as $day) {
            $this->assertEqualsWithDelta($target, $day['totals']['kcal'], $target * 0.05);
        }

        $usage = AiUsage::sole();
        $this->assertTrue($usage->success);
        $this->assertSame('meal_plan', $usage->feature);
        $this->assertSame($this->user->id, $usage->user_id);
        $this->assertEqualsWithDelta((3000 * 0.10 + 4000 * 0.50) / 1e6, $usage->cost_usd, 1e-6);
    }

    public function test_forbidden_food_triggers_retry_with_feedback(): void
    {
        $peanuts = $this->id('peanuts');
        $this->user->foodPreferences()->create(['food_id' => $peanuts, 'type' => 'allergy']);
        $fake = $this->fake($this->aiPlan($peanuts), $this->aiPlan());

        $this->postJson('/api/meal-plans')->assertStatus(202);

        $plan = MealPlan::firstOrFail();
        $this->assertSame(MealPlan::STATUS_READY, $plan->status);
        $this->assertSame(2, $plan->attempts);
        $this->assertSame(0, $plan->planDays()->first()->meals()->first()->items()->where('food_id', $peanuts)->count());
        $fake->assertCallCount(2);
        $fake->assertRequest(function (array $requests) use ($peanuts) {
            $this->assertStringContainsString("FORBIDDEN food ids (never use): {$peanuts}", $requests[0]->prompt());
            $this->assertStringContainsString('previous plan was rejected', $requests[1]->prompt());
            $this->assertStringContainsString('is forbidden', $requests[1]->prompt());
        });
    }

    public function test_plan_fails_after_max_attempts(): void
    {
        $peanuts = $this->id('peanuts');
        $this->user->foodPreferences()->create(['food_id' => $peanuts, 'type' => 'allergy']);
        $this->fake($this->aiPlan($peanuts), $this->aiPlan($peanuts), $this->aiPlan($peanuts));

        $this->postJson('/api/meal-plans')->assertStatus(202);

        $plan = MealPlan::firstOrFail();
        $this->assertSame(MealPlan::STATUS_FAILED, $plan->status);
        $this->assertSame('validation_failed', $plan->error);
        $this->assertSame(3, AiUsage::count());
    }

    public function test_over_budget_plan_is_retried_then_delivered_with_warning(): void
    {
        $this->user->profile->update(['monthly_food_budget_egp' => 500]);
        $this->fake($this->aiPlan(), $this->aiPlan(), $this->aiPlan());

        $this->postJson('/api/meal-plans')->assertStatus(202);

        // Still delivered (cost was the only problem), flagged so the UI can warn the user.
        $plan = MealPlan::firstOrFail();
        $this->assertSame(MealPlan::STATUS_READY, $plan->status);
        $this->assertSame('over_budget', $plan->error);
        $this->assertSame(3, $plan->attempts);
    }

    public function test_missing_api_key_fails_cleanly(): void
    {
        $settings = app(AiSettings::class);
        $settings->anthropic_key = null;
        $settings->save();
        $this->fake($this->aiPlan());

        $this->postJson('/api/meal-plans')->assertStatus(202);

        $plan = MealPlan::firstOrFail();
        $this->assertSame(MealPlan::STATUS_FAILED, $plan->status);
        $this->assertSame('ai_error', $plan->error);
        $this->assertFalse(AiUsage::sole()->success);
    }

    public function test_one_generation_at_a_time_and_free_quota(): void
    {
        $this->user->mealPlans()->create(['status' => MealPlan::STATUS_GENERATING, 'targets' => []]);
        $this->postJson('/api/meal-plans')->assertStatus(409)->assertJsonPath('code', 'already_generating');

        MealPlan::query()->update(['status' => MealPlan::STATUS_READY]);
        $this->user->mealPlans()->create(['status' => MealPlan::STATUS_READY, 'targets' => []]);
        $this->user->mealPlans()->create(['status' => MealPlan::STATUS_READY, 'targets' => []]);
        $this->postJson('/api/meal-plans')->assertStatus(429)->assertJsonPath('code', 'quota_exceeded')->assertJsonPath('can_upgrade', true);
    }

    public function test_users_cannot_see_other_users_plans(): void
    {
        $other = User::create(['phone' => '+201099999999']);
        $plan = $other->mealPlans()->create(['status' => MealPlan::STATUS_READY, 'targets' => []]);

        $this->getJson("/api/meal-plans/{$plan->id}")->assertNotFound();
    }
}
