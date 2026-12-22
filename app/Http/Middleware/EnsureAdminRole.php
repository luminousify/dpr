<?php

namespace App\Http\Middleware;

use App\Models\AdminUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces allowed user.posisi roles on admin-guarded mutation routes
 * (e.g., admin.role:admin,ppic,qa,tm or admin.role:admin,mixer).
 */
class EnsureAdminRole
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$allowedRoles): Response
    {
        $user = Auth::guard('admin')->user();
        if (! $user instanceof AdminUser) {
            return redirect()->route('admin.login');
        }

        $posisi = strtolower(trim((string) $user->posisi));
        $normalized = array_map(static fn (string $r): string => strtolower(trim($r)), $allowedRoles);

        if ($normalized !== [] && ! in_array($posisi, $normalized, true)) {
            abort(403, 'Unauthorized role for this action.');
        }

        return $next($request);
    }
}
