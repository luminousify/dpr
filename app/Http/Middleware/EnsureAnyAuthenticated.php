<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allows access when ANY of the listed auth guards is authenticated
 * (e.g. auth.any:admin,operator for PWA sync & shared autocompletes).
 */
class EnsureAnyAuthenticated
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $checkGuards = $guards !== [] ? $guards : ['admin', 'operator'];

        foreach ($checkGuards as $guard) {
            if (Auth::guard($guard)->check()) {
                return $next($request);
            }
        }

        if ($request->expectsJson() || $request->is('api/*') || $request->is('*autocomplete*')) {
            return response()->json([
                'status' => 'error',
                'error' => 'Not authenticated',
            ], 401);
        }

        return redirect()->route('admin.login');
    }
}
