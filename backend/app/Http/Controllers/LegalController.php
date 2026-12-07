<?php

namespace App\Http\Controllers;

use App\Models\LegalDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LegalController extends Controller
{
    /** Public: the current version of one document, in the request language. */
    public function show(string $type): JsonResponse
    {
        abort_unless(in_array($type, LegalDocument::TYPES, true), 404);
        $doc = LegalDocument::currentOfType($type) ?? abort(404);
        $locale = app()->getLocale();

        return response()->json([
            'id' => $doc->id,
            'type' => $doc->type,
            'version' => $doc->version,
            'title' => $doc->title($locale),
            'body' => $doc->body($locale),
            'published_at' => $doc->published_at->toIso8601String(),
        ]);
    }

    /** Record acceptance of the given current documents. All pending documents must be included. */
    public function accept(Request $request): JsonResponse
    {
        $data = $request->validate([
            'document_ids' => ['required', 'array', 'min:1'],
            'document_ids.*' => ['integer', Rule::exists('legal_documents', 'id')],
        ]);

        $user = $request->user();
        $pending = $user->pendingLegalDocuments();
        $missing = $pending->pluck('id')->diff($data['document_ids']);

        if ($missing->isNotEmpty()) {
            throw ValidationException::withMessages(['document_ids' => 'All current documents must be accepted.']);
        }

        foreach ($pending as $doc) {
            $user->legalAcceptances()->firstOrCreate(
                ['legal_document_id' => $doc->id],
                [
                    'ip' => $request->ip(),
                    'user_agent' => substr((string) $request->userAgent(), 0, 500),
                    'locale' => app()->getLocale(),
                    'accepted_at' => now(),
                ],
            );
        }

        return response()->json(['ok' => true, 'pending_legal' => []]);
    }
}
