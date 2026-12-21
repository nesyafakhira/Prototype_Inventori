@extends('layouts.guest')

@section('judul', 'Login')

@section('content')
    <div class="login-shell mx-auto w-100">
        <div class="login-brand">
            <img src="{{ asset('assets/images/inventrack-logo.svg') }}" alt="{{ config('app.name') }}" class="login-logo">
            <div class="login-brand-sub">Sistem Informasi Inventori Gudang Suku Cadang Kendaraan</div>
        </div>

        <x-pesan-sesi />

        <div class="card kartu-login">
            <div class="card-body p-4 p-md-5">
                <h1 class="h4 mb-1">Masuk ke Sistem</h1>
                <p class="text-muted small mb-4">Gunakan akun yang diberikan untuk peran Anda.</p>

                @error('login')
                    <div class="alert alert-danger" role="alert">{{ $message }}</div>
                @enderror

                <form method="post" action="{{ route('login.kirim') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" id="username" name="username" class="form-control" maxlength="50"
                               autocomplete="username" required autofocus value="{{ old('username') }}">
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" id="password" name="password" class="form-control"
                               autocomplete="current-password" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Login</button>
                </form>
            </div>
        </div>
    </div>
@endsection
