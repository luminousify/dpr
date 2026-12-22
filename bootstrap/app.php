<?php

use App\Http\Middleware\EnsureAdminRole;
use App\Http\Middleware\EnsureAnyAuthenticated;
use App\Http\Middleware\EnsureLocalOnly;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\StripIndexPhpPrefix;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(StripIndexPhpPrefix::class);
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        // Preserve CI3 verbatim input semantics (empty strings stay '', no forced trimming).
        $middleware->remove([
            TrimStrings::class,
            ConvertEmptyStringsToNull::class,
        ]);

        // PWA cached service workers and local loopback drain callers cannot always attach CSRF tokens.
        $middleware->validateCsrfTokens(except: [
            'api/Sync/submit',
            'c_sync/queue_drain',
            'login_control/getDataDetail/*',
            'c_operator/getDataDetail/*',
        ]);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'admin.role' => EnsureAdminRole::class,
            'auth.any' => EnsureAnyAuthenticated::class,
            'local.only' => EnsureLocalOnly::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request): string {
            if ($request->is('login_op*') || $request->is('c_operator*')) {
                return route('operator.login');
            }

            return route('admin.login');
        });

        $middleware->redirectUsersTo('/c_new/home');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->expectsJson() || $request->is('api/*'),
        );
    })->create();
