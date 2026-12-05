@extends('layouts.base')

@section('title', 'Checkout')
@section('description', 'Konfirmasi pesanan dan pilih metode pembayaran di kasir.')

@section('body')
    @include('partials.site-navbar')

    <main>
        @include('partials.page-head', [
            'eyebrow' => 'Checkout',
            'title' => 'Konfirmasi pesanan.',
            'lead' => 'Pesanan akan diterima kasir dan dapur. Pembayaran dilakukan setelah pesanan selesai.',
            'crumbs' => ['Keranjang' => route('cart'), 'Checkout' => null],
            'meta' => '<span><i class="bi bi-shop me-1"></i>' . $order['table'] . '</span>
                <span><i class="bi bi-bag me-1"></i>' . $order['item_count'] . ' item</span>
                <span><i class="bi bi-cash-coin me-1"></i>Rp ' . number_format($order['total'], 0, ',', '.') . '</span>',
        ])

        <section class="section pt-0">
            <div class="container">
                <div class="row g-4 g-lg-5">
                    <div class="col-lg-7">
                        <div class="card-soft">
                            <div class="card-body p-4 p-lg-5">
                                <h2 class="h5 mb-3">Detail pemesan</h2>

                                <form class="row g-3" data-demo-form novalidate>
                                    <div class="col-md-6">
                                        <label class="form-label" for="checkout-name">Nama</label>
                                        <input class="form-control" id="checkout-name" name="name" type="text"
                                            autocomplete="name" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="checkout-phone">No. WhatsApp</label>
                                        <input class="form-control" id="checkout-phone" name="phone" type="tel"
                                            autocomplete="tel" placeholder="0812-3456-7890" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="checkout-table">Meja</label>
                                        <input class="form-control" id="checkout-table" type="text"
                                            value="{{ $order['table'] }}" readonly>
                                        <p class="form-text mb-0">Terisi otomatis dari QR di meja.</p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="checkout-time">Waktu kirim</label>
                                        <select class="form-select" id="checkout-time" name="time" required>
                                            <option value="now" selected>Sekarang</option>
                                            <option value="15">15 menit lagi</option>
                                            <option value="30">30 menit lagi</option>
                                        </select>
                                    </div>

                                    <div class="col-12">
                                        <span class="form-label d-block">Metode pembayaran</span>
                                        <label class="payment-option mb-2">
                                            <input class="form-check-input mt-1" type="radio" name="payment"
                                                value="cashier" checked>
                                            <span>
                                                <strong>Bayar di kasir</strong>
                                                <span class="d-block text-soft small">
                                                    Tunai atau kartu debit/kredit setelah pesanan selesai.
                                                </span>
                                            </span>
                                        </label>
                                        <label class="payment-option is-disabled">
                                            <input class="form-check-input mt-1" type="radio" name="payment"
                                                value="online" disabled>
                                            <span>
                                                <strong>Bayar online
                                                    <span class="badge-soft badge-soft--gold ms-1">Segera</span>
                                                </strong>
                                                <span class="d-block text-soft small">
                                                    QRIS dan kartu via payment gateway (Phase 2).
                                                </span>
                                            </span>
                                        </label>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label" for="checkout-notes">Catatan pesanan
                                            <span class="text-soft fw-normal">(opsional)</span></label>
                                        <textarea class="form-control" id="checkout-notes" name="notes" rows="3"
                                            placeholder="Alergi, permintaan khusus, atau catatan untuk dapur"></textarea>
                                    </div>

                                    <div class="col-12">
                                        <button class="btn btn-brand w-100 py-2" type="submit">
                                            Kirim pesanan ke kasir
                                        </button>
                                    </div>

                                    <div class="col-12" data-form-success hidden>
                                        <div class="alert alert-success mb-0" role="status">
                                            Pesanan dikirim ke kasir.
                                            <a class="alert-link" href="{{ route('status') }}">Lihat status pesanan</a>.
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <aside class="summary-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h2 class="h5 mb-0">Pesananmu</h2>
                                <a class="small text-soft" href="{{ route('cart') }}">Ubah</a>
                            </div>

                            <ul class="summary-list">
                                @foreach ($order['items'] as $item)
                                    <li>
                                        <span class="text-soft">{{ $item['name'] }} × {{ $item['qty'] }}</span>
                                        <span>Rp {{ number_format($item['line_total'], 0, ',', '.') }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <hr class="my-3 border-soft">

                            <ul class="summary-list">
                                <li>
                                    <span class="text-soft">Subtotal</span>
                                    <span>Rp {{ number_format($order['subtotal'], 0, ',', '.') }}</span>
                                </li>
                                <li>
                                    <span class="text-soft">Pajak 10%</span>
                                    <span>Rp {{ number_format($order['tax'], 0, ',', '.') }}</span>
                                </li>
                                <li>
                                    <span class="text-soft">Service 5%</span>
                                    <span>Rp {{ number_format($order['service'], 0, ',', '.') }}</span>
                                </li>
                            </ul>

                            <div class="summary-total d-flex justify-content-between">
                                <span>Total</span>
                                <span>Rp {{ number_format($order['total'], 0, ',', '.') }}</span>
                            </div>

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
