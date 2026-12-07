<?php

namespace App\Http\Controllers;

use App\Http\Resources\PaymentRequestResource;
use App\Models\PaymentRequest;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Services\Billing\PaymentService;
use App\Settings\PaymentSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Paying for Pro by InstaPay: where to send the money, sending the receipt, and the member's history. */
class PaymentController extends Controller
{
    public function checkout(Request $request, PaymentSettings $settings): JsonResponse
    {
        $locale = app()->getLocale();
        $plan = Plan::active()->where('key', $request->query('plan', Plan::PRO))->with(['prices' => fn ($q) => $q->active()])->first();
        abort_if(! $plan || $plan->isFree() || $plan->prices->isEmpty(), 404);

        $user = $request->user();

        return response()->json([
            'available' => $settings->ready(),
            'plan' => [
                'key' => $plan->key,
                'name' => $plan->name($locale),
            ],
            'prices' => PlanPrice::forDisplay($plan->prices, $locale),
            'instapay' => $settings->ready() ? [
                'address' => $settings->instapay_address,
                'phone' => $settings->instapay_phone,
                'account_name' => $settings->account_name,
                'link' => $settings->instapay_link,
                'instructions' => $locale === 'ar' ? $settings->instructions_ar : $settings->instructions_en,
            ] : null,
            'reference' => PaymentRequest::referenceFor($user),
            'review_hours' => $settings->review_hours,
            'requests' => PaymentRequestResource::collection($user->paymentRequests()->with(['plan', 'price'])->latest('id')->limit(10)->get()),
        ]);
    }

    public function store(Request $request, PaymentService $payments, PaymentSettings $settings): JsonResponse
    {
        abort_unless($settings->ready(), 422, __('billing.payment.unavailable'));

        $data = $request->validate([
            'price' => ['required', 'string', Rule::exists('plan_prices', 'key')->where('is_active', true)],
            'screenshot' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'sender_name' => ['required', 'string', 'min:2', 'max:100'],
            'sender_account' => ['nullable', 'string', 'max:100'],
        ]);

        $payment = $payments->submit(
            $request->user(),
            PlanPrice::where('key', $data['price'])->with('plan')->firstOrFail(),
            $request->file('screenshot'),
            $data['sender_name'],
            $data['sender_account'] ?? null,
        );

        return (new PaymentRequestResource($payment->load(['plan', 'price'])))->response()->setStatusCode(201);
    }

    public function cancel(Request $request, int $id, PaymentService $payments): PaymentRequestResource
    {
        $payment = $request->user()->paymentRequests()->findOrFail($id);
        $payments->cancel($payment);

        return new PaymentRequestResource($payment->load(['plan', 'price']));
    }
}
