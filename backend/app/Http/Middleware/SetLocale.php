<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** API responses follow the site language: Accept-Language header, then the user's saved locale. */
class SetLocale
{
    public const SUPPORTED = ['ar', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $header = substr((string) $request->header('Accept-Language'), 0, 2);
        $locale = in_array($header, self::SUPPORTED, true) ? $header : ($request->user()?->locale ?? 'ar');

        app()->setLocale($locale);

        return $next($request);
    }
}
