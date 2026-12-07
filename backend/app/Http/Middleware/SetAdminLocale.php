<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The admin panel follows the admin's saved language (Arabic switches Filament to right-to-left). */
class SetAdminLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale ?? $request->session()->get('admin_locale');

        if (in_array($locale, SetLocale::SUPPORTED, true)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
