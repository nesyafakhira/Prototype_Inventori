@extends('layouts.guest')

@section('judul', 'Login')

@section('content')
    <div class="row justify-content-center">
        <div class="col-sm-10 col-md-7 col-lg-5">
            <div class="card shadow-sm kartu-login">
                <div class="card-body p-4">
                    <h1 class="h4 mb-1">Masuk ke Sistem</h1>
                    <p class="text-muted small mb-4">Sistem Informasi Inventori Gudang Suku Cadang Kendaraan</p>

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
    </div>
@endsection
