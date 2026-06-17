<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensures that even after a valid login, only Active users can proceed.
 *
 * WHY this middleware exists alongside Laravel's built-in auth:
 * Laravel's auth guard only checks credentials (email + password).
 * It does not check whether the account is active/suspended.
 * Without this middleware, a user whose account was suspended after they
 * logged in would continue to have full access until their session expires.
 *
 * Placement: apply after 'auth' in the middleware stack.
 * The check runs on every authenticated request, which is intentional —
 * suspension takes effect immediately on the next request.
 */
class CheckActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->status !== UserStatus::Active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                             ->withErrors(['email' => 'Your account has been suspended or deactivated. Please contact the administrator.']);
        }

        return $next($request);
    }
}