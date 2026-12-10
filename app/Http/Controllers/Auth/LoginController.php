<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        $staff = User::query()
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN role = 'kasir' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();

        return view('auth.login', [
            'staff' => $staff,
            'settings' => StoreSetting::allAsMap(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $mode = $request->input('mode', 'password');
        $throttleKey = 'login:'.$mode.':'.$request->ip().':'.strtolower((string) $request->input($mode === 'pin' ? 'user_id' : 'username'));

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                $mode === 'pin' ? 'pin' : 'username' => "Terlalu banyak percobaan gagal. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        if ($mode === 'pin') {
            $data = $request->validate([
                'user_id' => ['required', 'integer', 'exists:users,id'],
                'pin' => ['required', 'string', 'min:4', 'max:6'],
            ]);

            $user = User::query()->where('id', $data['user_id'])->where('is_active', true)->first();

            if (! $user || ! $user->verifyPin($data['pin'])) {
                RateLimiter::hit($throttleKey, 60);
                throw ValidationException::withMessages([
                    'pin' => 'PIN kasir tidak sesuai.',
                ]);
            }

            RateLimiter::clear($throttleKey);
            Auth::login($user, true);
            $request->session()->regenerate();
            $user->forceFill(['last_login_at' => now()])->save();

            return redirect()->intended($user->isAdmin() ? route('dashboard') : route('pos.index'));
        }

        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages([
                'username' => 'Username atau kata sandi salah.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended($user->isAdmin() ? route('dashboard') : route('pos.index'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
