<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts operational endpoints (queue_drain, c_scheduler) to CLI or
 * loopback HTTP callers (127.0.0.1 / ::1).
 */
class EnsureLocalOnly
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $ip = $request->ip();
        $isLoopback = in_array($ip, ['127.0.0.1', '::1'], true);

        if (! $isLoopback) {
            return response()->json([
                'status' => 'error',
                'error' => 'Forbidden',
            ], 403);
        }

        return $next($request);
    }
}
