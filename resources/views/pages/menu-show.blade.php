@extends('layouts.base')

@section('title', $item->name)
@section('description', $item->description)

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

@section('body')
    @include('partials.site-navbar')

    <main>
        <section class="section">
            <div class="container">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('menu') }}">Menu</a></li>
                        <li class="breadcrumb-item active" aria-current="page">{{ $item->name }}</li>
                    </ol>
                </nav>

                <div class="row align-items-start g-4 g-lg-5 mt-2">
                    <div class="col-lg-6">
                        <img class="detail-media" src="{{ $menuImage($item->image, false) }}" alt="{{ $item->name }}">
                    </div>

                    <div class="col-lg-6">
                        <p class="eyebrow mb-2">{{ $category?->name ?? 'Menu' }}</p>
                        <h1 class="display-6 mb-3">{{ $item->name }}</h1>
                        <p class="text-soft mb-4">{{ $item->description }}</p>

                        <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                            <span class="detail-price">Rp {{ number_format($item->price, 0, ',', '.') }}</span>
                            <span class="badge-soft badge-soft--basil">
                                <i class="bi bi-check-circle"></i> Tersedia
                            </span>
                        </div>

                        <div class="d-flex flex-column flex-sm-row gap-2">
                            <a class="btn btn-brand btn-lg px-4" href="{{ route('cart') }}">Tambah ke pesanan</a>
                            <a class="btn btn-outline-ink btn-lg px-4" href="{{ route('menu') }}">Kembali ke menu</a>
                        </div>

                        <div class="info-note mt-4">
                            <i class="bi bi-info-circle"></i>
                            <p>
                                Harga belum termasuk pajak 10% dan service 5%.
                                Pesanan dari meja dikirim lewat QR dan dikonfirmasi kasir.
                            </p>
                        </div>
                    </div>
                </div>

                @if ($related->isNotEmpty())
                    <div class="mt-5 pt-4 border-top border-soft">
                        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
                            <div>
                                <p class="eyebrow mb-1">Menu lainnya</p>
                                <h2 class="h3 mb-0">Coba juga</h2>
                            </div>
                            <a class="link-arrow" href="{{ route('menu') }}">Semua menu <i class="bi bi-arrow-right"></i></a>
                        </div>

                        <div class="row g-4">
                            @foreach ($related as $other)
                                <div class="col-12 col-sm-6 col-lg-4">
                                    <a class="dish-card" href="{{ route('menu.show', $other->slug) }}">
                                        <div class="dish-media">
                                            <img src="{{ $menuImage($other->image) }}" alt="{{ $other->name }}"
                                                loading="lazy" decoding="async">
                                            @if ($other->category)
                                                <span class="dish-tag">{{ $other->category->name }}</span>
                                            @endif
                                        </div>
                                        <div class="dish-body">
                                            <div class="d-flex justify-content-between align-items-start gap-2">
                                                <h3 class="h6 mb-0 text-ink">{{ $other->name }}</h3>
                                                <span class="dish-price">Rp {{ number_format($other->price, 0, ',', '.') }}</span>
                                            </div>
                                            <p class="text-soft small mb-0">{{ $other->description }}</p>
                                        </div>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </main>

    @include('partials.site-footer')
@endsection
