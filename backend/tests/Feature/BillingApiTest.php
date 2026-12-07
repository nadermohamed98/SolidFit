<?php

namespace Tests\Feature;

use App\Http\Controllers\MealPlanController;
use App\Models\Food;
use App\Models\LegalDocument;
use App\Models\MealPlan;
use App\Models\Plan;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use Database\Seeders\FoodSeeder;
use Database\Seeders\LegalDocumentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([LegalDocumentSeeder::class, FoodSeeder::class]);

        $this->user = User::create(['phone' => '+201012345678', 'name' => 'Mona', 'locale' => 'en']);
        foreach (LegalDocument::all() as $doc) {
            $this->user->legalAcceptances()->create(['legal_document_id' => $doc->id, 'accepted_at' => now(), 'locale' => 'en']);
        }
        $this->user->profile()->create([
            'sex' => 'female', 'birthdate' => '1996-02-01', 'height_cm' => 165, 'activity_level' => 'light',
            'goal' => 'maintain', 'training_days_per_week' => 3, 'training_location' => 'home', 'meals_per_day' => 3,
            'monthly_food_budget_egp' => 6000, 'onboarding_completed_at' => now(),
        ]);
        $this->user->inbodyScans()->create(['measured_on' => now()->toDateString(), 'weight_kg' => 64]);
        $this->actingAs($this->user);
    }

    private function pro(): void
    {
        app(EntitlementService::class)->grant($this->user, Plan::pro(), 30);
    }

    /** A ready plan with two days that use the same foods, to test totals. */
    private function readyPlan(): MealPlan
    {
        $chicken = Food::where('slug', 'chicken-breast')->firstOrFail();
        $rice = Food::where('slug', 'white-rice')->firstOrFail();
        $plan = $this->user->mealPlans()->create(['status' => MealPlan::STATUS_READY, 'targets' => ['daily_budget_egp' => 200], 'est_weekly_cost_egp' => 700]);

        foreach ([0, 1] as $d) {
            $meal = $plan->planDays()->create(['day_index' => $d])->meals()->create(['type' => 'lunch', 'position' => 0, 'name_en' => 'Chicken & rice', 'name_ar' => 'فراخ ورز']);
            $meal->items()->create(['food_id' => $chicken->id, 'grams' => 180, 'kcal' => 297, 'protein_g' => 56, 'carbs_g' => 0, 'fat_g' => 6, 'cost_egp' => 36]);
            $meal->items()->create(['food_id' => $rice->id, 'grams' => 120, 'kcal' => 156, 'protein_g' => 3, 'carbs_g' => 34, 'fat_g' => 0, 'cost_egp' => 4]);
        }

        return $plan;
    }

    public function test_me_includes_plan_and_features(): void
    {
        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('plan.key', 'free')
            ->assertJsonPath('plan.ends_at', null)
            ->assertJsonPath('features.budget_insights.enabled', false)
            ->assertJsonPath('features.meal_plan_generation.limit', 2)
            ->assertJsonPath('features.meal_plan_generation.remaining', 2)
            ->assertJsonPath('features.meal_plan_generation.period', 'month');

        $this->pro();
        app()->forgetScopedInstances();

        $this->getJson('/api/me')
            ->assertJsonPath('plan.key', 'pro')
            ->assertJsonPath('plan.days_left', 30)
            ->assertJsonPath('features.budget_insights.enabled', true)
            ->assertJsonPath('features.meal_plan_generation.limit', null)
            ->assertJsonPath('features.meal_plan_generation.remaining', null);
    }

    public function test_public_plan_list(): void
    {
        $this->withHeaders(['Accept-Language' => 'ar'])->getJson('/api/plans')
            ->assertOk()
            ->assertJsonPath('plans.1.key', 'pro')
            ->assertJsonPath('plans.0.prices', [])
            ->assertJsonPath('plans.1.prices.0.key', 'monthly')
            ->assertJsonPath('plans.1.prices.0.price_egp', 700)
            ->assertJsonPath('plans.1.prices.1.price_egp', 3000)
            ->assertJsonPath('plans.1.prices.1.savings_percent', 29)
            ->assertJsonPath('plans.1.prices.2.duration_days', 365)
            ->assertJsonPath('plans.1.prices.2.name', 'سنوي')
            ->assertJsonPath('plans.1.features.budget_insights.enabled', true)
            ->assertJsonPath('plans.0.features.meal_plan_generation.limit', 2)
            ->assertJsonPath('features.budget_insights.label', 'الميزانية وقائمة المشتريات');
    }

    public function test_free_members_hit_the_quota_on_the_third_plan(): void
    {
        $this->user->mealPlans()->create(['status' => MealPlan::STATUS_READY, 'targets' => []]);
        $this->user->mealPlans()->create(['status' => MealPlan::STATUS_READY, 'targets' => []]);

        $this->postJson('/api/meal-plans')
            ->assertStatus(429)
            ->assertJsonPath('code', 'quota_exceeded')
            ->assertJsonPath('limit', 2)
            ->assertJsonPath('can_upgrade', true);
    }

    public function test_pro_members_are_not_limited_to_two(): void
    {
        $this->pro();
        $this->user->mealPlans()->create(['status' => MealPlan::STATUS_READY, 'targets' => []]);
        $this->user->mealPlans()->create(['status' => MealPlan::STATUS_READY, 'targets' => []]);

        // sync queue + no AI key: the plan fails cleanly, but it was allowed to start.
        $this->postJson('/api/meal-plans')->assertStatus(202);
    }

    public function test_costs_are_hidden_for_free_members(): void
    {
        $plan = $this->readyPlan();

        $this->getJson("/api/meal-plans/{$plan->id}")
            ->assertOk()
            ->assertJsonPath('costs_locked', true)
            ->assertJsonPath('est_weekly_cost_egp', null)
            ->assertJsonPath('days.0.meals.0.items.0.cost_egp', null)
            ->assertJsonPath('days.0.totals.cost_egp', null)
            ->assertJsonPath('days.0.totals.kcal', 453);

        $this->pro();
        app()->forgetScopedInstances();

        $this->getJson("/api/meal-plans/{$plan->id}")
            ->assertJsonPath('costs_locked', false)
            ->assertJsonPath('est_weekly_cost_egp', 700)
            ->assertJsonPath('days.0.totals.cost_egp', 40);
    }

    public function test_grocery_list_is_pro_only_and_adds_up_the_week(): void
    {
        $plan = $this->readyPlan();

        $this->getJson("/api/meal-plans/{$plan->id}/grocery-list")
            ->assertStatus(403)
            ->assertJsonPath('code', 'upgrade_required')
            ->assertJsonPath('feature', 'budget_insights');

        $this->pro();
        app()->forgetScopedInstances();

        $response = $this->getJson("/api/meal-plans/{$plan->id}/grocery-list")->assertOk();
        $items = collect($response->json('categories'))->flatMap(fn ($c) => $c['items'])->keyBy('name');

        $this->assertSame(360, $items['Chicken Breast']['needed']);
        $this->assertSame(400, $items['Chicken Breast']['amount']);
        $this->assertSame(['protein', 'carbs'], collect($response->json('categories'))->pluck('category')->all());
    }

    public function test_buyable_amounts(): void
    {
        $this->assertSame(40, MealPlanController::buyable(33));
        $this->assertSame(250, MealPlanController::buyable(210));
        $this->assertSame(1300, MealPlanController::buyable(1210));
    }

    public function test_suspended_member_session_stops_working(): void
    {
        $this->user->update(['is_active' => false]);

        $this->getJson('/api/me')->assertStatus(403)->assertJsonPath('code', 'account_suspended');
    }
}
