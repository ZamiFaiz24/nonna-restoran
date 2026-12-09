@extends('layouts.base')

@section('title', 'Checkout')

@push('head')
    <style>
        .checkout-grid{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(0,.8fr);gap:1.25rem;align-items:start}
        .checkout-panel{background:#fff;border:1px solid rgba(28,25,23,.08);border-radius:.9rem;padding:1.25rem}
        .checkout-panel h2{font-size:1.05rem;margin:0 0 1rem}
        .checkout-form{display:grid;gap:1rem}
        .field label{display:block;margin-bottom:.35rem;font-size:.85rem;font-weight:600}
        .field input[type="text"],.field textarea{width:100%;padding:.55rem .7rem;border:1px solid #D6D3D1;border-radius:.5rem;background:#fff;color:var(--ink);font:inherit;font-size:.9rem}
        .field textarea{min-height:90px;resize:vertical}
        .field input[readonly]{background:#F5F1EA;color:#57534E}
        .field-error{display:block;margin-top:.25rem;color:#B91C1C;font-size:.8rem}
        .checkout-items{display:flex;flex-direction:column;gap:.75rem;margin-bottom:1rem}
        .checkout-item{display:flex;justify-content:space-between;gap:1rem;padding-bottom:.75rem;border-bottom:1px dashed #E7E5E4;font-size:.9rem}
        .checkout-item:last-child{border-bottom:0;padding-bottom:0}
        .checkout-item strong{display:block}
        .checkout-item small{color:#78716C}
        .summary-row{display:flex;justify-content:space-between;gap:1rem;padding:.35rem 0;font-size:.92rem;border-bottom:1px dashed #E7E5E4}
        .summary-row:last-child{border-bottom:0;padding-top:.6rem;font-size:1.05rem;font-weight:700}
        .btn-block{display:block;width:100%;text-align:center}
        @media (max-width: 991.98px) {
            .checkout-grid{grid-template-columns:1fr}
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
                        <li class="breadcrumb-item"><a href="{{ route('cart') }}">Keranjang</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Checkout</li>
                    </ol>
                </nav>

                <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
                    <div>
                        <p class="eyebrow mb-1">Konfirmasi Pesanan</p>
                        <h1 class="mb-1">Checkout</h1>
                        <p class="text-soft mb-0">Meja {{ $currentTable->number ?? '—' }}</p>
                    </div>
                    <a class="btn btn-outline-ink" href="{{ route('cart') }}">Kembali ke Keranjang</a>
                </div>

                @if ($errors->any())
                    <div class="alert alert--error mb-4" role="alert">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="checkout-grid">
                    <form class="checkout-panel checkout-form" method="POST" action="{{ route('checkout.store') }}">
                        @csrf

                        <h2>Data Pesanan</h2>

                        <div class="field">
                            <label for="customer_name">Nama <span class="text-soft">(opsional)</span></label>
                            <input id="customer_name" type="text" name="customer_name"
                                value="{{ old('customer_name') }}" maxlength="100" autocomplete="name">
                            @error('customer_name')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="notes">Catatan <span class="text-soft">(opsional)</span></label>
                            <textarea id="notes" name="notes" maxlength="500"
                                placeholder="Contoh: tanpa bawang, pedas sedang...">{{ old('notes') }}</textarea>
                            @error('notes')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="table">Meja</label>
                            <input id="table" type="text" value="Meja {{ $currentTable->number ?? '—' }}" readonly>
                        </div>

                        <button type="submit" class="btn btn-brand btn-block">Kirim Pesanan</button>
                    </form>

                    <aside class="checkout-panel">
                        <h2>Ringkasan Pesanan</h2>

                        <div class="checkout-items">
                            @foreach ($items as $item)
                                <div class="checkout-item">
                                    <div>
                                        <strong>{{ $item['name'] }}</strong>
                                        <small>{{ $item['qty'] }} &times; Rp {{ number_format($item['price'], 0, ',', '.') }}</small>
                                        @if ($item['note'])
                                            <small class="d-block">{{ $item['note'] }}</small>
                                        @endif
                                    </div>
                                    <span>Rp {{ number_format($item['line_total'], 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>

                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="summary-row">
                            <span>Pajak 10%</span>
                            <span>Rp {{ number_format($tax, 0, ',', '.') }}</span>
                        </div>
                        <div class="summary-row">
                            <span>Service 5%</span>
                            <span>Rp {{ number_format($service, 0, ',', '.') }}</span>
                        </div>
                        <div class="summary-row">
                            <strong>Total</strong>
                            <strong>Rp {{ number_format($total, 0, ',', '.') }}</strong>
                        </div>

                        <p class="text-soft small mt-3 mb-0">
                            Pembayaran dilakukan di kasir setelah pesanan dikonfirmasi.
                        </p>
                    </aside>
                </div>
            </div>
        </section>
    </main>

    @include('partials.site-footer')
@endsection
