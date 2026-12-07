<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentRequest extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'user_id', 'plan_id', 'plan_price_id', 'amount_egp', 'days', 'reference', 'sender_name', 'sender_account',
        'screenshot_path', 'screenshot_hash', 'status', 'reviewed_by', 'reviewed_at', 'rejection_reason', 'subscription_id',
    ];

    protected function casts(): array
    {
        return ['amount_egp' => 'decimal:2', 'reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function price(): BelongsTo
    {
        return $this->belongsTo(PlanPrice::class, 'plan_price_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /** Other requests with the very same screenshot file: a sign the image is being reused. */
    public function duplicates(): Builder
    {
        return static::query()
            ->where('screenshot_hash', $this->screenshot_hash)
            ->whereKeyNot($this->getKey())
            ->where('status', '!=', self::STATUS_CANCELLED);
    }

    /** Waiting longer than the review time promised to members. */
    public function isOverdue(int $reviewHours): bool
    {
        return $this->isPending() && $this->created_at->lt(now()->subHours($reviewHours));
    }

    /** The code members write in the InstaPay note, so admins can match the transfer. Stable per member. */
    public static function referenceFor(User $user): string
    {
        return 'SF-'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT);
    }
}
