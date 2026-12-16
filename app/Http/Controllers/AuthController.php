<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const BATAS_GAGAL_LOGIN = 5;

    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $kunci = 'login:'.Str::lower($credentials['username']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunci, self::BATAS_GAGAL_LOGIN)) {
            return back()
                ->withErrors(['username' => 'Terlalu banyak percobaan login. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.'])
                ->onlyInput('username');
        }

        if (Auth::attempt([...$credentials, 'is_active' => true])) {
            RateLimiter::clear($kunci);
            $request->session()->regenerate();
            $request->session()->put('tahun_aktif', $request->user()->tahun_aktif ?? now()->year);

            return redirect()->intended(route('dashboard'));
        }

        RateLimiter::hit($kunci);

        $pesan = Auth::validate($credentials)
            ? 'Akun Anda dinonaktifkan. Hubungi Admin.'
            : 'Username atau password salah.';

        return back()->withErrors(['username' => $pesan])->onlyInput('username');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
