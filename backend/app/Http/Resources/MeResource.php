<?php

namespace App\Http\Resources;

use App\Models\LegalDocument;
use App\Models\PaymentRequest;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class MeResource extends JsonResource
{
    public static $wrap = null;

    /** Always 200: a user created during OTP verification would otherwise produce 201. */
    public function toResponse($request)
    {
        return parent::toResponse($request)->setStatusCode(200);
    }

    public function toArray(Request $request): array
    {
        $locale = app()->getLocale();
        $entitlements = app(EntitlementService::class);
        $plan = $entitlements->planFor($this->resource);
        $paidUntil = $plan->isFree() ? null : $entitlements->activeUntil($this->resource);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'locale' => $this->locale,
            'onboarded' => $this->isOnboarded(),
            'plan' => [
                'key' => $plan->key,
                'name' => $plan->name($locale),
                'ends_at' => $paidUntil?->toIso8601String(),
                'days_left' => $paidUntil ? max(0, (int) ceil(now()->diffInSeconds($paidUntil, false) / 86400)) : null,
            ],
            'features' => $entitlements->summary($this->resource),
            // Coach Bundle: shows the Team pages (also read-only after the plan ends, while teams exist).
            'coach' => $plan->isCoach() || $this->coachedTeams()->exists() ? ['active' => $plan->isCoach()] : null,
            // The team this member plays in, if a coach manages their plans.
            'team' => ($team = $this->currentTeam()) ? ['name' => $team->name, 'coach_name' => $team->coach?->name] : null,
            // The payment the member is waiting on, or the last answer they haven't had for long.
            'payment' => ($payment = $this->paymentRequests()
                ->where(fn ($q) => $q->where('status', PaymentRequest::STATUS_PENDING)
                    ->orWhere('reviewed_at', '>=', now()->subDays(3)))
                ->latest('id')->first()) ? [
                    'id' => $payment->id,
                    'status' => $payment->status,
                    'rejection_reason' => $payment->rejection_reason,
                    'created_at' => $payment->created_at?->toIso8601String(),
                    'reviewed_at' => $payment->reviewed_at?->toIso8601String(),
                ] : null,
            'has_accepted_legal_before' => $this->legalAcceptances()->exists(),
            // Documents the user must accept before using the app (new users, or after a new version is published).
            'pending_legal' => $this->pendingLegalDocuments()->map(fn (LegalDocument $doc) => [
                'id' => $doc->id,
                'type' => $doc->type,
                'version' => $doc->version,
                'title' => $doc->title($locale),
            ])->values(),
        ];
    }
}
