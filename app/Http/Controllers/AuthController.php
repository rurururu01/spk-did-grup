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
    /**
     * Menampilkan halaman login admin.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Memproses autentikasi admin dengan validasi ketat (@gmail.com),
     * proteksi brute-force (RateLimiter), dan regenerasi sesi (anti session fixation).
     */
    public function login(Request $request): RedirectResponse
    {
        // Normalisasi email sebelum validasi & throttle
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email', ''))),
        ]);

        $credentials = $request->validate(
            [
                'email' => [
                    'required',
                    'string',
                    'max:255',
                    'email:rfc',
                    'regex:/^[a-zA-Z0-9._%+-]+@gmail\.com$/i',
                ],
                'password' => ['required', 'string', 'min:8', 'max:128'],
            ],
            [
                'email.required' => 'Alamat email wajib diisi.',
                'email.email' => 'Format alamat email tidak valid.',
                'email.regex' => 'Login hanya diperbolehkan menggunakan alamat email @gmail.com yang valid.',
                'password.required' => 'Password wajib diisi.',
                'password.min' => 'Password minimal harus terdiri dari 8 karakter.',
            ]
        );

        $throttleKey = $this->throttleKey($credentials['email'], (string) $request->ip());

        // Proteksi Brute-Force: maksimal 5 percobaan gagal per 60 detik
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors([
                    'email' => "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$seconds} detik.",
                ])
                ->onlyInput('email');
        }

        $remember = $request->boolean('remember');

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ], $remember)) {
            RateLimiter::hit($throttleKey, 60);

            // Pesan error generik agar mencegah enumerasi akun
            return back()
                ->withErrors([
                    'email' => 'Email atau password yang Anda masukkan salah.',
                ])
                ->onlyInput('email');
        }

        // Bersihkan hitungan gagal & regenerasi ID sesi untuk cegah Session Fixation
        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Logout aman: hapus sesi, invalidate, dan regenerasi CSRF token.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Anda berhasil keluar dari sistem dengan aman.');
    }

    /**
     * Membuat kunci rate limiter unik berbasis email + IP klien.
     */
    protected function throttleKey(string $email, string $ip): string
    {
        return 'login:' . Str::transliterate(Str::lower($email) . '|' . $ip);
    }
}
