@extends('layouts.base')

@section('title', 'Trattoria Italia Modern')
@section('body-class', 'page-home')

@php
    $menuImage = function (?string $path, bool $card = true): string {
        if (! $path) {
            return asset($card ? 'img/card-pizza-margherita.webp' : 'img/pizza-margherita.webp');
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_contains($path, '/')) {
            return asset('storage/'.preg_replace('#^public/#', '', $path));
        }

        return asset(($card ? 'img/card-' : 'img/').$path);
    };
@endphp

@push('head')
    <link rel="preload" as="image" href="{{ asset('img/pizza-margherita.webp') }}" type="image/webp"
        fetchpriority="high">
@endpush

@section('body')
    @include('partials.site-navbar')

    <main>
        {{-- Hero --}}
        <section class="hero">
            <div class="container">
                <div class="row align-items-center g-4 g-lg-5">
                    <div class="col-lg-6">
                        <p class="eyebrow mb-2">Benvenuti a tavola</p>
                        <h1 class="hero-title">Pasta, pizza &amp; <em>cerita</em><br>di meja.</h1>
                        <p class="hero-lead">
                            Trattoria kecil di Senopati dengan pasta buatan rumah, pizza dari oven batu,
                            dan bahan yang dibeli segar setiap pagi.
                        </p>

                        <div class="d-flex flex-column flex-sm-row gap-2 mt-4">
                            <a class="btn btn-brand btn-lg px-4" href="{{ route('menu') }}">
                                Lihat menu <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                            <a class="btn btn-outline-ink btn-lg px-4" href="{{ route('booking') }}">Booking meja</a>
                        </div>

                        <div class="hero-meta">
                            <span class="hero-rating">
                                <span class="stars" aria-hidden="true">★★★★★</span>
                                <span>4,9 · 1.200+ tamu</span>
                            </span>
                            <span class="hero-dot" aria-hidden="true"></span>
                            <span><i class="bi bi-clock me-1"></i>Buka hari ini · 11.00–22.00</span>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="hero-media">
                            <img class="hero-media-main" src="{{ asset('img/pizza-margherita.webp') }}"
                                alt="Pizza Margherita dengan basil segar" width="1200" height="801" fetchpriority="high"
                                decoding="async">

                            <div class="hero-media-card">
                                <img src="{{ asset('img/thumb-pasta-carbonara.webp') }}" alt="Spaghetti Carbonara"
                                    width="64" height="64" loading="lazy" decoding="async">
                                <div>
                                    <span class="hero-media-label">Favorit tamu</span>
                                    <strong>Spaghetti Carbonara</strong>
                                    <span class="text-soft small">Rp 85.000</span>
                                </div>
                            </div>

                            <div class="hero-badge">
                                <i class="bi bi-fire" aria-hidden="true"></i>
                                <span><strong>Oven batu</strong><br><small>dipanggang 400°C</small></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Keunggulan --}}
        <section class="pb-5">
            <div class="container">
                <div class="row g-3">
                    <div class="col-6 col-lg-3">
                        <div class="feature">
                            <span class="feature-icon"><i class="bi bi-egg-fried" aria-hidden="true"></i></span>
                            <div>
                                <strong>Pasta buatan rumah</strong>
                                <p>Digulung segar setiap pagi.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="feature">
                            <span class="feature-icon"><i class="bi bi-fire" aria-hidden="true"></i></span>
                            <div>
                                <strong>Oven batu</strong>
                                <p>Pizza dipanggang 400°C.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="feature">
                            <span class="feature-icon"><i class="bi bi-basket" aria-hidden="true"></i></span>
                            <div>
                                <strong>Bahan harian</strong>
                                <p>Dibeli dari pasar setiap pagi.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="feature">
                            <span class="feature-icon"><i class="bi bi-qr-code-scan" aria-hidden="true"></i></span>
                            <div>
                                <strong>Pesan dari meja</strong>
                                <p>Scan QR, tanpa antre.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Menu favorit --}}
        <section class="section">
            <div class="container">
                <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
                    <div>
                        <p class="eyebrow mb-1">Dari dapur</p>
                        <h2 class="h1 mb-0">Yang paling sering dipesan</h2>
                    </div>
                    <a class="link-arrow" href="{{ route('menu') }}">
                        Lihat semua menu <i class="bi bi-arrow-right"></i>
                    </a>
                </div>

                <div class="row g-4">
                    @forelse ($featured as $item)
                        <div class="col-12 col-sm-6 col-lg-3">
                            <a class="dish-card" href="{{ route('menu.show', $item->slug) }}">
                                <div class="dish-media">
                                    <img src="{{ $menuImage($item->image) }}" alt="{{ $item->name }}"
                                        loading="lazy" decoding="async">
                                    @if ($item->category)
                                        <span class="dish-tag">{{ $item->category->name }}</span>
                                    @endif
                                </div>
                                <div class="dish-body">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <h3 class="h6 mb-0 text-ink">{{ $item->name }}</h3>
                                        <span class="dish-price">Rp {{ number_format($item->price, 0, ',', '.') }}</span>
                                    </div>
                                    <p class="text-soft small mb-0">{{ $item->description }}</p>
                                </div>
                            </a>
                        </div>
                    @empty
                        <div class="col-12">
                            <p class="text-soft">Belum ada menu unggulan.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- Cerita --}}
        <section class="section section--surface">
            <div class="container">
                <div class="row align-items-center g-4 g-lg-5">
                    <div class="col-lg-6">
                        <div class="story-media">
                            <img class="story-media-main" src="{{ asset('img/card-about-1.webp') }}"
                                alt="Suasana ruang makan trattoria" loading="lazy" decoding="async">
                            <img class="story-media-inset" src="{{ asset('img/card-pasta-arrabbiata.webp') }}"
                                alt="Penne all'Arrabbiata" loading="lazy" decoding="async">
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <p class="eyebrow mb-2">Cerita kami</p>
                        <h2 class="display-6 mb-3">Resep keluarga, bahan dari pasar pagi ini.</h2>
                        <p class="text-soft">
                            Kami membuka pintu pada 2019 dengan satu oven batu dan resep nonna yang ditulis
                            di buku catatan. Hingga kini, pasta tetap digulung tangan setiap pagi.
                        </p>
                        <p class="text-soft">
                            Menu kami sederhana: antipasti untuk dibagi, pasta dan pizza dari dapur terbuka,
                            lalu dolci yang dibuat dalam porsi kecil agar selalu segar.
                        </p>

                        <div class="row g-3 mt-4">
                            <div class="col-4">
                                <div class="stat">
                                    <span class="stat-value">2019</span>
                                    <span class="stat-label">Berdiri sejak</span>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="stat">
                                    <span class="stat-value">24</span>
                                    <span class="stat-label">Menu di dapur</span>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="stat">
                                    <span class="stat-value">4,9</span>
                                    <span class="stat-label">Rating tamu</span>
                                </div>
                            </div>
                        </div>

                        <a class="link-arrow mt-4 d-inline-flex" href="{{ route('about') }}">
                            Kenali kami <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        {{-- Pesan dari meja --}}
        <section class="section section--ink">
            <div class="container">
                <div class="row align-items-center g-4 g-lg-5">
                    <div class="col-lg-6">
                        <p class="eyebrow mb-2">Pesan dari meja</p>
                        <h2 class="display-6 text-white mb-3">Tidak perlu menunggu pelayan.</h2>
                        <p class="text-white-50 mb-4" style="max-width: 30rem;">
                            Scan QR di meja, pilih menu, dan kirim pesanan. Kasir dan dapur langsung menerima —
                            kamu bisa memantau statusnya dari HP.
                        </p>

                        <ol class="qr-steps">
                            <li>
                                <span class="step-num">01</span>
                                <div>
                                    <strong>Scan QR di meja</strong>
                                    <p>Setiap meja punya kode sendiri. Tidak perlu install aplikasi.</p>
                                </div>
                            </li>
                            <li>
                                <span class="step-num">02</span>
                                <div>
                                    <strong>Pilih &amp; kirim pesanan</strong>
                                    <p>Tambahkan catatan, lalu kirim. Pesanan masuk ke kasir dan dapur.</p>
                                </div>
                            </li>
                            <li>
                                <span class="step-num">03</span>
                                <div>
                                    <strong>Bayar di kasir</strong>
                                    <p>Setelah pesanan dikonfirmasi, bayar tunai atau kartu di kasir.</p>
                                </div>
                            </li>
                        </ol>

                        <a class="btn btn-gold mt-4" href="{{ route('menu') }}">
                            Coba alur pesan <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>

                    <div class="col-lg-6">
                        <div class="phone-wrap">
                            <div class="phone" aria-hidden="true">
                                <div class="phone-top">
                                    <span>Meja 05</span>
                                    <i class="bi bi-bag"></i>
                                </div>
                                <div class="phone-body">
                                    <p class="phone-eyebrow">Menu favorit</p>

                                    <div class="phone-card">
                                        <img src="{{ asset('img/thumb-pizza-margherita.webp') }}" alt="" width="52" height="52"
                                            loading="lazy" decoding="async">
                                        <div>
                                            <strong>Pizza Margherita</strong>
                                            <span>Rp 85.000</span>
                                        </div>
                                        <span class="phone-add">+</span>
                                    </div>
                                    <div class="phone-card">
                                        <img src="{{ asset('img/thumb-pasta-carbonara.webp') }}" alt="" width="52" height="52"
                                            loading="lazy" decoding="async">
                                        <div>
                                            <strong>Spaghetti Carbonara</strong>
                                            <span>Rp 85.000</span>
                                        </div>
                                        <span class="phone-add">+</span>
                                    </div>
                                    <div class="phone-card">
                                        <img src="{{ asset('img/thumb-tiramisu.webp') }}" alt="" width="52" height="52"
                                            loading="lazy" decoding="async">
                                        <div>
                                            <strong>Tiramisu</strong>
                                            <span>Rp 45.000</span>
                                        </div>
                                        <span class="phone-add">+</span>
                                    </div>
                                    <div class="phone-card">
                                        <img src="{{ asset('img/thumb-bruschetta.webp') }}" alt="" width="52" height="52"
                                            loading="lazy" decoding="async">
                                        <div>
                                            <strong>Bruschetta Pomodoro</strong>
                                            <span>Rp 45.000</span>
                                        </div>
                                        <span class="phone-add">+</span>
                                    </div>
                                </div>
                                <div class="phone-bar">
                                    <span>4 item · Rp 260.000</span>
                                    <span class="phone-cta">Lihat keranjang</span>
                                </div>
                            </div>

                            <div class="qr-float" aria-hidden="true">
                                <i class="bi bi-qr-code"></i>
                                <span>Scan meja 05</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Testimoni --}}
        <section class="section">
            <div class="container">
                <div class="text-center mb-4">
                    <p class="eyebrow mb-1">Kata tamu</p>
                    <h2 class="h1 mb-0">Mereka datang lagi.</h2>
                </div>

                <div class="row g-4">
                    @foreach ($quotes as $quote)
                        <div class="col-md-4">
                            @include('partials.quote-card', ['quote' => $quote])
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Booking CTA --}}
        <section class="cta-band">
            <div class="container">
                <div class="cta-inner">
                    <div>
                        <p class="eyebrow text-white mb-2">Reservasi</p>
                        <h2 class="display-6 mb-1">Meja terbaik cepat penuh.</h2>
                        <p class="mb-0">Booking untuk 2–20 orang. Kasir akan mengonfirmasi via WhatsApp.</p>
                    </div>
                    <a class="btn btn-light btn-lg px-4" href="{{ route('booking') }}">Booking sekarang</a>
                </div>
            </div>
        </section>
    </main>

    @include('partials.site-footer')
@endsection
