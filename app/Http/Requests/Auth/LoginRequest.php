<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\AuthSecurityService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];

        if ($this->requiresCaptcha()) {
            $rules['captcha_answer'] = ['required', 'string'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'login.required' => 'Enter your email address or username.',
            'captcha_answer.required' => 'Answer the verification question before signing in.',
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $security = app(AuthSecurityService::class);
        $user = $this->attemptedUser();

        if ($this->requiresCaptcha() && ! $security->captchaIsValid($this)) {
            $security->generateCaptcha($this);
            $security->recordLoginFailure($user, $this, 'captcha_failed');

            throw ValidationException::withMessages([
                'captcha_answer' => 'The verification answer is incorrect.',
            ]);
        }

        if (! $user || ! $user->isActiveForLogin() || ! Auth::attempt(['email' => $user->email, 'password' => $this->string('password')->toString()], $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());
            $security->recordLoginFailure($user, $this, $user && ! $user->isActiveForLogin() ? 'account_not_active' : 'invalid_credentials');

            if ($user && $user->fresh()?->captcha_required_until?->isFuture()) {
                $security->generateCaptcha($this);
            }

            throw ValidationException::withMessages([
                'login' => trans('auth.failed'),
            ]);
        }

        $security->clearCaptcha($this);
        $security->recordLoginSuccess($user, $this);
        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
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
            'login' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('login')).'|'.$this->ip());
    }

    public function requiresCaptcha(): bool
    {
        return (bool) $this->attemptedUser()?->captcha_required_until?->isFuture()
            || $this->session()->has('captcha_answer_hash');
    }

    public function attemptedUser(): ?User
    {
        $login = $this->string('login')->toString();

        return User::query()
            ->where('email', $login)
            ->orWhere('username', $login)
            ->first();
    }
}
