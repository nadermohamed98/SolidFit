<?php

namespace App\Http\Resources;

use App\Models\PaymentRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** A member's own payment request. The screenshot itself is only shown to admins. */
/** @mixin PaymentRequest */
class PaymentRequestResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'plan' => $this->plan?->name(app()->getLocale()),
            'option' => $this->price?->name(app()->getLocale()),
            'amount_egp' => (float) $this->amount_egp,
            'days' => $this->days,
            'reference' => $this->reference,
            'sender_name' => $this->sender_name,
            'rejection_reason' => $this->rejection_reason,
            'created_at' => $this->created_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
        ];
    }
}
