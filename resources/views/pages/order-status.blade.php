@extends('layouts.base')

@section('title', 'Status Pesanan '.$order->number)

@php
    $statusLabel = [
        'pending' => 'Menunggu',
        'confirmed' => 'Dikonfirmasi',
        'preparing' => 'Diproses',
        'ready' => 'Siap',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ][$order->status] ?? ucfirst($order->status);

    $statusClass = match ($order->status) {
        'pending' => 'badge--warn',
        'confirmed', 'preparing' => 'badge--info',
        'ready', 'completed' => 'badge--success',
        'cancelled' => 'badge--danger',
        default => 'badge--info',
    };

    $paymentLabel = match ($order->payment_status) {
        'paid' => 'Lunas',
        'refunded' => 'Dikembalikan',
        default => 'Belum Dibayar',
    };

    $paymentClass = $order->payment_status === 'paid' ? 'badge--success' : 'badge--warn';
@endphp

@push('head')
    <style>
        .order-panel{background:#fff;border:1px solid rgba(28,25,23,.08);border-radius:.9rem;padding:1.25rem}
        .order-panel h2{font-size:1.05rem;margin:0 0 1rem}
        .order-meta{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1rem;margin-bottom:1.5rem}
        .order-meta dt{font-size:.75rem;text-transform:uppercase;letter-spacing:.06em;color:#78716C;margin-bottom:.2rem}
        .order-meta dd{margin:0;font-weight:600}
        .badge{display:inline-block;padding:.25rem .6rem;border-radius:999px;font-size:.75rem;font-weight:700}
        .badge--warn{background:#FEF3C7;color:#92400E}
        .badge--info{background:#DBEAFE;color:#1E40AF}
        .badge--success{background:#DCFCE7;color:#166534}
        .badge--danger{background:#FEE2E2;color:#991B1B}
        .order-items{display:flex;flex-direction:column;gap:.75rem;margin-bottom:1rem}
        .order-item{display:flex;justify-content:space-between;gap:1rem;padding-bottom:.75rem;border-bottom:1px dashed #E7E5E4;font-size:.9rem}
        .order-item:last-child{border-bottom:0;padding-bottom:0}
        .order-item strong{display:block}
        .order-item small{color:#78716C}
        .summary-row{display:flex;justify-content:space-between;gap:1rem;padding:.35rem 0;font-size:.92rem;border-bottom:1px dashed #E7E5E4}
        .summary-row:last-child{border-bottom:0;padding-top:.6rem;font-size:1.05rem;font-weight:700}
        .order-actions{display:flex;flex-wrap:wrap;gap:.6rem;margin-top:1.5rem}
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
                        <li class="breadcrumb-item active" aria-current="page">Status Pesanan</li>
                    </ol>
                </nav>

                <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
                    <div>
                        <p class="eyebrow mb-1">Terima kasih</p>
                        <h1 class="mb-1">Pesanan {{ $order->number }}</h1>
                        <p class="text-soft mb-0">Pantau status pesanan meja Anda di halaman ini.</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
                        <span class="badge {{ $paymentClass }}">{{ $paymentLabel }}</span>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="order-panel">
                            <h2>Detail Pesanan</h2>

                            <div class="order-items">
                                @forelse ($items as $item)
                                    <div class="order-item">
                                        <div>
                                            <strong>{{ $item->menu_name }}</strong>
                                            <small>{{ $item->quantity }} &times; Rp {{ number_format($item->unit_price, 0, ',', '.') }}</small>
                                            @if ($item->notes)
                                                <small class="d-block">{{ $item->notes }}</small>
                                            @endif
                                        </div>
                                        <span>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                                    </div>
                                @empty
                                    <p class="text-soft mb-0">Tidak ada item pada pesanan ini.</p>
                                @endforelse
                            </div>

                            <div class="summary-row">
                                <span>Subtotal</span>
                                <span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                            </div>
                            <div class="summary-row">
                                <span>Pajak 10%</span>
                                <span>Rp {{ number_format($order->tax, 0, ',', '.') }}</span>
                            </div>
                            <div class="summary-row">
                                <span>Service 5%</span>
                                <span>Rp {{ number_format($order->service, 0, ',', '.') }}</span>
                            </div>
                            <div class="summary-row">
                                <strong>Total</strong>
                                <strong>Rp {{ number_format($order->total, 0, ',', '.') }}</strong>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="order-panel">
                            <h2>Informasi Meja</h2>

                            <dl class="order-meta mb-0">
                                <div>
                                    <dt>Nomor Pesanan</dt>
                                    <dd>{{ $order->number }}</dd>
                                </div>
                                <div>
                                    <dt>Meja</dt>
                                    <dd>{{ $table?->number ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt>Nama</dt>
                                    <dd>{{ $order->customer_name ?: '-' }}</dd>
                                </div>
                                <div>
                                    <dt>Waktu</dt>
                                    <dd>{{ $order->created_at?->format('d M Y H:i') }}</dd>
                                </div>
                            </dl>

                            <div class="order-actions">
                                <a class="btn btn-brand" href="{{ route('menu') }}">Kembali ke Menu</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    @include('partials.site-footer')
@endsection
