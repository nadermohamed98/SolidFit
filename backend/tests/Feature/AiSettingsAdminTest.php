<?php

namespace Tests\Feature;

use App\Filament\Pages\AiModelSettings;
use App\Models\AiUsage;
use App\Models\User;
use App\Settings\AiSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Prism\Prism\Enums\FinishReason;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Testing\StructuredResponseFake;
use Prism\Prism\ValueObjects\Usage;
use Tests\TestCase;

class AiSettingsAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $role = User::ROLE_SUPER_ADMIN): User
    {
        return User::create(['name' => 'Owner', 'email' => "{$role}@solidfit.test", 'password' => 'secret-password', 'role' => $role, 'is_active' => true, 'locale' => 'en']);
    }

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        app()->setLocale('en');
    }

    public function test_super_admin_can_open_the_page(): void
    {
        $this->actingAs($this->admin())->get('/admin/ai-model')->assertOk()->assertSee('API keys');
    }

    public function test_regular_admins_cannot_open_the_page(): void
    {
        $this->actingAs($this->admin(User::ROLE_ADMIN))->get('/admin/ai-model')->assertForbidden();
    }

    public function test_switching_the_model_applies_globally_and_keeps_saved_keys(): void
    {
        $settings = app(AiSettings::class);
        $settings->anthropic_key = 'sk-old';
        $settings->save();

        Livewire::actingAs($this->admin())
            ->test(AiModelSettings::class)
            ->assertSet('data.model', 'claude-haiku-5-5')
            ->set('data.model', 'claude-sonnet-5-5')
            ->set('data.openai_key', 'sk-openai')
            ->call('save')
            ->assertHasNoErrors();

        $fresh = app(AiSettings::class)->refresh();
        $this->assertSame('claude-sonnet-5-5', $fresh->model);
        $this->assertSame('sk-old', $fresh->anthropic_key); // empty field keeps the saved key
        $this->assertSame('sk-openai', $fresh->openai_key);
    }

    public function test_test_prompt_calls_the_configured_model(): void
    {
        $settings = app(AiSettings::class);
        $settings->anthropic_key = 'sk-test';
        $settings->save();

        Prism::fake([StructuredResponseFake::make()
            ->withStructured(['reply' => 'أهلاً! Hello!'])
            ->withFinishReason(FinishReason::Stop)
            ->withUsage(new Usage(20, 10))]);

        Livewire::actingAs($this->admin())->test(AiModelSettings::class)->call('testPrompt')->assertNotified('The model answered');

        $this->assertSame('admin_test', AiUsage::sole()->feature);
    }
}
