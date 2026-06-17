<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware that checks a named permission gate.
 *
 * Usage in routes:
 *   Route::get('/patients', ...)->middleware('permission:patients.view');
 *
 * WHY a dedicated middleware instead of calling Gate::authorize() in controllers:
 * Putting authorization in the route definition keeps controllers focused on
 * handling requests. It also makes the permission requirements visible in
 * routes/web.php at a glance, which is valuable for code review and audits.
 */
class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (! $request->user() || ! Gate::allows($permission)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Forbidden.'], 403);
            }

            abort(403, "You do not have permission to perform this action: [{$permission}]");
        }

        return $next($request);
    }
}