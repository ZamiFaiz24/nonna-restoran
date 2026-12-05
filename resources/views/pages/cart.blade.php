@extends('layouts.base')

@section('title', 'Keranjang')
@section('description', 'Keranjang pesanan untuk sesi makan di meja.')

@section('body')
    @include('partials.site-navbar')

    <main>
        @include('partials.page-head', [
            'eyebrow' => 'Keranjang',
            'title' => 'Pesananmu.',
            'lead' => 'Periksa pesanan sebelum dikirim ke kasir. Jumlah bisa diubah langsung di sini.',
            'crumbs' => ['Keranjang' => null],
            'meta' => '<span><i class="bi bi-shop me-1"></i>' . $order['table'] . '</span>
                <span><i class="bi bi-bag me-1"></i><span data-item-count>' . $order['item_count'] . '</span> item</span>',
        ])

        <section class="section pt-0">
            <div class="container">
                <div class="row g-4 g-lg-5">
                    <div class="col-lg-8" data-cart-list-col>
                        <div class="card-soft">
                            <div class="card-body">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <h2 class="h5 mb-0">Item pesanan</h2>
                                    <a class="link-arrow" href="{{ route('menu') }}">
                                        Tambah menu <i class="bi bi-plus-lg"></i>
                                    </a>
                                </div>

                                <div data-cart>
                                    @foreach ($order['items'] as $item)
                                        <div class="cart-row" data-cart-row data-price="{{ $item['price'] }}">
                                            <img src="{{ asset('img/thumb-' . $item['image']) }}" alt="{{ $item['name'] }}"
                                                loading="lazy">
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between gap-2">
                                                    <div>
                                                        <h3 class="h6 mb-1">{{ $item['name'] }}</h3>
                                                        <p class="text-soft small mb-1">
                                                            Rp {{ number_format($item['price'], 0, ',', '.') }} / porsi
                                                        </p>
                                                        @if ($item['note'])
                                                            <p class="cart-note mb-0">
                                                                <i class="bi bi-chat-left-text me-1"></i>{{ $item['note'] }}
                                                            </p>
                                                        @endif
                                                    </div>
                                                    <button type="button" class="cart-remove" data-cart-remove
                                                        aria-label="Hapus {{ $item['name'] }}">
                                                        <i class="bi bi-trash3"></i>
                                                    </button>
                                                </div>

                                                <div class="d-flex justify-content-between align-items-center mt-2">
                                                    <div class="cart-qty">
                                                        <button type="button" data-qty-btn="-1"
                                                            aria-label="Kurangi jumlah {{ $item['name'] }}">&minus;</button>
                                                        <input type="number" value="{{ $item['qty'] }}" min="1"
                                                            max="99" data-qty
                                                            aria-label="Jumlah {{ $item['name'] }}">
                                                        <button type="button" data-qty-btn="1"
                                                            aria-label="Tambah jumlah {{ $item['name'] }}">+</button>
                                                    </div>
                                                    <strong class="cart-line-total" data-line-total>
                                                        Rp {{ number_format($item['line_total'], 0, ',', '.') }}
                                                    </strong>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach

                                    <div class="cart-empty text-center py-5" data-cart-empty hidden>
                                        <i class="bi bi-bag display-5 text-soft"></i>
                                        <p class="mt-2 mb-3">Keranjangmu kosong.</p>
                                        <a class="btn btn-brand" href="{{ route('menu') }}">Lihat menu</a>
                                    </div>
                                </div>

                                <p class="form-text mt-3 mb-0">
                                    <i class="bi bi-info-circle me-1"></i>Pesanan dikirim ke kasir setelah kamu
                                    konfirmasi di halaman checkout.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4" data-cart-summary-col>
                        <aside class="summary-card" data-cart-summary>
                            <h2 class="h5 mb-3">Ringkasan</h2>
                            <ul class="summary-list">
                                <li>
                                    <span class="text-soft">Subtotal (<span data-item-count>{{ $order['item_count'] }}</span> item)</span>
                                    <span data-subtotal>Rp {{ number_format($order['subtotal'], 0, ',', '.') }}</span>
                                </li>
                                <li>
                                    <span class="text-soft">Pajak 10%</span>
                                    <span data-tax>Rp {{ number_format($order['tax'], 0, ',', '.') }}</span>
                                </li>
                                <li>
                                    <span class="text-soft">Service 5%</span>
                                    <span data-service>Rp {{ number_format($order['service'], 0, ',', '.') }}</span>
                                </li>
                            </ul>

                            <div class="summary-total d-flex justify-content-between" aria-live="polite">
                                <span>Total</span>
                                <span data-total>Rp {{ number_format($order['total'], 0, ',', '.') }}</span>
                            </div>

                            <a class="btn btn-brand w-100 py-2 mt-3" href="{{ route('checkout') }}">
                                Lanjut ke checkout
                            </a>
                            <a class="btn btn-outline-ink w-100 py-2 mt-2" href="{{ route('menu') }}">Tambah menu</a>

                            <p class="form-text mt-3 mb-0">
                                <i class="bi bi-info-circle me-1"></i>Total sudah termasuk pajak 10% dan service 5%.
                            </p>
                        </aside>
                    </div>
                </div>
            </div>
        </section>
    </main>

    @include('partials.site-footer')
@endsection
