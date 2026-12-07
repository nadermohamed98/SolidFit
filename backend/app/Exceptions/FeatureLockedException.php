<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** The user's plan doesn't include this feature. */
class FeatureLockedException extends RuntimeException
{
    public function __construct(public readonly string $feature)
    {
        parent::__construct("Feature [{$feature}] needs an upgrade.");
    }

    public function render(): JsonResponse
    {
        $locale = app()->getLocale();

        return response()->json([
            'message' => __('billing.upgrade_required', ['feature' => config("features.{$this->feature}.label.{$locale}")]),
            'code' => 'upgrade_required',
            'feature' => $this->feature,
        ], 403);
    }
}
