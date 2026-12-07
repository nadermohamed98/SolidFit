<?php

namespace Tests\Feature;

use App\Models\MealPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_translation_file_has_the_same_keys_in_both_languages(): void
    {
        foreach (File::files(lang_path('en')) as $file) {
            $name = $file->getFilenameWithoutExtension();
            $en = array_keys(Arr::dot(require $file->getPathname()));
            $arPath = lang_path("ar/{$name}.php");
            $this->assertFileExists($arPath);
            $ar = array_keys(Arr::dot(require $arPath));

            $this->assertSame([], array_values(array_diff($en, $ar)), "Missing in lang/ar/{$name}.php");
            $this->assertSame([], array_values(array_diff($ar, $en)), "Missing in lang/en/{$name}.php");
        }
    }

    public function test_every_feature_has_labels_in_both_languages(): void
    {
        foreach (config('features') as $key => $def) {
            foreach (['en', 'ar'] as $locale) {
                $this->assertNotEmpty($def['label'][$locale] ?? null, "{$key} label {$locale}");
                $this->assertNotEmpty($def['description'][$locale] ?? null, "{$key} description {$locale}");
            }
        }
    }

    public function test_api_messages_follow_the_requested_language(): void
    {
        $user = User::create(['phone' => '+201012345678']);
        $user->profile()->create(['onboarding_completed_at' => now()]);
        $this->actingAs($user);
        $user->mealPlans()->create(['status' => MealPlan::STATUS_READY, 'targets' => []]);
        $plan = $user->mealPlans()->create(['status' => MealPlan::STATUS_READY, 'targets' => []]);

        $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson("/api/meal-plans/{$plan->id}/grocery-list")
            ->assertJsonPath('message', 'Budget & grocery list is a Pro feature. Upgrade to Pro to use it.');

        $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson("/api/meal-plans/{$plan->id}/grocery-list")
            ->assertJsonPath('message', 'الميزانية وقائمة المشتريات من مميزات برو. اشترك في برو عشان تستخدمها.');
    }

    public function test_saved_language_is_used_without_a_header_and_can_be_changed(): void
    {
        $user = User::create(['phone' => '+201012345678', 'locale' => 'ar']);
        $this->actingAs($user);

        // The test client sends "Accept-Language: en" unless told otherwise.
        $this->withHeaders(['Accept-Language' => ''])->getJson('/api/plans')->assertJsonPath('plans.0.name', 'مجاني');

        $this->patchJson('/api/me', ['locale' => 'en'])->assertOk()->assertJsonPath('locale', 'en');
        $this->assertSame('en', $user->fresh()->locale);
        $this->patchJson('/api/me', ['locale' => 'fr'])->assertUnprocessable();
    }
}
