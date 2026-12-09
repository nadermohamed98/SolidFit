<?php

use App\Http\Middleware\ActAsTeamPlayer;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureEntitled;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Next.js frontend authenticates with Sanctum session cookies.
        $middleware->statefulApi();
        $middleware->api(append: [SetLocale::class, EnsureActiveAccount::class]);
        $middleware->trustProxies(at: '*'); // behind nginx in Docker
        $middleware->alias(['entitled' => EnsureEntitled::class, 'team.player' => ActAsTeamPlayer::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
