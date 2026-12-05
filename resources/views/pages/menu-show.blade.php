@extends('layouts.base')

@section('title', $item['name'])
@section('description', $item['description'])

@section('body')
    @include('partials.site-navbar')

    <main>
        <section class="section">
            <div class="container">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('menu') }}">Menu</a></li>
                        <li class="breadcrumb-item active" aria-current="page">{{ $item['name'] }}</li>
                    </ol>
                </nav>

                <div class="row align-items-start g-4 g-lg-5 mt-2">
                    <div class="col-lg-6">
                        <img class="detail-media" src="{{ asset('img/' . $item['image']) }}" alt="{{ $item['name'] }}">
                    </div>

                    <div class="col-lg-6">
                        <p class="eyebrow mb-2">{{ $category['label'] }}</p>
                        <h1 class="display-6 mb-3">{{ $item['name'] }}</h1>
                        <p class="text-soft mb-4">{{ $item['detail'] }}</p>

                        <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                            <span class="detail-price">Rp {{ number_format($item['price'], 0, ',', '.') }}</span>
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
                                    @include('partials.dish-card', ['item' => $other])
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
