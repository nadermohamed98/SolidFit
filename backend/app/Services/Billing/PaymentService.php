<?php

namespace App\Services\Billing;

use App\Filament\Resources\PaymentRequests\PaymentRequestResource;
use App\Models\PaymentRequest;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Manual InstaPay payments: the member transfers the money in their bank app and uploads the
 * receipt; an admin checks it against the account and approves (Pro starts) or rejects it.
 */
class PaymentService
{
    public const DISK = 'local';

    public function __construct(private EntitlementService $entitlements) {}

    public function submit(User $user, PlanPrice $price, UploadedFile $screenshot, string $senderName, ?string $senderAccount): PaymentRequest
    {
        $plan = $price->plan;
        if (! $plan || $plan->isFree() || ! $plan->is_active || ! $price->is_active || $price->price_egp <= 0) {
            throw ValidationException::withMessages(['plan' => __('billing.payment.plan_unavailable')]);
        }

        $path = $screenshot->store("payments/{$user->id}", self::DISK);
        if ($path === false) {
            throw new RuntimeException('Could not store the payment screenshot.');
        }

        try {
            $request = DB::transaction(function () use ($user, $plan, $price, $screenshot, $senderName, $senderAccount, $path) {
                // One open request per member: lock their row so two quick submits can't both pass.
                User::whereKey($user->id)->lockForUpdate()->first();
                if ($user->paymentRequests()->pending()->exists()) {
                    throw ValidationException::withMessages(['screenshot' => __('billing.payment.already_pending')]);
                }

                return $user->paymentRequests()->create([
                    'plan_id' => $plan->id,
                    'plan_price_id' => $price->id,
                    'amount_egp' => $price->price_egp,
                    'days' => $price->duration_days,
                    'reference' => PaymentRequest::referenceFor($user),
                    'sender_name' => trim($senderName),
                    'sender_account' => filled($senderAccount) ? trim($senderAccount) : null,
                    'screenshot_path' => $path,
                    'screenshot_hash' => hash_file('sha256', $screenshot->getRealPath()),
                    'status' => PaymentRequest::STATUS_PENDING,
                ]);
            });
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete($path);
            throw $e;
        }

        $this->notifyAdmins($request);

        return $request;
    }

    public function approve(PaymentRequest $request, User $admin, ?string $note = null): Subscription
    {
        return DB::transaction(function () use ($request, $admin, $note) {
            $fresh = PaymentRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->ensurePending($fresh);

            $subscription = $this->entitlements->grant(
                $fresh->user,
                $fresh->plan,
                $fresh->days,
                $admin,
                trim("InstaPay {$fresh->reference}. ".($note ?? '')),
                Subscription::SOURCE_INSTAPAY,
                $fresh->id,
            );

            $fresh->update([
                'status' => PaymentRequest::STATUS_APPROVED,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'subscription_id' => $subscription->id,
            ]);
            $request->setRawAttributes($fresh->getAttributes(), true);

            return $subscription;
        });
    }

    public function reject(PaymentRequest $request, User $admin, string $reason): void
    {
        DB::transaction(function () use ($request, $admin, $reason) {
            $fresh = PaymentRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->ensurePending($fresh);
            $fresh->update([
                'status' => PaymentRequest::STATUS_REJECTED,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'rejection_reason' => trim($reason),
            ]);
            $request->setRawAttributes($fresh->getAttributes(), true);
        });
    }

    /** The member withdraws a request they sent by mistake (only while it's still waiting). */
    public function cancel(PaymentRequest $request): void
    {
        DB::transaction(function () use ($request) {
            $fresh = PaymentRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->ensurePending($fresh);
            $fresh->update(['status' => PaymentRequest::STATUS_CANCELLED]);
            $request->setRawAttributes($fresh->getAttributes(), true);
        });
    }

    private function ensurePending(PaymentRequest $request): void
    {
        if (! $request->isPending()) {
            throw ValidationException::withMessages(['status' => __('billing.payment.not_pending')]);
        }
    }

    /** Bell notification in the admin panel for every active admin. */
    private function notifyAdmins(PaymentRequest $request): void
    {
        $admins = User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])->where('is_active', true)->get();
        foreach ($admins as $admin) {
            $locale = $admin->locale ?: 'ar';
            Notification::make()
                ->title(__('admin.payments.new_notification', ['amount' => (float) $request->amount_egp], $locale))
                ->body(trim(($request->user->name ?? '').' '.$request->user->phone).' · '.$request->reference)
                ->icon('heroicon-o-banknotes')
                ->warning()
                ->actions([
                    Action::make('review')
                        ->label(__('admin.payments.review', [], $locale))
                        ->url(PaymentRequestResource::getUrl('view', ['record' => $request], panel: 'admin')),
                ])
                ->sendToDatabase($admin);
        }
    }
}
