@extends('layouts.base')

@section('title', 'Portal Staf')
@section('description', 'Portal staf untuk kasir, dapur, dan admin restoran.')
@section('body-class', 'page-auth')

@section('body')
    <main class="auth-shell">
        <div class="row g-0 w-100">
            {{-- Brand panel --}}
            <aside class="col-lg-6 d-none d-lg-flex auth-aside">
                <img class="auth-aside-bg" src="{{ asset('img/interior-modern.webp') }}" alt="" width="1200"
                    height="800" fetchpriority="high" decoding="async">

                <a class="auth-brand" href="{{ route('home') }}">
                    <img class="auth-brand__logo" src="{{ asset('img/logo/nonna-trattoria-logo-white-sm.png') }}"
                        alt="Nonna Trattoria" width="480" height="192" decoding="async"
                        style="display:block;width:240px;max-width:100%;height:auto;">
                </a>

                <div class="auth-aside-body">
                    <p class="eyebrow mb-2">Portal staf</p>
                    <h1 class="auth-title">Ruang kerja tim,<br>di satu tempat.</h1>
                    <p class="auth-lead">
                        Dari konfirmasi pesanan sampai antrean dapur — semua berjalan di sini.
                    </p>

                    <ul class="auth-roles">
                        <li>
                            <span class="auth-role-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span>
                            <span>
                                <strong>Kasir</strong>
                                <small>Konfirmasi pesanan &amp; pembayaran</small>
                            </span>
                        </li>
                        <li>
                            <span class="auth-role-icon"><i class="bi bi-fire" aria-hidden="true"></i></span>
                            <span>
                                <strong>Dapur</strong>
                                <small>Antrean pesanan real-time</small>
                            </span>
                        </li>
                        <li>
                            <span class="auth-role-icon"><i class="bi bi-grid-1x2" aria-hidden="true"></i></span>
                            <span>
                                <strong>Admin</strong>
                                <small>Menu, meja, dan laporan</small>
                            </span>
                        </li>
                    </ul>
                </div>

                <p class="auth-aside-foot mb-0">
                    Senopati, Jakarta Selatan <span aria-hidden="true">·</span> Buka 11.00–22.00
                </p>
            </aside>

            {{-- Form panel --}}
            <div class="col-lg-6 auth-main">
                <div class="auth-topbar">
                    <a class="auth-mobile-brand d-lg-none" href="{{ route('home') }}">
                        <img class="brand-mark" src="{{ asset('img/logo/nonna-trattoria-mark-sm.png') }}" alt=""
                            width="44" height="44" decoding="async"
                            style="display:block;width:44px;height:44px;object-fit:contain;border-radius:0;background:transparent;flex:0 0 auto;">
                        <span class="brand-text">
                            <span class="brand-name">Nonna</span>
                            <span class="brand-sub">Trattoria</span>
                        </span>
                    </a>
                    <a class="auth-back ms-auto" href="{{ route('home') }}">
                        Kembali ke situs <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="auth-card-wrap">
                    <div class="card-soft auth-card">
                        <div class="card-body p-4 p-sm-5">
                            <span class="badge-soft badge-soft--brand mb-3">
                                <i class="bi bi-shield-lock" aria-hidden="true"></i> Khusus staf
                            </span>

                            <h2 class="h3 mb-2">Masuk ke portal</h2>
                            <p class="text-soft mb-4">Gunakan akun staf yang diberikan admin restoran.</p>

                            @if (session('status'))
                                <div class="alert alert-success" role="status">
                                    {{ session('status') }}
                                </div>
                            @endif

                            @if ($errors->any())
                                <div class="alert alert-danger" role="alert">
                                    {{ $errors->first() }}
                                </div>
                            @endif

                            <form class="row g-3" method="POST" action="{{ route('login') }}">
                                @csrf

                                <div class="col-12">
                                    <label class="form-label" for="login-email">Email</label>
                                    <input class="form-control @error('email') is-invalid @enderror" id="login-email"
                                        name="email" type="email" value="{{ old('email') }}"
                                        autocomplete="username" placeholder="nama@restoran.id" required autofocus>
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12">
                                    <label class="form-label" for="login-password">Kata sandi</label>
                                    <input class="form-control @error('password') is-invalid @enderror" id="login-password"
                                        name="password" type="password" autocomplete="current-password"
                                        placeholder="Masukkan kata sandi" required>
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" id="login-remember" name="remember"
                                            type="checkbox" @checked(old('remember', true))>
                                        <label class="form-check-label small" for="login-remember">Ingat saya</label>
                                    </div>
                                    <div class="d-flex flex-wrap gap-3">
                                        @if (Route::has('password.request'))
                                            <a class="small" href="{{ route('password.request') }}">Lupa kata sandi?</a>
                                        @endif
                                        <a class="small" href="{{ route('contact') }}">Butuh bantuan?</a>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <button class="btn btn-brand w-100 py-2" type="submit">Masuk</button>
                                </div>
                            </form>

                            <div class="auth-alt">
                                <p class="small text-soft mb-2">Tamu tidak perlu login.</p>
                                <a class="btn btn-outline-ink w-100" href="{{ route('menu') }}">
                                    <i class="bi bi-qr-code-scan me-1" aria-hidden="true"></i>Pesan dari meja
                                </a>
                            </div>
                        </div>
                    </div>

                    <p class="auth-note mb-0">
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                        Akun staf dikelola oleh admin restoran.
                    </p>
                </div>

                <p class="auth-foot mb-0">
                    &copy; {{ date('Y') }} {{ config('app.name', 'Nonna Trattoria') }}
                </p>
            </div>
        </div>
    </main>
@endsection
