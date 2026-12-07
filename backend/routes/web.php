<?php

use App\Http\Middleware\SetLocale;
use App\Models\PaymentRequest;
use App\Services\Billing\PaymentService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// The website lives in the Next.js app. Laravel only serves /api and /admin.
Route::get('/', fn () => redirect()->away(config('solidfit.frontend_url')));

// Admin panel language switch (saved on the admin's account).
Route::get('/admin-locale/{locale}', function (Request $request, string $locale) {
    $request->session()->put('admin_locale', $locale);
    $request->user()?->update(['locale' => $locale]);

    return redirect()->back(fallback: '/admin');
})->whereIn('locale', SetLocale::SUPPORTED)->name('admin.locale');

// Payment receipts are private files: only admins can open them, through the admin session.
Route::get('/admin/payment-screenshots/{paymentRequest}', function (PaymentRequest $paymentRequest) {
    abort_unless(auth()->user()?->canAccessPanel(Filament::getPanel('admin')), 403);
    abort_unless(Storage::disk(PaymentService::DISK)->exists($paymentRequest->screenshot_path), 404);

    return Storage::disk(PaymentService::DISK)->response($paymentRequest->screenshot_path, headers: [
        'Cache-Control' => 'private, max-age=600',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->name('admin.payment-screenshot');
