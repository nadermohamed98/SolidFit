<?php

namespace App\Http\Controllers;

use App\Models\CoachMessage;
use App\Services\Ai\AiException;
use App\Services\Billing\EntitlementService;
use App\Services\Coach\CoachService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CoachController extends Controller
{
    public function index(Request $request, EntitlementService $entitlements): JsonResponse
    {
        $messages = $request->user()->coachMessages()->latest('id')->limit(100)->get()->reverse()->values();

        return response()->json([
            'messages' => $messages->map(fn (CoachMessage $m) => $this->present($m)),
            'quota' => $entitlements->summary($request->user())['coach_chat'] ?? null,
        ]);
    }

    public function store(Request $request, CoachService $coach, EntitlementService $entitlements): JsonResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'min:2', 'max:1000']]);

        try {
            $result = $coach->ask($request->user(), $data['message']);
        } catch (AiException) {
            return response()->json(['message' => __('coach.unavailable'), 'code' => 'coach_unavailable'], 503);
        }

        return response()->json([
            'question' => $this->present($result['question']),
            'answer' => $this->present($result['answer']),
            'quota' => $entitlements->summary($request->user())['coach_chat'] ?? null,
        ], 201);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->user()->coachMessages()->delete();

        return response()->json(null, 204);
    }

    private function present(CoachMessage $m): array
    {
        return ['id' => $m->id, 'role' => $m->role, 'content' => $m->content, 'created_at' => $m->created_at?->toIso8601String()];
    }
}
