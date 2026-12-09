<?php

namespace Tests\Feature;

use App\Filament\Resources\Foods\FoodResource;
use App\Filament\Resources\Foods\Pages\ListFoods;
use App\Filament\Resources\LegalDocuments\Pages\CreateLegalDocument;
use App\Filament\Resources\LegalDocuments\Pages\ViewLegalDocument;
use App\Filament\Resources\Plans\Pages\EditPlan;
use App\Filament\Resources\Subscriptions\Pages\CreateSubscription;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Models\Food;
use App\Models\LegalDocument;
use App\Models\Plan;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use Database\Seeders\FoodSeeder;
use Database\Seeders\LegalDocumentSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([LegalDocumentSeeder::class, FoodSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        app()->setLocale('en');
        $this->member = User::create(['phone' => '+201012345678', 'name' => 'Karim', 'locale' => 'ar']);
    }

    private function staff(string $role = User::ROLE_SUPER_ADMIN, string $locale = 'en'): User
    {
        return User::create(['name' => 'Staff', 'email' => "{$role}-{$locale}@solidfit.test", 'password' => 'secret-password', 'role' => $role, 'locale' => $locale]);
    }

    public function test_every_admin_page_renders_in_english(): void
    {
        $this->assertEveryPageRenders('en', 'Members');
    }

    public function test_every_admin_page_renders_in_arabic_right_to_left(): void
    {
        $this->assertEveryPageRenders('ar', 'الأعضاء');
        $this->get('/admin')->assertSee('dir="rtl"', false);
    }

    public function test_member_columns_show_name_and_a_left_to_right_number_and_search_by_number(): void
    {
        $this->actingAs($this->staff());
        $noName = User::create(['phone' => '+201142036896', 'locale' => 'ar']);

        Livewire::test(ListUsers::class)
            ->assertSee('Karim')
            ->assertSee("\u{2066}+20 10 12345678\u{2069}", false)
            ->assertSee("\u{2066}+20 11 42036896\u{2069}", false)
            ->searchTable('01142036896')
            ->assertCanSeeTableRecords([$noName])
            ->assertCanNotSeeTableRecords([$this->member])
            ->searchTable('Karim')
            ->assertCanSeeTableRecords([$this->member])
            ->assertCanNotSeeTableRecords([$noName]);
    }

    private function assertEveryPageRenders(string $locale, string $navLabel): void
    {
        $food = Food::first();
        $doc = LegalDocument::first();
        // A coach with a team, so the Teams table has a row to render.
        $coach = User::create(['phone' => '+201099999999', 'name' => 'Coach']);
        app(EntitlementService::class)->grant($coach, Plan::where('key', 'coach_10')->first(), 30);
        $team = $coach->coachedTeams()->create(['name' => 'U14', 'sport' => 'football', 'season_phase' => 'in']);
        $team->memberships()->create(['player_id' => $this->member->id]);
        $pages = [
            '/admin', '/admin/users', "/admin/users/{$this->member->id}", "/admin/users/{$this->member->id}/edit",
            '/admin/foods', "/admin/foods/{$food->id}/edit", '/admin/foods/create',
            '/admin/plans', '/admin/plans/'.Plan::pro()->id.'/edit', '/admin/subscriptions', '/admin/subscriptions/create',
            '/admin/legal-documents', "/admin/legal-documents/{$doc->id}", '/admin/legal-documents/create',
            '/admin/ai-usage', '/admin/ai-model', '/admin/otp', '/admin/feedback', '/admin/exercises', '/admin/exercises/create',
            '/admin/teams', '/admin/plans/'.Plan::where('key', 'coach_10')->value('id').'/edit',
        ];

        $this->actingAs($this->staff(locale: $locale));
        foreach ($pages as $page) {
            $status = $this->get($page)->status();
            $this->assertSame(200, $status, "{$page} ({$locale}) returned {$status}");
        }
        $this->get('/admin/users')->assertSee($navLabel);
    }

    public function test_regular_admins_cannot_open_plans_or_settings(): void
    {
        $admin = $this->staff(User::ROLE_ADMIN);

        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/foods')->assertOk();
        foreach (['/admin/plans', '/admin/ai-model', '/admin/otp'] as $page) {
            $this->actingAs($admin)->get($page)->assertForbidden();
        }
    }

    public function test_language_switch_saves_the_admin_choice(): void
    {
        $admin = $this->staff();

        $this->actingAs($admin)->get('/admin-locale/ar')->assertRedirect();
        $this->assertSame('ar', $admin->fresh()->locale);
        $this->actingAs($admin->fresh())->get('/admin/users')->assertSee('الأعضاء');
    }

    public function test_grant_pro_unlocks_features_for_the_member(): void
    {
        Livewire::actingAs($this->staff())
            ->test(ViewUser::class, ['record' => $this->member->getRouteKey()])
            ->callAction('grantPro', ['days' => 30, 'notes' => 'Paid in cash'])
            ->assertHasNoActionErrors();

        $this->assertSame('Paid in cash', $this->member->subscriptions()->sole()->notes);
        $this->actingAs($this->member)->getJson('/api/me')
            ->assertJsonPath('plan.key', 'pro')
            ->assertJsonPath('features.budget_insights.enabled', true);
    }

    public function test_admins_can_grant_a_coach_tier(): void
    {
        Livewire::actingAs($this->staff())
            ->test(ViewUser::class, ['record' => $this->member->getRouteKey()])
            ->callAction('grantPro', ['plan' => 'coach_25', 'days' => 30])
            ->assertHasNoActionErrors();

        $this->actingAs($this->member)->getJson('/api/me')
            ->assertJsonPath('plan.key', 'coach_25')
            ->assertJsonPath('coach.active', true)
            ->assertJsonPath('features.team_players.limit', 25);
    }

    public function test_revoke_and_suspend(): void
    {
        app(EntitlementService::class)->grant($this->member, Plan::pro(), 30);

        Livewire::actingAs($this->staff())
            ->test(ViewUser::class, ['record' => $this->member->getRouteKey()])
            ->callAction('revokePro')
            ->callAction('suspend');

        app()->forgetScopedInstances();
        $this->assertSame(Plan::FREE, app(EntitlementService::class)->planFor($this->member)->key);
        $this->assertFalse($this->member->fresh()->is_active);
    }

    public function test_admins_cannot_suspend_themselves(): void
    {
        $admin = $this->staff();

        Livewire::actingAs($admin)
            ->test(ViewUser::class, ['record' => $admin->getRouteKey()])
            ->assertActionHidden('suspend');
    }

    public function test_manual_subscription_extends_the_current_one(): void
    {
        $first = app(EntitlementService::class)->grant($this->member, Plan::pro(), 30);

        Livewire::actingAs($this->staff())
            ->test(CreateSubscription::class)
            ->fillForm(['user_id' => $this->member->id, 'plan_id' => Plan::pro()->id, 'days' => 30])
            ->call('create')
            ->assertHasNoFormErrors();

        $latest = $this->member->subscriptions()->latest('id')->first();
        $this->assertTrue($latest->starts_at->equalTo($first->ends_at));
    }

    public function test_plan_feature_matrix_saves(): void
    {
        $pro = Plan::pro();
        $monthly = $pro->prices()->where('key', 'monthly')->firstOrFail();

        Livewire::actingAs($this->staff())
            ->test(EditPlan::class, ['record' => $pro->getRouteKey()])
            ->set("data.prices.record-{$monthly->id}.price_egp", 750)
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(750.0, $monthly->fresh()->price_egp);
        $this->assertSame(['monthly', 'semiannual', 'yearly'], $pro->prices()->pluck('key')->all());
        $this->assertCount(count(config('features')), $pro->features);
    }

    public function test_setting_a_food_price_marks_it_checked(): void
    {
        $food = Food::where('price_estimated', true)->firstOrFail();

        Livewire::actingAs($this->staff())
            ->test(ListFoods::class)
            ->call('updateTableColumnState', 'price_per_kg_egp', (string) $food->getKey(), '123.5');

        $food->refresh();
        $this->assertSame(123.5, $food->price_per_kg_egp);
        $this->assertFalse($food->price_estimated);
        $this->assertSame(FoodResource::class, ListFoods::getResource());
    }

    public function test_new_legal_version_is_a_draft_until_published(): void
    {
        $current = LegalDocument::currentOfType('terms');
        $this->member->legalAcceptances()->create(['legal_document_id' => $current->id, 'accepted_at' => now(), 'locale' => 'ar']);

        Livewire::actingAs($this->staff())
            ->test(CreateLegalDocument::class)
            ->fillForm(['type' => 'terms'])
            ->assertFormSet(['title_en' => $current->title_en]) // copied from the latest version
            ->fillForm(['body_en' => $current->body_en."\n\nNew clause."])
            ->call('create')
            ->assertHasNoFormErrors();

        $draft = LegalDocument::where('type', 'terms')->latest('version')->first();
        $this->assertSame($current->version + 1, $draft->version);
        $this->assertNull($draft->published_at);
        $this->assertFalse($this->member->pendingLegalDocuments()->contains('id', $draft->id));

        Livewire::actingAs($this->staff(locale: 'ar'))
            ->test(ViewLegalDocument::class, ['record' => $draft->getRouteKey()])
            ->callAction('publish');

        $this->assertNotNull($draft->fresh()->published_at);
        $this->assertTrue($this->member->pendingLegalDocuments()->contains('id', $draft->id));
    }
}
