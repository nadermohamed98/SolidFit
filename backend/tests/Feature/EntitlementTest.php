<?php

namespace Tests\Feature;

use App\Exceptions\FeatureLockedException;
use App\Exceptions\QuotaExceededException;
use App\Models\MealPlan;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class EntitlementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::create(['phone' => '+201011112222']);
    }

    private function service(): EntitlementService
    {
        return new EntitlementService; // fresh instance, no cached plans
    }

    private function plans(int $count, string $status = MealPlan::STATUS_READY): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->user->mealPlans()->create(['status' => $status, 'targets' => []]);
        }
    }

    public function test_members_are_free_by_default(): void
    {
        $s = $this->service();

        $this->assertSame(Plan::FREE, $s->planFor($this->user)->key);
        $this->assertFalse($s->can($this->user, 'budget_insights'));
        $this->assertSame(2, $s->limit($this->user, 'meal_plan_generation'));
        $this->assertSame(2, $s->remaining($this->user, 'meal_plan_generation'));
    }

    public function test_pro_unlocks_features_and_expired_pro_falls_back_to_free(): void
    {
        $s = $this->service();
        $s->grant($this->user, Plan::pro(), 30);

        $this->assertSame(Plan::PRO, $s->planFor($this->user)->key);
        $this->assertTrue($s->can($this->user, 'budget_insights'));
        $this->assertNull($s->limit($this->user, 'meal_plan_generation'));

        $this->travel(31)->days();
        $this->assertSame(Plan::FREE, $this->service()->planFor($this->user)->key);
    }

    public function test_quota_ignores_failed_plans_and_throws_when_used_up(): void
    {
        $this->plans(2, MealPlan::STATUS_FAILED);
        $this->plans(1);
        $this->assertSame(1, $this->service()->remaining($this->user, 'meal_plan_generation'));

        $this->plans(1);
        try {
            $this->service()->check($this->user, 'meal_plan_generation');
            $this->fail('Expected the quota to be used up');
        } catch (QuotaExceededException $e) {
            $this->assertTrue($e->canUpgrade);
            $this->assertSame(2, $e->limit);
            $this->assertTrue($e->resetsAt->isSameDay(now()->addMonthNoOverflow()->startOfMonth()));
        }
    }

    public function test_quota_starts_again_next_month(): void
    {
        $this->plans(2);
        $this->travel(1)->months();

        $this->assertSame(2, $this->service()->remaining($this->user, 'meal_plan_generation'));
    }

    public function test_unlimited_still_has_the_safety_cap(): void
    {
        $this->service()->grant($this->user, Plan::pro(), 30);
        $this->plans(30);

        $s = $this->service();
        $this->assertNull($s->limit($this->user, 'meal_plan_generation'));
        $this->assertSame(0, $s->remaining($this->user, 'meal_plan_generation'));
        $this->expectException(QuotaExceededException::class);
        $s->check($this->user, 'meal_plan_generation');
    }

    public function test_switched_off_feature_is_locked(): void
    {
        $this->expectException(FeatureLockedException::class);
        $this->service()->check($this->user, 'meal_swap');
    }

    public function test_granting_pro_to_a_pro_member_extends_the_period(): void
    {
        $s = $this->service();
        $first = $s->grant($this->user, Plan::pro(), 30);
        $this->travel(10)->days();
        $second = $s->grant($this->user, Plan::pro(), 30);

        $this->assertTrue($second->starts_at->equalTo($first->ends_at));
        $this->assertTrue($s->activeUntil($this->user)->equalTo($first->ends_at->addDays(30)));

        // Still Pro after the first period ends, because the second one continues it.
        $this->travel(25)->days();
        $this->assertSame(Plan::PRO, $this->service()->planFor($this->user)->key);
    }

    public function test_revoke_returns_the_member_to_free(): void
    {
        $s = $this->service();
        $s->grant($this->user, Plan::pro(), 30);
        $s->grant($this->user, Plan::pro(), 30);
        $this->assertSame(2, $s->revoke($this->user));

        $this->assertSame(Plan::FREE, $this->service()->planFor($this->user)->key);
        $this->assertNull($this->service()->activeUntil($this->user));
    }

    public function test_expire_command_marks_old_subscriptions(): void
    {
        $sub = $this->service()->grant($this->user, Plan::pro(), 30);
        $this->travel(31)->days();

        Artisan::call('solidfit:expire-subscriptions');

        $this->assertSame(Subscription::STATUS_EXPIRED, $sub->fresh()->status);
    }

    public function test_plan_changes_in_admin_apply_to_members(): void
    {
        Plan::free()->features()->where('feature_key', 'meal_plan_generation')->update(['limit' => 5]);
        Plan::free()->features()->where('feature_key', 'budget_insights')->update(['enabled' => true]);

        $s = $this->service();
        $this->assertSame(5, $s->limit($this->user, 'meal_plan_generation'));
        $this->assertTrue($s->can($this->user, 'budget_insights'));
    }
}
