<?php

namespace Tests\Feature;

use App\Filament\Resources\PaymentRequests\Pages\ListPaymentRequests;
use App\Filament\Resources\PaymentRequests\Pages\ViewPaymentRequest;
use App\Models\PaymentRequest;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use App\Settings\PaymentSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $settings = app(PaymentSettings::class);
        $settings->instapay_address = 'solidfit@instapay';
        $settings->account_name = 'SolidFit';
        $settings->save();

        $this->member = User::create(['phone' => '+201011112222', 'name' => 'Omar', 'locale' => 'en']);
    }

    private function admin(): User
    {
        app()->setLocale('en');

        return User::create(['phone' => '+201000000001', 'name' => 'Admin', 'role' => User::ROLE_ADMIN, 'locale' => 'en']);
    }

    private function send(array $overrides = []): TestResponse
    {
        return $this->actingAs($this->member)->post('/api/payments', [
            'price' => 'monthly',
            'screenshot' => UploadedFile::fake()->image('receipt.png', 600, 1200),
            'sender_name' => 'Omar Ali',
            'sender_account' => 'omar@instapay',
            ...$overrides,
        ], ['Accept' => 'application/json']);
    }

    public function test_checkout_shows_where_to_pay_and_the_members_reference(): void
    {
        $this->actingAs($this->member)->getJson('/api/payments/checkout')
            ->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('plan.key', 'pro')
            ->assertJsonPath('prices.0.price_egp', 700)
            ->assertJsonPath('prices.2.key', 'yearly')
            ->assertJsonPath('instapay.address', 'solidfit@instapay')
            ->assertJsonPath('reference', PaymentRequest::referenceFor($this->member))
            ->assertJsonPath('review_hours', 6);
    }

    public function test_checkout_hides_details_when_payments_are_not_set_up(): void
    {
        $settings = app(PaymentSettings::class);
        $settings->instapay_address = null;
        $settings->save();

        $this->actingAs($this->member)->getJson('/api/payments/checkout')
            ->assertOk()->assertJsonPath('available', false)->assertJsonPath('instapay', null);
        $this->send()->assertStatus(422);
    }

    public function test_member_sends_a_receipt_and_admins_are_notified(): void
    {
        $admin = $this->admin();

        $this->send()->assertCreated()->assertJsonPath('status', 'pending')->assertJsonPath('amount_egp', 700);

        $payment = PaymentRequest::firstOrFail();
        Storage::disk('local')->assertExists($payment->screenshot_path);
        $this->assertSame(30, $payment->days);
        $this->assertSame(1, $admin->notifications()->count());

        $this->actingAs($this->member)->getJson('/api/me')->assertJsonPath('payment.status', 'pending');
    }

    public function test_only_one_payment_can_wait_at_a_time(): void
    {
        $this->send()->assertCreated();
        $this->send()->assertStatus(422)->assertJsonValidationErrors('screenshot');
    }

    public function test_receipt_must_be_an_image(): void
    {
        $this->send(['screenshot' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf')])
            ->assertStatus(422)->assertJsonValidationErrors('screenshot');
        $this->send(['price' => 'free'])->assertStatus(422);
        $this->assertSame(0, PaymentRequest::count());
    }

    public function test_member_can_cancel_a_waiting_payment(): void
    {
        $this->send();
        $id = PaymentRequest::value('id');

        $this->actingAs($this->member)->postJson("/api/payments/{$id}/cancel")->assertOk()->assertJsonPath('status', 'cancelled');
        $this->actingAs($this->member)->postJson("/api/payments/{$id}/cancel")->assertStatus(422);
        $this->send()->assertCreated();
    }

    public function test_approving_makes_the_member_pro_and_extends_existing_pro(): void
    {
        $admin = $this->admin();
        $entitlements = app(EntitlementService::class);
        $entitlements->grant($this->member, Plan::pro(), 10);
        $this->send();
        $payment = PaymentRequest::firstOrFail();

        $this->actingAs($admin);
        Livewire::test(ViewPaymentRequest::class, ['record' => $payment->id])
            ->callAction('approve', ['note' => 'seen in CIB'])
            ->assertHasNoActionErrors();

        $payment->refresh();
        $this->assertSame(PaymentRequest::STATUS_APPROVED, $payment->status);
        $this->assertSame($admin->id, $payment->reviewed_by);
        $subscription = $payment->subscription;
        $this->assertSame(Subscription::SOURCE_INSTAPAY, $subscription->source);
        $this->assertSame($payment->id, $subscription->payment_request_id);
        // 10 days already paid + 30 new.
        $this->assertEqualsWithDelta(40, now()->diffInDays($entitlements->activeUntil($this->member->fresh())), 0.01);
    }

    public function test_buying_the_yearly_option_gives_a_year(): void
    {
        $admin = $this->admin();
        $this->send(['price' => 'yearly'])->assertCreated()->assertJsonPath('amount_egp', 5500)->assertJsonPath('days', 365);
        $payment = PaymentRequest::firstOrFail();
        $this->assertSame('yearly', $payment->price->key);

        $this->actingAs($admin);
        Livewire::test(ViewPaymentRequest::class, ['record' => $payment->id])->callAction('approve');

        $this->assertEqualsWithDelta(365, now()->diffInDays(app(EntitlementService::class)->activeUntil($this->member->fresh())), 0.01);
    }

    public function test_rejecting_tells_the_member_why_and_lets_them_try_again(): void
    {
        $admin = $this->admin();
        $this->send();
        $payment = PaymentRequest::firstOrFail();

        $this->actingAs($admin);
        Livewire::test(ListPaymentRequests::class)
            ->callTableAction('reject', $payment, ['reason' => 'No transfer from this name.'])
            ->assertHasNoTableActionErrors();

        $this->assertSame(PaymentRequest::STATUS_REJECTED, $payment->fresh()->status);
        $this->actingAs($this->member)->getJson('/api/me')
            ->assertJsonPath('plan.key', 'free')
            ->assertJsonPath('payment.status', 'rejected')
            ->assertJsonPath('payment.rejection_reason', 'No transfer from this name.');
        $this->send()->assertCreated();
    }

    public function test_reviewed_payments_cannot_be_reviewed_again(): void
    {
        $admin = $this->admin();
        $this->send();
        $payment = PaymentRequest::firstOrFail();
        $this->actingAs($admin);

        Livewire::test(ViewPaymentRequest::class, ['record' => $payment->id])->callAction('approve');
        Livewire::test(ViewPaymentRequest::class, ['record' => $payment->id])->assertActionHidden('approve')->assertActionHidden('reject');
        $this->assertSame(1, Subscription::count());
    }

    public function test_the_same_screenshot_sent_twice_is_flagged(): void
    {
        $file = UploadedFile::fake()->image('receipt.png', 400, 800);
        $this->send(['screenshot' => $file]);
        $first = PaymentRequest::firstOrFail();
        $other = User::create(['phone' => '+201033334444', 'locale' => 'en']);
        $this->actingAs($other)->post('/api/payments', [
            'price' => 'monthly', 'screenshot' => $file, 'sender_name' => 'Someone',
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->assertSame(1, $first->duplicates()->count());
    }

    public function test_receipt_images_are_for_admins_only(): void
    {
        $this->send();
        $payment = PaymentRequest::firstOrFail();
        $url = route('admin.payment-screenshot', $payment);

        $this->get($url)->assertForbidden();
        $this->actingAs($this->member)->get($url)->assertForbidden();
    }

    /** A waiting payment created directly, so the test only logs in as the admin. */
    private function waitingPayment(): PaymentRequest
    {
        $path = UploadedFile::fake()->image('receipt.png')->store('payments/'.$this->member->id, 'local');

        return $this->member->paymentRequests()->create([
            'plan_id' => Plan::pro()->id, 'amount_egp' => 700, 'days' => 30, 'reference' => PaymentRequest::referenceFor($this->member),
            'sender_name' => 'Omar Ali', 'screenshot_path' => $path, 'screenshot_hash' => str_repeat('a', 64),
        ]);
    }

    public function test_admin_can_open_the_receipt_and_the_payments_pages(): void
    {
        $payment = $this->waitingPayment();
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.payment-screenshot', $payment))->assertOk();
        $this->get('/admin/payments')->assertOk()->assertSee('SF-');
        $this->get("/admin/payments/{$payment->id}")->assertOk()->assertSee('Omar Ali');
        $this->get('/admin')->assertOk();
    }

    public function test_only_super_admin_edits_payment_settings(): void
    {
        $this->actingAs($this->admin())->get('/admin/payment-settings')->assertForbidden();
    }

    public function test_super_admin_opens_payment_settings(): void
    {
        $super = User::create(['phone' => '+201000000009', 'name' => 'Owner', 'role' => User::ROLE_SUPER_ADMIN, 'locale' => 'en']);
        app()->setLocale('en');
        $this->actingAs($super)->get('/admin/payment-settings')->assertOk()->assertSee('solidfit@instapay');
    }
}
