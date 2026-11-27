<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            Log::warning('Google authentication callback failed.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return $this->failure('تعذر إكمال تسجيل الدخول عبر Google. يرجى المحاولة مرة أخرى.');
        }

        $email = Str::lower(trim((string) $googleUser->getEmail()));
        $googleId = trim((string) $googleUser->getId());
        $rawUser = $googleUser->getRaw();

        if ($email === '' || $googleId === '' || ($rawUser['email_verified'] ?? false) !== true) {
            return $this->failure('لم يرسل Google بريداً إلكترونياً موثّقاً لهذا الحساب.');
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if (! $user) {
            return $this->failure('لا يوجد حساب في النظام مرتبط بهذا البريد. يرجى التواصل مع الإدارة.');
        }

        if (! $user->is_active) {
            return $this->failure('هذا الحساب غير مفعّل حالياً. يرجى التواصل مع الإدارة.');
        }

        if ($user->google_id !== null && ! hash_equals((string) $user->google_id, $googleId)) {
            return $this->failure('هذا الحساب مرتبط مسبقاً بحساب Google آخر. يرجى التواصل مع الإدارة.');
        }

        if (User::query()->where('google_id', $googleId)->whereKeyNot($user->getKey())->exists()) {
            return $this->failure('حساب Google هذا مرتبط بمستخدم آخر. يرجى التواصل مع الإدارة.');
        }

        if ($user->google_id === null) {
            $user->forceFill([
                'google_id' => $googleId,
                'google_linked_at' => now(),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        }

        Auth::login($user, remember: true);
        request()->session()->regenerate();

        return redirect()->intended($this->destinationFor($user));
    }

    private function destinationFor(User $user): string
    {
        if ($user->must_change_password) {
            return route('admin.password.change', absolute: false);
        }

        if ($user->type === 'student') {
            return $user->student
                ? route('admin.students.show', $user->student, absolute: false)
                : route('admin.profile', absolute: false);
        }

        if (in_array($user->type, ['employee', 'super-admin'], true)) {
            return route('admin.portal', absolute: false);
        }

        return $user->landingRoute() ?? route('dashboard', absolute: false);
    }

    private function failure(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['google' => $message]);
    }
}
