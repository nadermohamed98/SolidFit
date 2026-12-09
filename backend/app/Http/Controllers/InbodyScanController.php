<?php

namespace App\Http\Controllers;

use App\Services\Ai\AiException;
use App\Services\Ai\AiService;
use App\Services\Ai\InbodyPhotoReader;
use App\Services\Billing\EntitlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InbodyScanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->subject($request)->inbodyScans()->orderByDesc('measured_on')->orderByDesc('id')->limit(100)->get()
        );
    }

    /** Manual entry. Only weight is required; everything else comes from an InBody report when the user has one. */
    public function store(Request $request, EntitlementService $entitlements): JsonResponse
    {
        $this->checkPlayerQuota($entitlements, $request);

        $data = $request->validate([
            'measured_on' => ['required', 'date', 'before_or_equal:today', 'after:2000-01-01'],
            'weight_kg' => ['required', 'numeric', 'between:30,300'],
            'skeletal_muscle_mass_kg' => ['nullable', 'numeric', 'between:5,120', 'lt:weight_kg'],
            'body_fat_mass_kg' => ['nullable', 'numeric', 'between:1,200', 'lt:weight_kg'],
            'body_fat_percent' => ['nullable', 'numeric', 'between:3,70'],
            'visceral_fat_level' => ['nullable', 'integer', 'between:1,30'],
            'bmr_kcal' => ['nullable', 'integer', 'between:700,4000'],
            'total_body_water_l' => ['nullable', 'numeric', 'between:10,100'],
            'inbody_score' => ['nullable', 'integer', 'between:30,100'],
        ]);

        $scan = $this->subject($request)->inbodyScans()->create($data + ['source' => $request->boolean('from_photo') ? 'photo' : 'manual']);

        return response()->json($scan, 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->subject($request)->inbodyScans()->findOrFail($id)->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * Read the numbers from a photo of the report (Pro: inbody_photo). Nothing is saved: the member checks the
     * numbers in the form and saves them with store(). The photo is not kept.
     */
    public function readPhoto(Request $request, InbodyPhotoReader $reader, AiService $ai, EntitlementService $entitlements): JsonResponse
    {
        // Reading doesn't use up a scan (saving does), but a coach with none left this month can't read either.
        $this->checkPlayerQuota($entitlements, $request);

        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192']]);

        if (! $ai->canReadImages()) {
            return response()->json(['message' => __('profile.inbody_photo.not_ready'), 'code' => 'vision_not_configured'], 503);
        }

        try {
            $result = $reader->read($this->subject($request), $request->file('photo'));
        } catch (AiException) {
            return response()->json(['message' => __('profile.inbody_photo.failed'), 'code' => 'read_failed'], 503);
        }

        if (! $result['is_report']) {
            return response()->json(['message' => __('profile.inbody_photo.not_a_report'), 'code' => 'not_a_report'], 422);
        }

        return response()->json($result['values']);
    }

    /** Coach Bundle: InBody scans a coach adds for a player count toward the player's monthly allowance. */
    private function checkPlayerQuota(EntitlementService $entitlements, Request $request): void
    {
        if ($coach = $this->actingCoach()) {
            $entitlements->checkForPlayer($coach, 'player_inbody', $this->subject($request));
        }
    }
}
