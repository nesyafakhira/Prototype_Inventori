<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\StatusLogin;
use App\Http\Requests\LoginRequest;
use App\Services\LoginRateLimiter;
use App\Services\LoginService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

final class AuthController
{
    public function __construct(
        private readonly LoginService $loginService,
        private readonly LoginRateLimiter $loginRateLimiter,
    ) {}

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $username = (string) $request->input('username');
        $password = (string) $request->input('password');
        $kunciRateLimit = $this->loginRateLimiter->kunci($username, $request->ip() ?? '');

        if ($this->loginRateLimiter->terlaluBanyak($kunciRateLimit)) {
            $detik = $this->loginRateLimiter->sisaDetik($kunciRateLimit);

            throw ValidationException::withMessages([
                'login' => sprintf('Terlalu banyak percobaan login. Coba lagi dalam %d detik.', $detik),
            ]);
        }

        $this->loginRateLimiter->catat($kunciRateLimit);

        $hasil = $this->loginService->proses($username, $password);

        if ($hasil->status === StatusLogin::Terkunci) {
            throw ValidationException::withMessages([
                'login' => sprintf(
                    'Terlalu banyak percobaan login gagal. Coba lagi dalam %d menit.',
                    $hasil->sisaMenit,
                ),
            ]);
        }

        if ($hasil->status === StatusLogin::Gagal || $hasil->akun === null) {
            throw ValidationException::withMessages([
                'login' => 'Login gagal. Username atau password tidak valid.',
            ]);
        }

        $akun = $hasil->akun;
        $peran = $akun->peran;

        Auth::login($akun);
        $request->session()->regenerate();
        $this->loginRateLimiter->bersihkan($kunciRateLimit);

        return redirect()
            ->intended(route($peran->berandaRoute()))
            ->with('success', sprintf('Selamat datang, %s (%s).', $akun->nama_lengkap, $peran->label()));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah logout.');
    }
}
