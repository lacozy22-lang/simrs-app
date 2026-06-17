<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Handles authentication: show login form, process login, logout.
 *
 * WHY a dedicated Auth controller instead of using Laravel Breeze/Fortify:
 * - We have a custom UserStatus enum check (active/inactive/suspended).
 * - We need role-aware post-login redirects.
 * - Keeping it hand-written makes the authentication flow fully visible
 *   and explainable in a portfolio/interview context — no "magic" package.
 *
 * WHY the controller is thin:
 * All validation logic lives in LoginRequest. The controller only
 * orchestrates: validate → authenticate → redirect.
 */
class AuthController extends Controller
{
    // ── Show Login Form ───────────────────────────────────────────────────────

    public function showLogin(): View|RedirectResponse
    {
        // Already authenticated users should not see the login page.
        if (Auth::check()) {
            return redirect()->intended(route('dashboard'));
        }

        return view('auth.login');
    }

    // ── Process Login ─────────────────────────────────────────────────────────

    /**
     * Attempt authentication with the validated credentials.
     *
     * Flow:
     * 1. LoginRequest validates + rate-limits the attempt.
     * 2. LoginRequest::authenticate() calls Auth::attempt() and checks
     *    account status — throws ValidationException on failure.
     * 3. Session is regenerated to prevent session fixation attacks.
     * 4. Redirect to the originally intended URL or dashboard.
     *
     * WHY session()->regenerate() AFTER authentication:
     * Before login the user has an anonymous session. After login we must
     * issue a new session ID so an attacker who obtained the pre-login
     * session ID cannot hijack the authenticated session (session fixation).
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))
                         ->with('success', 'Welcome back, ' . Auth::user()->name . '!');
    }

    // ── Logout ────────────────────────────────────────────────────────────────

    /**
     * Log the user out and invalidate their session.
     *
     * WHY POST-only logout (enforced in routes via Route::post):
     * GET-based logout is vulnerable to CSRF via image tags or links.
     *   <img src="/logout"> would silently log the user out.
     * POST requires an intentional form submission with a CSRF token.
     *
     * WHY session()->invalidate() AND regenerateToken():
     * invalidate() destroys the session data and generates a new session ID.
     * regenerateToken() replaces the CSRF token in the new session so the
     * next page load gets a fresh token — otherwise the first POST after
     * logout would fail with a "419 Page Expired" error.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
                         ->with('success', 'You have been logged out successfully.');
    }
}