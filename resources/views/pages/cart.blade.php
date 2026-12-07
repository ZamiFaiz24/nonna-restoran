@extends('layouts.base')

@section('title', 'Keranjang')

@php
    $menuImage = function (?string $path): string {
        if (! $path) {
            return asset('img/card-pizza-margherita.webp');
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_contains($path, '/')) {
            return asset('storage/'.preg_replace('#^public/#', '', $path));
        }

        return asset('img/thumb-'.$path);
    };
@endphp

@push('head')
    <style>
        .cart-list{display:flex;flex-direction:column;gap:.9rem}
        .cart-row{display:flex;align-items:center;gap:1rem;padding:1rem;background:#fff;border:1px solid rgba(28,25,23,.08);border-radius:.9rem}
        .cart-thumb{width:72px;height:72px;object-fit:cover;border-radius:.65rem;border:1px solid #E7E5E4;flex:0 0 auto}
        .cart-info{flex:1 1 auto;min-width:0}
        .cart-info h3{font-size:1rem;margin:0 0 .15rem}
        .cart-note{margin:0;color:#78716C;font-size:.85rem}
        .cart-price{color:#57534E;font-size:.9rem}
        .cart-qty{display:flex;align-items:center;gap:.4rem}
        .cart-qty input{width:64px;padding:.4rem .5rem;border:1px solid #D6D3D1;border-radius:.5rem;font:inherit;text-align:center}
        .cart-line{min-width:110px;text-align:right;font-weight:700}
        .cart-remove{padding:.4rem .6rem;border:0;border-radius:.5rem;background:#FEE2E2;color:#991B1B;font:inherit;font-size:.8rem;cursor:pointer}
        .cart-summary{padding:1.25rem;background:#fff;border:1px solid rgba(28,25,23,.08);border-radius:.9rem;position:sticky;top:1rem}
        .cart-summary h2{font-size:1.1rem;margin:0 0 1rem}
        .cart-summary dl{margin:0 0 1rem}
        .cart-summary-row{display:flex;justify-content:space-between;gap:1rem;padding:.35rem 0;font-size:.92rem;border-bottom:1px dashed #E7E5E4}
        .cart-summary-row:last-child{border-bottom:0;padding-top:.6rem;font-size:1.05rem;font-weight:700}
        .empty-state{padding:2rem;text-align:center;background:#fff;border:1px dashed #D6D3D1;border-radius:.9rem}
        @media (max-width: 575.98px) {
            .cart-row{flex-wrap:wrap}
            .cart-line{text-align:left}
        }
    </style>
@endpush

@section('body')
    @include('partials.site-navbar')

    <main>
        <section class="section">
            <div class="container">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('menu') }}">Menu</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Keranjang</li>
                    </ol>
                </nav>

                <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
                    <div>
                        <p class="eyebrow mb-1">Pesanan Anda</p>
                        <h1 class="mb-1">Keranjang</h1>
                        <p class="text-soft mb-0">Meja {{ $currentTable->number ?? '—' }}</p>
                    </div>
                    <a class="btn btn-outline-ink" href="{{ route('menu') }}">Tambah Menu</a>
                </div>

                <div class="row g-4">
                    <div class="col-lg-8">
                        @if ($items->isEmpty())
                            <div class="empty-state">
                                <i class="bi bi-bag fs-3 text-soft"></i>
                                <h2 class="h4 mt-3 mb-2">Keranjang masih kosong</h2>
                                <p class="text-soft mb-4">Tambahkan menu favoritmu untuk mulai memesan dari meja.</p>
                                <a class="btn btn-brand" href="{{ route('menu') }}">Lihat Menu</a>
                            </div>
                        @else
                            <div class="cart-list">
                                @foreach ($items as $item)
                                    <article class="cart-row">
                                        <img class="cart-thumb" src="{{ $menuImage($item['image']) }}"
                                            alt="{{ $item['name'] }}" loading="lazy" decoding="async">

                                        <div class="cart-info">
                                            <h3>{{ $item['name'] }}</h3>
                                            @if ($item['note'])
                                                <p class="cart-note">{{ $item['note'] }}</p>
                                            @endif
                                            <span class="cart-price">Rp {{ number_format($item['price'], 0, ',', '.') }}</span>
                                        </div>

                                        <form class="cart-qty" method="POST"
                                            action="{{ route('cart.update', ['menu' => $item['slug']]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="number" name="qty" value="{{ $item['qty'] }}" min="1"
                                                aria-label="Jumlah {{ $item['name'] }}">
                                            <button type="submit" class="btn btn-outline-ink btn-sm">Update</button>
                                        </form>

                                        <div class="cart-line">Rp {{ number_format($item['line_total'], 0, ',', '.') }}</div>

                                        <form method="POST"
                                            action="{{ route('cart.remove', ['menu' => $item['slug']]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="cart-remove"
                                                aria-label="Hapus {{ $item['name'] }}">Hapus</button>
                                        </form>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="col-lg-4">
                        <aside class="cart-summary">
                            <h2>Ringkasan Biaya</h2>

                            <dl>
                                <div class="cart-summary-row">
                                    <dt class="fw-normal">Subtotal</dt>
                                    <dd class="mb-0">Rp {{ number_format($subtotal, 0, ',', '.') }}</dd>
                                </div>
                                <div class="cart-summary-row">
                                    <dt class="fw-normal">Pajak 10%</dt>
                                    <dd class="mb-0">Rp {{ number_format($tax, 0, ',', '.') }}</dd>
                                </div>
                                <div class="cart-summary-row">
                                    <dt class="fw-normal">Service 5%</dt>
                                    <dd class="mb-0">Rp {{ number_format($service, 0, ',', '.') }}</dd>
                                </div>
                                <div class="cart-summary-row">
                                    <dt>Total</dt>
                                    <dd class="mb-0">Rp {{ number_format($total, 0, ',', '.') }}</dd>
                                </div>
                            </dl>

                            @if ($items->isEmpty())
                                <span class="btn btn-brand w-100 disabled" aria-disabled="true">Lanjut ke Checkout</span>
                            @else
                                <a class="btn btn-brand w-100" href="{{ route('checkout') }}">Lanjut ke Checkout</a>
                            @endif
                        </aside>
                    </div>
                </div>
            </div>
        </section>
    </main>

    @include('partials.site-footer')
@endsection
