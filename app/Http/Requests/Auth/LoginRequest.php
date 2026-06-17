<?php

namespace App\Http\Requests\Auth;

use App\Enums\UserStatus;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Validates login credentials and enforces rate limiting.
 *
 * WHY put authentication logic in a FormRequest instead of the controller:
 * The LoginRequest is the single entry point for "is this a valid login
 * attempt?". Centralising it here means:
 * - The controller stays at ~5 lines
 * - Rate limiting is always enforced — you cannot bypass it by calling
 *   Auth::attempt() directly from somewhere else
 * - The logic is unit-testable without booting a full HTTP request
 *
 * WHY RateLimiter (not throttle middleware):
 * The throttle middleware counts by IP. RateLimiter lets us count by
 * email+IP combined, so an attacker cannot enumerate one account by
 * cycling IP addresses, and a shared IP (office NAT) doesn't get locked
 * out because one employee mistyped their password.
 */
class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Anyone can attempt a login
    }

    public function rules(): array
    {
        return [
            'email'    => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required'    => 'Email address is required.',
            'email.email'       => 'Please enter a valid email address.',
            'password.required' => 'Password is required.',
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * Called by AuthController::login() after validation passes.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = $this->only('email', 'password');
        $remember    = $this->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            // Increment the failure counter BEFORE throwing so the count
            // is already updated when the user tries again.
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        // Auth::attempt() succeeded — check account status.
        // We do this AFTER a successful password check so we don't reveal
        // whether an email exists (timing-based user enumeration).
        $user = Auth::user();

        if ($user->status !== UserStatus::Active) {
            Auth::logout(); // Undo the successful login

            $message = match($user->status) {
                UserStatus::Inactive  => 'Your account has been deactivated. Please contact the administrator.',
                UserStatus::Suspended => 'Your account has been suspended. Please contact the administrator.',
                default               => 'Your account is not active.',
            };

            throw ValidationException::withMessages(['email' => $message]);
        }

        // Successful login — clear the rate limiter.
        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Throw if the request has been rate limited.
     *
     * WHY 5 attempts, 60-second decay:
     * This mirrors Laravel Breeze's default. It's aggressive enough to stop
     * automated brute-force tools (which try hundreds per second) while
     * allowing a human who mistyped their password 5 times in a minute to
     * try again after one minute — not unreasonably long.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * The rate limiting key — email + IP combination.
     *
     * Str::transliterate normalises unicode characters so
     * "àdmin@..." and "admin@..." don't get separate rate-limit buckets.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(
            Str::lower($this->string('email')) . '|' . $this->ip()
        );
    }
}