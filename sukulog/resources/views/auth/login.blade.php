@extends('layouts.guest')

@section('judul', 'Login')

@section('content')
    <div class="login-shell mx-auto w-100">
        <div class="login-brand">
            <span class="brand-mark brand-mark-lg" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 3 4 7.5v9L12 21l8-4.5v-9L12 3Z"/>
                    <path d="m4 7.5 8 4.5 8-4.5"/>
                    <path d="M12 12v9"/>
                </svg>
            </span>
            <div>
                <div class="login-brand-name">{{ config('app.name') }}</div>
                <div class="login-brand-sub">Sistem Informasi Inventori Gudang Suku Cadang Kendaraan</div>
            </div>
        </div>

        <div class="card kartu-login">
            <div class="card-body p-4 p-md-5">
                <p class="login-kicker">Akses Sistem</p>
                <h1 class="h4 mb-1">Masuk ke Sistem</h1>
                <p class="text-muted small mb-4">Gunakan akun yang diberikan Admin Gudang untuk melanjutkan.</p>

                @if ($errors->has('login'))
                    <x-alert tipe="danger">{{ $errors->first('login') }}</x-alert>
                @endif

                <form method="post" action="{{ route('login.store') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" id="username" name="username"
                               class="form-control @error('username') is-invalid @enderror"
                               maxlength="50" autocomplete="username" required autofocus
                               value="{{ old('username') }}">
                        @error('username')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" id="password" name="password"
                               class="form-control @error('password') is-invalid @enderror"
                               autocomplete="current-password" required>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Login</button>
                </form>
            </div>
        </div>
    </div>
@endsection
