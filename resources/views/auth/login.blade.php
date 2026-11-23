@extends('layouts.auth')
@section('judul', 'Masuk')

@section('content')
    <div class="login-full">
        <div class="login-card">
            <div class="text-center mb-4">
                <span class="brand-logo mx-auto text-white mb-2" style="background:var(--primary)"><i
                        class="bi bi-droplet-half"></i></span>
                <h4 class="fw-bold mb-0">{{ config('laundry.nama') }}</h4>
                <small class="text-muted">Sistem Informasi Manajemen Laundry</small>
            </div>

            <h5 class="fw-bold mb-1">Selamat datang 👋</h5>
            <p class="text-muted mb-4">Masuk dengan akun Administrator atau Petugas.</p>

            <form method="POST" action="{{ route('login.proses') }}" data-sekali novalidate>
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-envelope"></i></span>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" autofocus
                            autocomplete="username" class="form-control @error('email') is-invalid @enderror"
                            placeholder="nama@email.com">
                        @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Kata sandi</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-lock"></i></span>
                        <input type="password" id="password" name="password" autocomplete="current-password"
                            class="form-control @error('password') is-invalid @enderror" placeholder="Kata sandi">
                        @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label" for="remember">Ingat saya</label>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold"><i
                        class="bi bi-box-arrow-in-right"></i> Masuk</button>
            </form>
        </div>

        <div class="login-footer">&copy; {{ date('Y') }} {{ config('laundry.nama') }}</div>
    </div>
@endsection