<?php

namespace Tests\Feature\Auth;

use App\Models\OtpCode;
use App\Models\User;
use App\Services\Otp\OtpManager;
use App\Services\Otp\OtpSender;
use App\Settings\OtpSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class OtpLoginTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE_INPUT = '010 1234 5678';

    private const PHONE = '+201012345678';

    private OtpSender $fake;

    protected function setUp(): void
    {
        parent::setUp();

        // Requests come from the Next.js origin, like in the browser, so Sanctum starts a session.
        $this->withHeaders(['Accept-Language' => 'en', 'Origin' => 'http://localhost:3000', 'Referer' => 'http://localhost:3000/']);
        RateLimiter::clear('otp:phone:'.self::PHONE);
        RateLimiter::clear('otp:ip:127.0.0.1');

        // Capture codes instead of sending them.
        $this->fake = new class implements OtpSender
        {
            public array $sent = [];

            public function send(string $phone, string $code, string $channel, string $locale): void
            {
                $this->sent[$phone] = $code;
            }
        };

        $fake = $this->fake;
        $this->app->bind(OtpManager::class, fn ($app) => new class($app->make(OtpSettings::class), $fake) extends OtpManager
        {
            public function __construct(OtpSettings $settings, private OtpSender $fake)
            {
                parent::__construct($settings);
            }

            public function senderFor(string $channel): OtpSender
            {
                return $this->fake;
            }
        });
    }

    private function requestCode(): string
    {
        $this->postJson('/api/auth/otp/request', ['phone' => self::PHONE_INPUT, 'channel' => 'whatsapp'])
            ->assertOk()
            ->assertJson(['phone' => self::PHONE, 'channel' => 'whatsapp']);

        return $this->fake->sent[self::PHONE];
    }

    public function test_new_user_can_log_in_with_otp(): void
    {
        $code = $this->requestCode();

        $this->assertDatabaseMissing('otp_codes', ['code_hash' => $code]); // stored hashed

        $this->postJson('/api/auth/otp/verify', ['phone' => self::PHONE_INPUT, 'code' => $code])
            ->assertOk()
            ->assertJsonPath('phone', self::PHONE);

        $this->assertAuthenticated('web');
        $this->assertDatabaseHas('users', ['phone' => self::PHONE, 'role' => 'user']);
        $this->getJson('/api/me')->assertOk()->assertJsonPath('phone', self::PHONE);
    }

    public function test_invalid_phone_is_rejected(): void
    {
        $this->postJson('/api/auth/otp/request', ['phone' => '12345', 'channel' => 'sms'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('phone');
    }

    public function test_wrong_code_fails_and_code_locks_after_max_attempts(): void
    {
        $code = $this->requestCode();
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < config('solidfit.otp.max_attempts'); $i++) {
            $this->postJson('/api/auth/otp/verify', ['phone' => self::PHONE, 'code' => $wrong])->assertStatus(422);
        }

        // Even the right code no longer works once the attempts are used up.
        $this->postJson('/api/auth/otp/verify', ['phone' => self::PHONE, 'code' => $code])->assertStatus(422);
        $this->assertGuest('web');
    }

    public function test_expired_code_is_rejected(): void
    {
        $code = $this->requestCode();
        $this->travel(config('solidfit.otp.ttl_minutes') + 1)->minutes();

        $this->postJson('/api/auth/otp/verify', ['phone' => self::PHONE, 'code' => $code])->assertStatus(422);
    }

    public function test_code_can_only_be_used_once(): void
    {
        $code = $this->requestCode();
        $this->postJson('/api/auth/otp/verify', ['phone' => self::PHONE, 'code' => $code])->assertOk();
        $this->postJson('/api/auth/logout')->assertOk();

        $this->postJson('/api/auth/otp/verify', ['phone' => self::PHONE, 'code' => $code])->assertStatus(422);
    }

    public function test_resend_cooldown_and_rate_limit(): void
    {
        $this->requestCode();

        $this->postJson('/api/auth/otp/request', ['phone' => self::PHONE, 'channel' => 'sms'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('phone');

        for ($i = 1; $i < config('solidfit.otp.max_per_phone'); $i++) {
            $this->travel(61)->seconds();
            $this->postJson('/api/auth/otp/request', ['phone' => self::PHONE, 'channel' => 'sms'])->assertOk();
        }

        $this->travel(61)->seconds();
        $this->postJson('/api/auth/otp/request', ['phone' => self::PHONE, 'channel' => 'sms'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('phone');
        $this->assertSame(config('solidfit.otp.max_per_phone'), OtpCode::where('phone', self::PHONE)->count());
    }

    public function test_disabled_channel_is_rejected(): void
    {
        $settings = app(OtpSettings::class);
        $settings->whatsapp_enabled = false;
        $settings->save();

        $this->postJson('/api/auth/otp/request', ['phone' => self::PHONE, 'channel' => 'whatsapp'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('channel');
        $this->getJson('/api/config')->assertJsonPath('otp.channels', ['sms']);
    }

    public function test_suspended_user_cannot_log_in(): void
    {
        User::create(['phone' => self::PHONE, 'is_active' => false]);
        $code = $this->requestCode();

        $this->postJson('/api/auth/otp/verify', ['phone' => self::PHONE, 'code' => $code])->assertStatus(422);
        $this->assertGuest('web');
    }

    public function test_app_users_cannot_open_admin_panel(): void
    {
        $user = User::create(['phone' => self::PHONE]);

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }
}
