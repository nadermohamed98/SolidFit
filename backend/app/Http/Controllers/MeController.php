<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Http\Resources\MeResource;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MeController extends Controller
{
    public function show(Request $request): MeResource
    {
        return new MeResource($request->user());
    }

    public function update(Request $request): MeResource
    {
        $data = $request->validate([
            'name' => ['sometimes', 'nullable', 'string', 'max:80'],
            'locale' => ['sometimes', Rule::in(SetLocale::SUPPORTED)],
        ]);

        $request->user()->update($data);

        return new MeResource($request->user());
    }

    /** Account deletion (soft delete; the scheduler purges personal data later). */
    public function destroy(Request $request)
    {
        $user = $request->user();
        auth()->guard('web')->logout();
        $request->session()->invalidate();
        $user->delete();

        return response()->json(['ok' => true]);
    }
}
