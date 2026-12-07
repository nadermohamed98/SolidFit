<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\HealthScreening;
use App\Models\LegalDocument;
use App\Models\User;
use Database\Seeders\FoodSeeder;
use Database\Seeders\LegalDocumentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([LegalDocumentSeeder::class, FoodSeeder::class]);
        $this->withHeaders(['Accept-Language' => 'en']);

        $this->user = User::create(['phone' => '+201012345678']);
        foreach (LegalDocument::all() as $doc) {
            $this->user->legalAcceptances()->create(['legal_document_id' => $doc->id, 'accepted_at' => now(), 'locale' => 'en']);
        }
        $this->actingAs($this->user);
    }

    private function fillEverything(): void
    {
        $this->patchJson('/api/profile', [
            'name' => 'Omar', 'sex' => 'male', 'birthdate' => '1995-05-10', 'height_cm' => 178,
            'activity_level' => 'moderate', 'goal' => 'lose_fat', 'training_days_per_week' => 4,
            'training_location' => 'gym', 'meals_per_day' => 4, 'monthly_food_budget_egp' => 6000,
        ])->assertOk();
        $this->postJson('/api/inbody-scans', ['measured_on' => now()->toDateString(), 'weight_kg' => 92.5, 'body_fat_percent' => 27.4])->assertCreated();
        $this->putJson('/api/health-screening', $this->healthyScreening())->assertOk();
    }

    private function healthyScreening(array $overrides = []): array
    {
        return array_merge(array_fill_keys(HealthScreening::FLAGS, false), $overrides);
    }

    public function test_food_catalog_is_seeded_without_duplicates_and_localised(): void
    {
        $this->assertSame(87, Food::count());
        $this->assertNotNull(Food::where('slug', 'chicken-breast')->value('price_per_kg_egp'));

        $this->getJson('/api/foods', ['Accept-Language' => 'ar'])
            ->assertOk()
            ->assertJsonCount(87, 'foods')
            ->assertJsonFragment(['name' => 'صدر دجاج']);
    }

    public function test_seeder_keeps_admin_set_prices(): void
    {
        Food::where('slug', 'chicken-breast')->update(['price_per_kg_egp' => 199, 'price_estimated' => false]);
        $this->seed(FoodSeeder::class);
        $this->assertEquals(199, Food::where('slug', 'chicken-breast')->value('price_per_kg_egp'));
    }

    public function test_full_onboarding_flow(): void
    {
        $this->getJson('/api/me')->assertJsonPath('onboarded', false);
        $this->postJson('/api/onboarding/complete')->assertStatus(422)->assertJsonValidationErrors('sections');

        $this->fillEverything();

        $ids = Food::limit(4)->pluck('id');
        $this->putJson('/api/food-preferences', ['like' => [$ids[0], $ids[1]], 'dislike' => [$ids[2]], 'allergy' => [$ids[3]]])
            ->assertOk()
            ->assertJsonPath('food_preferences.like', [$ids[0], $ids[1]]);

        $this->getJson('/api/profile')
            ->assertJsonPath('missing', [])
            ->assertJsonPath('profile.birthdate', '1995-05-10')
            ->assertJsonPath('latest_inbody.weight_kg', 92.5);

        $this->postJson('/api/onboarding/complete')->assertOk()->assertJsonPath('onboarded', true);
    }

    public function test_under_18_is_rejected(): void
    {
        $this->patchJson('/api/profile', ['birthdate' => now()->subYears(17)->toDateString()])
            ->assertStatus(422)
            ->assertJsonPath('errors.birthdate.0', __('profile.under_18', [], 'en'));
    }

    public function test_medical_flags_require_consult_acknowledgement(): void
    {
        $this->putJson('/api/health-screening', $this->healthyScreening(['diabetes' => true]))
            ->assertStatus(422)->assertJsonValidationErrors('consult_acknowledged');

        $this->putJson('/api/health-screening', $this->healthyScreening(['diabetes' => true, 'consult_acknowledged' => true]))
            ->assertOk()
            ->assertJsonPath('health.needs_caution', true)
            ->assertJsonPath('health.consult_acknowledged', true);
    }

    public function test_food_cannot_be_in_two_lists(): void
    {
        $id = Food::value('id');
        $this->putJson('/api/food-preferences', ['like' => [$id], 'dislike' => [$id], 'allergy' => []])
            ->assertStatus(422);
    }

    public function test_users_cannot_touch_other_users_scans(): void
    {
        $other = User::create(['phone' => '+201099999999']);
        $scan = $other->inbodyScans()->create(['measured_on' => now()->toDateString(), 'weight_kg' => 80]);

        $this->deleteJson("/api/inbody-scans/{$scan->id}")->assertNotFound();
        $this->getJson('/api/inbody-scans')->assertJsonCount(0);
    }

    public function test_onboarding_requires_accepted_legal_documents(): void
    {
        $this->fillEverything();
        $this->user->legalAcceptances()->delete();

        $this->postJson('/api/onboarding/complete')->assertStatus(422)->assertJsonValidationErrors('legal');
    }
}
