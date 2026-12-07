<?php

namespace Tests\Feature;

use App\Models\AiUsage;
use App\Models\Exercise;
use App\Models\HealthScreening;
use App\Models\InbodyScan;
use App\Models\LegalDocument;
use App\Models\Plan;
use App\Models\User;
use App\Models\WorkoutPlan;
use App\Services\Billing\EntitlementService;
use App\Settings\AiSettings;
use Database\Seeders\ExerciseSeeder;
use Database\Seeders\LegalDocumentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Prism\Prism\Enums\FinishReason;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Testing\StructuredResponseFake;
use Prism\Prism\ValueObjects\Usage;
use Tests\TestCase;

class WorkoutAndInbodyPhotoTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([LegalDocumentSeeder::class, ExerciseSeeder::class]);
        $this->withHeaders(['Accept-Language' => 'en']);

        $s = app(AiSettings::class);
        $s->anthropic_key = 'test-key';
        $s->save();

        $this->user = User::create(['phone' => '+201012345678', 'name' => 'Omar']);
        foreach (LegalDocument::all() as $doc) {
            $this->user->legalAcceptances()->create(['legal_document_id' => $doc->id, 'accepted_at' => now(), 'locale' => 'en']);
        }
        $this->user->profile()->create([
            'sex' => 'male', 'birthdate' => '1995-05-10', 'height_cm' => 178, 'activity_level' => 'moderate',
            'goal' => 'build_muscle', 'training_days_per_week' => 3, 'training_location' => 'home', 'meals_per_day' => 4,
            'monthly_food_budget_egp' => 9000, 'onboarding_completed_at' => now(),
        ]);
        $this->user->healthScreening()->create(array_fill_keys(HealthScreening::FLAGS, false));
        $this->actingAs($this->user);
    }

    private function pro(): void
    {
        app(EntitlementService::class)->grant($this->user, Plan::pro(), 30);
    }

    private function ex(string $slug): int
    {
        return Exercise::where('slug', $slug)->value('id');
    }

    private function day(array $slugs, array $override = []): array
    {
        return [
            'day_index' => 0, 'name_en' => 'Full body', 'name_ar' => 'الجسم كامل', 'tip_en' => 'Warm up.', 'tip_ar' => 'سخّن.',
            'exercises' => array_map(fn ($s) => ['exercise_id' => $this->ex($s), 'sets' => 3, 'reps_min' => 8, 'reps_max' => 12, 'seconds' => 0, 'rest_seconds' => 90, ...$override], $slugs),
        ];
    }

    private function homeWeek(array $first = ['goblet-squat', 'push-up', 'one-arm-dumbbell-row', 'plank']): array
    {
        return ['days' => [
            $this->day($first),
            $this->day(['reverse-lunge', 'dumbbell-floor-press', 'band-row', 'dead-bug']),
            $this->day(['bodyweight-squat', 'incline-push-up', 'superman', 'crunch']),
        ]];
    }

    private function fake(array ...$responses): void
    {
        Prism::fake(array_map(fn ($r) => StructuredResponseFake::make()->withStructured($r)
            ->withFinishReason(FinishReason::Stop)->withUsage(new Usage(3000, 800)), $responses));
    }

    // ---- Workouts ----

    public function test_workouts_are_pro_only(): void
    {
        $this->postJson('/api/workouts')->assertForbidden()->assertJsonPath('code', 'upgrade_required');
    }

    public function test_pro_member_gets_a_checked_workout_plan(): void
    {
        $this->pro();
        $this->fake($this->homeWeek());

        $this->postJson('/api/workouts')->assertStatus(202)->assertJsonPath('days_per_week', 3)->assertJsonPath('location', 'home');

        $res = $this->getJson('/api/workouts/latest')->assertOk()
            ->assertJsonPath('status', 'ready')
            ->assertJsonCount(3, 'days')
            ->assertJsonCount(4, 'days.0.exercises')
            ->assertJsonPath('days.0.exercises.0.name', 'Goblet squat')
            ->assertJsonPath('days.0.exercises.0.pattern', 'squat');
        // The plank is timed: seconds instead of reps.
        $plank = collect($res->json('days.0.exercises'))->firstWhere('name', 'Plank');
        $this->assertNull($plank['reps_min']);
        $this->assertGreaterThanOrEqual(15, $plank['seconds']);
    }

    public function test_gym_only_exercises_are_rejected_for_home_and_the_ai_retries(): void
    {
        $this->pro();
        $this->fake($this->homeWeek(['leg-press', 'push-up', 'one-arm-dumbbell-row', 'plank']), $this->homeWeek());

        $this->postJson('/api/workouts')->assertStatus(202);

        $plan = WorkoutPlan::firstOrFail();
        $this->assertSame(WorkoutPlan::STATUS_READY, $plan->status);
        $this->assertSame(2, $plan->attempts);
        $this->assertSame(2, AiUsage::where('feature', 'personal_workouts')->count());
    }

    public function test_jumping_moves_are_left_out_for_heart_conditions(): void
    {
        $this->user->healthScreening->update(['heart_condition' => true]);
        $this->pro();
        $bad = $this->homeWeek(['burpee', 'push-up', 'one-arm-dumbbell-row', 'plank']);
        $this->fake($bad, $bad, $bad);

        $this->postJson('/api/workouts')->assertStatus(202);

        $plan = WorkoutPlan::firstOrFail();
        $this->assertSame(WorkoutPlan::STATUS_FAILED, $plan->status);
        $this->assertNotContains($this->ex('burpee'), $plan->inputs['allowed']);
    }

    public function test_sets_and_reps_are_kept_in_safe_ranges(): void
    {
        $this->pro();
        $week = $this->homeWeek();
        $week['days'][0]['exercises'][0] = ['exercise_id' => $this->ex('goblet-squat'), 'sets' => 12, 'reps_min' => 1, 'reps_max' => 99, 'seconds' => 0, 'rest_seconds' => 900];
        $this->fake($week);

        $this->postJson('/api/workouts')->assertStatus(202);
        $first = $this->getJson('/api/workouts/latest')->json('days.0.exercises.0');

        $this->assertSame(6, $first['sets']);
        $this->assertSame(3, $first['reps_min']);
        $this->assertSame(30, $first['reps_max']);
        $this->assertSame(240, $first['rest_seconds']);
    }

    // ---- InBody photo ----

    private function visionReady(): void
    {
        $s = app(AiSettings::class);
        $s->gemini_key = 'gemini-test';
        $s->save();
    }

    public function test_inbody_photo_is_pro_only(): void
    {
        $this->postJson('/api/inbody-scans/read-photo', ['photo' => UploadedFile::fake()->image('r.jpg')])->assertForbidden();
    }

    public function test_photo_reading_says_when_it_is_not_set_up(): void
    {
        $this->pro();
        $this->postJson('/api/inbody-scans/read-photo', ['photo' => UploadedFile::fake()->image('r.jpg')])
            ->assertStatus(503)->assertJsonPath('code', 'vision_not_configured');
    }

    public function test_photo_values_are_range_checked_and_nothing_is_stored(): void
    {
        Storage::fake('local');
        $this->pro();
        $this->visionReady();
        $this->fake([
            'is_report' => 'yes', 'measured_on' => '2026-11-20', 'weight_kg' => 84.66, 'skeletal_muscle_mass_kg' => 38.2,
            'body_fat_mass_kg' => 120, 'body_fat_percent' => '21,4', 'visceral_fat_level' => 8, 'bmr_kcal' => 1790,
            'total_body_water_l' => 0, 'inbody_score' => 400,
        ]);

        $this->postJson('/api/inbody-scans/read-photo', ['photo' => UploadedFile::fake()->image('r.jpg', 800, 1100)])
            ->assertOk()
            ->assertExactJson([
                'measured_on' => '2026-11-20', 'weight_kg' => 84.7, 'skeletal_muscle_mass_kg' => 38.2,
                'body_fat_percent' => 21.4, 'visceral_fat_level' => 8, 'bmr_kcal' => 1790,
            ]);

        $this->assertSame(0, InbodyScan::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
        $usage = AiUsage::where('feature', 'inbody_photo')->firstOrFail();
        $this->assertSame('gemini', $usage->provider);
        $this->assertSame('gemini-2.5-flash', $usage->model);
    }

    public function test_a_photo_that_is_not_a_report_is_refused(): void
    {
        $this->pro();
        $this->visionReady();
        $this->fake(['is_report' => 'no', 'measured_on' => '', 'weight_kg' => 0, 'skeletal_muscle_mass_kg' => 0, 'body_fat_mass_kg' => 0,
            'body_fat_percent' => 0, 'visceral_fat_level' => 0, 'bmr_kcal' => 0, 'total_body_water_l' => 0, 'inbody_score' => 0]);

        $this->postJson('/api/inbody-scans/read-photo', ['photo' => UploadedFile::fake()->image('cat.jpg')])
            ->assertUnprocessable()->assertJsonPath('code', 'not_a_report');
    }
}
