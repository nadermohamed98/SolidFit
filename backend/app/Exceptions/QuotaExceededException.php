<?php

namespace App\Exceptions;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use RuntimeException;

/** The user has used this period's allowance of a feature. */
class QuotaExceededException extends RuntimeException
{
    public function __construct(
        public readonly string $feature,
        public readonly ?int $limit,
        public readonly CarbonImmutable $resetsAt,
        public readonly bool $canUpgrade,
    ) {
        parent::__construct("Quota for [{$feature}] used up.");
    }

    public function render(): JsonResponse
    {
        $locale = app()->getLocale();
        $date = $this->resetsAt->locale($locale)->translatedFormat('j F');
        $key = $this->canUpgrade ? 'billing.quota_exceeded_upgrade' : 'billing.quota_exceeded';

        return response()->json([
            'message' => __($key, [
                'feature' => config("features.{$this->feature}.label.{$locale}"),
                'limit' => $this->limit ?? '',
                'date' => $date,
            ]),
            'code' => 'quota_exceeded',
            'feature' => $this->feature,
            'limit' => $this->limit,
            'resets_at' => $this->resetsAt->toIso8601String(),
            'can_upgrade' => $this->canUpgrade,
        ], 429);
    }
}
