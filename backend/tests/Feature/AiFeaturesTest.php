<?php

namespace Tests\Feature;

use App\Models\AiUsage;
use App\Models\CoachMessage;
use App\Models\Food;
use App\Models\HealthScreening;
use App\Models\LegalDocument;
use App\Models\Meal;
use App\Models\MealFeedback;
use App\Models\MealPlan;
use App\Models\Plan;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use App\Services\Coach\CoachService;
use App\Services\MealPlan\PlanPrompt;
use App\Services\Nutrition\NutritionCalculator;
use App\Settings\AiSettings;
use Database\Seeders\FoodSeeder;
use Database\Seeders\LegalDocumentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Prism\Prism\Enums\FinishReason;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Testing\StructuredResponseFake;
use Prism\Prism\Testing\TextResponseFake;
use Prism\Prism\ValueObjects\Usage;
use Tests\TestCase;

class AiFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([LegalDocumentSeeder::class, FoodSeeder::class]);
        $this->withHeaders(['Accept-Language' => 'en']);

        $s = app(AiSettings::class);
        $s->anthropic_key = 'test-key';
        $s->save();

        $this->user = User::create(['phone' => '+201012345678', 'name' => 'Omar', 'locale' => 'ar']);
        foreach (LegalDocument::all() as $doc) {
            $this->user->legalAcceptances()->create(['legal_document_id' => $doc->id, 'accepted_at' => now(), 'locale' => 'en']);
        }
        $this->user->profile()->create([
            'sex' => 'male', 'birthdate' => '1995-05-10', 'height_cm' => 178, 'activity_level' => 'moderate',
            'goal' => 'lose_fat', 'training_days_per_week' => 4, 'training_location' => 'gym', 'meals_per_day' => 4,
            'monthly_food_budget_egp' => 9000, 'onboarding_completed_at' => now(),
        ]);
        $this->user->inbodyScans()->create(['measured_on' => now()->toDateString(), 'weight_kg' => 90, 'body_fat_percent' => 25]);
        $this->user->healthScreening()->create([...array_fill_keys(HealthScreening::FLAGS, false), 'diabetes' => true]);
        $this->actingAs($this->user);
    }

    private function pro(): void
    {
        app(EntitlementService::class)->grant($this->user, Plan::pro(), 30);
    }

    private function food(string $slug): Food
    {
        return Food::where('slug', $slug)->firstOrFail();
    }

    /** A ready plan with one lunch: chicken, rice, broccoli. */
    private function plan(): array
    {
        $plan = $this->user->mealPlans()->create([
            'status' => MealPlan::STATUS_READY,
            'targets' => app(NutritionCalculator::class)->forUser($this->user)->toArray(),
            'inputs' => ['liked' => [], 'forbidden' => [$this->food('tuna-water')->id]],
            'model' => 'test', 'completed_at' => now(),
        ]);
        $day = $plan->planDays()->create(['day_index' => 0]);
        $meal = $day->meals()->create(['type' => 'lunch', 'position' => 0, 'name_en' => 'Chicken & rice', 'name_ar' => 'فراخ ورز']);
        foreach ([['chicken-breast', 180], ['white-rice', 200], ['broccoli', 150]] as [$slug, $g]) {
            $f = $this->food($slug);
            $meal->items()->create([
                'food_id' => $f->id, 'grams' => $g, 'kcal' => $f->kcal * $g / 100, 'protein_g' => $f->protein_g * $g / 100,
                'carbs_g' => $f->carbs_g * $g / 100, 'fat_g' => $f->fat_g * $g / 100, 'cost_egp' => ($f->price_per_kg_egp ?? 0) * $g / 1000,
            ]);
        }

        return [$plan, $meal];
    }

    private function aiMeal(array $items): array
    {
        return [
            'type' => 'lunch', 'name_en' => 'Fish & rice', 'name_ar' => 'سمك ورز',
            'instructions_en' => 'Grill the fish.', 'instructions_ar' => 'اشوي السمك.',
            'items' => array_map(fn ($i) => ['food_id' => $this->food($i[0])->id, 'grams' => $i[1]], $items),
        ];
    }

    private function fakeStructured(array ...$responses): void
    {
        Prism::fake(array_map(fn ($r) => StructuredResponseFake::make()->withStructured($r)
            ->withFinishReason(FinishReason::Stop)->withUsage(new Usage(2000, 300)), $responses));
    }

    // ---- Coach ----

    public function test_coach_answers_and_keeps_history(): void
    {
        Prism::fake([TextResponseFake::make()->withText('Yes, total calories matter most.')->withUsage(new Usage(500, 40))->withFinishReason(FinishReason::Stop)]);

        $this->postJson('/api/coach/messages', ['message' => 'Can I eat at night?'])
            ->assertCreated()
            ->assertJsonPath('question.content', 'Can I eat at night?')
            ->assertJsonPath('answer.role', 'assistant')
            ->assertJsonPath('answer.content', 'Yes, total calories matter most.')
            ->assertJsonPath('quota.used', 1);

        $this->assertSame(1, AiUsage::where('feature', 'coach_chat')->where('success', true)->count());
        $this->getJson('/api/coach/messages')->assertOk()->assertJsonCount(2, 'messages')->assertJsonPath('quota.remaining', 4);

        $this->deleteJson('/api/coach/messages')->assertNoContent();
        $this->assertSame(0, CoachMessage::count());
    }

    public function test_coach_prompt_has_member_data_and_safety_rules(): void
    {
        $system = app(CoachService::class)->system($this->user);

        $this->assertStringContainsString('Goal: lose_fat', $system);
        $this->assertStringContainsString('diabetes', $system);
        $this->assertStringContainsString('not a doctor', $system);
        $this->assertMatchesRegularExpression('/Daily targets: \d+ kcal/', $system);
    }

    public function test_coach_daily_quota_is_enforced_for_free_members(): void
    {
        foreach (range(1, 5) as $i) {
            AiUsage::create(['user_id' => $this->user->id, 'feature' => 'coach_chat', 'provider' => 'x', 'model' => 'x', 'success' => true]);
        }

        $this->postJson('/api/coach/messages', ['message' => 'One more?'])->assertStatus(429)->assertJsonPath('code', 'quota_exceeded');
        $this->assertSame(0, CoachMessage::count());
    }

    public function test_failed_coach_reply_keeps_no_message_and_uses_no_quota(): void
    {
        Prism::fake([]); // no prepared response: the fake provider throws, like a provider outage
        $this->postJson('/api/coach/messages', ['message' => 'Hello coach'])->assertStatus(503)->assertJsonPath('code', 'coach_unavailable');

        $this->assertSame(0, CoachMessage::count());
        $this->assertSame(0, AiUsage::where('feature', 'coach_chat')->where('success', true)->count());
    }

    // ---- Meal swap ----

    public function test_free_members_cannot_swap(): void
    {
        [$plan, $meal] = $this->plan();
        $this->postJson("/api/meal-plans/{$plan->id}/meals/{$meal->id}/swap")->assertForbidden()->assertJsonPath('code', 'upgrade_required');
    }

    public function test_swap_replaces_the_meal_with_balanced_portions(): void
    {
        $this->pro();
        [$plan, $meal] = $this->plan();
        $kcal = (float) $meal->items()->sum('kcal');
        $this->fakeStructured($this->aiMeal([['tilapia', 150], ['white-rice', 150], ['green-beans', 150]]));

        $res = $this->postJson("/api/meal-plans/{$plan->id}/meals/{$meal->id}/swap", ['hint' => 'protein'])->assertOk();

        $res->assertJsonPath('days.0.meals.0.name', 'Fish & rice')->assertJsonPath('days.0.meals.0.swapped', true);
        $meal->refresh();
        $this->assertNotNull($meal->swapped_at);
        $this->assertContains($this->food('tilapia')->id, $meal->items()->pluck('food_id')->all());
        $this->assertEqualsWithDelta($kcal, (float) $meal->items()->sum('kcal'), $kcal * 0.1);
        $this->assertEqualsWithDelta((float) $meal->items()->sum('cost_egp'), (float) $plan->fresh()->est_weekly_cost_egp, 0.01);
        $this->assertSame(1, AiUsage::where('feature', 'meal_swap')->count());
    }

    public function test_swap_retries_when_the_ai_uses_a_forbidden_food_and_then_gives_up(): void
    {
        $this->pro();
        [$plan, $meal] = $this->plan();
        $bad = $this->aiMeal([['tuna-water', 150], ['white-rice', 150]]);
        $this->fakeStructured($bad, $bad, $bad);

        $this->postJson("/api/meal-plans/{$plan->id}/meals/{$meal->id}/swap")->assertUnprocessable()->assertJsonValidationErrors('meal');

        $this->assertSame('Chicken & rice', $meal->fresh()->name_en);
        $this->assertSame(1, AiUsage::where('feature', 'meal_swap')->count());
        $this->assertSame(2, AiUsage::where('feature', 'meal_swap_retry')->count());
    }

    public function test_swap_rejects_meals_from_other_plans(): void
    {
        $this->pro();
        [$plan] = $this->plan();
        [, $other] = $this->plan();
        $this->postJson("/api/meal-plans/{$plan->id}/meals/{$other->id}/swap")->assertNotFound();
    }

    // ---- Feedback ----

    public function test_feedback_is_pro_only(): void
    {
        [$plan, $meal] = $this->plan();
        $this->putJson("/api/meal-plans/{$plan->id}/meals/{$meal->id}/feedback", ['rating' => 1])->assertForbidden();
        $this->putJson("/api/meal-plans/{$plan->id}/feedback", ['rating' => 4])->assertForbidden();
    }

    public function test_pro_member_rates_meals_and_plans(): void
    {
        $this->pro();
        [$plan, $meal] = $this->plan();

        $this->putJson("/api/meal-plans/{$plan->id}/meals/{$meal->id}/feedback", ['rating' => -1, 'reasons' => ['too_expensive', 'tasty']])
            ->assertOk()->assertJsonPath('rating', -1)->assertJsonPath('reasons', ['too_expensive']);
        $this->putJson("/api/meal-plans/{$plan->id}/meals/{$meal->id}/feedback", ['rating' => 1, 'reasons' => ['tasty']])
            ->assertOk()->assertJsonPath('rating', 1);
        $this->assertSame(1, MealFeedback::whereNotNull('meal_id')->count());

        $this->putJson("/api/meal-plans/{$plan->id}/feedback", ['rating' => 4, 'comment' => 'More fish please'])->assertOk();
        $this->getJson("/api/meal-plans/{$plan->id}")->assertOk()
            ->assertJsonPath('feedback.rating', 4)
            ->assertJsonPath('days.0.meals.0.feedback.rating', 1);

        $this->putJson("/api/meal-plans/{$plan->id}/meals/{$meal->id}/feedback", ['rating' => 0])->assertOk();
        $this->assertSame(0, MealFeedback::whereNotNull('meal_id')->count());
    }

    public function test_ratings_feed_the_next_plan_prompt(): void
    {
        $this->pro();
        [$plan, $meal] = $this->plan();
        $this->putJson("/api/meal-plans/{$plan->id}/meals/{$meal->id}/feedback", ['rating' => -1, 'reasons' => ['hard_to_cook']]);
        $this->putJson("/api/meal-plans/{$plan->id}/feedback", ['rating' => 2, 'comment' => 'Too much rice']);

        $prompt = app(PlanPrompt::class)->user($this->user, app(NutritionCalculator::class)->forUser($this->user), [], []);

        $this->assertStringContainsString('DISLIKED', $prompt);
        $this->assertStringContainsString('Chicken & rice', $prompt);
        $this->assertStringContainsString('hard_to_cook', $prompt);
        $this->assertStringContainsString('2/5', $prompt);
        $this->assertStringContainsString('Too much rice', $prompt);
    }

    public function test_swapping_a_meal_clears_its_old_rating(): void
    {
        $this->pro();
        [$plan, $meal] = $this->plan();
        $this->putJson("/api/meal-plans/{$plan->id}/meals/{$meal->id}/feedback", ['rating' => -1]);
        $this->fakeStructured($this->aiMeal([['tilapia', 150], ['white-rice', 150], ['green-beans', 150]]));

        $this->postJson("/api/meal-plans/{$plan->id}/meals/{$meal->id}/swap")->assertOk();
        $this->assertSame(0, MealFeedback::where('meal_id', $meal->id)->count());
    }
}
