<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Client portal login.
 * - 5 failed attempts per email+IP within 15 minutes → locked out for 15 minutes (config ra.login_lockout).
 * - Only active client accounts may sign in here (admins use the admin console).
 * - Success / failure / lockout are written to login_logs by App\Auth\AuthEventSubscriber.
 */
class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $authenticated = Auth::guard('web')->attemptWhen(
            $this->only('email', 'password'),
            fn (User $user) => $user->is_active && $user->isClient(),
            false, // no "remember me": it would bypass the 30-minute idle timeout
        );

        if (! $authenticated) {
            RateLimiter::hit($this->throttleKey(), config('ra.login_lockout.decay_minutes') * 60);

            // Same generic message for every failure reason (no account enumeration).
            throw ValidationException::withMessages(['email' => trans('auth.failed')]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), config('ra.login_lockout.max_attempts'))) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)]),
        ]);
    }

    public function throttleKey(): string
    {
        return 'login:'.Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
