@extends('layouts.base')

@section('title', 'Tagihan Meja '.($session?->table?->number ?? ''))

@php
    $billStatusLabel = match ($bill->status) {
        'paid' => 'Lunas',
        'void' => 'Dibatalkan',
        default => 'Menunggu Pembayaran',
    };

    $billStatusClass = match ($bill->status) {
        'paid' => 'bill-badge--success',
        'void' => 'bill-badge--danger',
        default => 'bill-badge--warn',
    };

    $sessionStatusLabel = $session?->isClosed() ? 'Meja Ditutup' : 'Meja Aktif';
    $sessionStatusClass = $session?->isClosed() ? 'bill-badge--muted' : 'bill-badge--info';

    $methodLabels = [
        'cash' => 'Tunai',
        'card' => 'Kartu',
        'qris' => 'QRIS',
        'gateway' => 'Gateway',
    ];
@endphp

@push('head')
    <style>
        .bill-panel{background:#fff;border:1px solid rgba(28,25,23,.08);border-radius:.9rem;padding:1.25rem}
        .bill-panel h2{font-size:1.05rem;margin:0 0 1rem}
        .bill-badges{display:flex;flex-wrap:wrap;gap:.5rem}
        .bill-badge{display:inline-block;padding:.25rem .65rem;border-radius:999px;font-size:.75rem;font-weight:700}
        .bill-badge--warn{background:#FEF3C7;color:#92400E}
        .bill-badge--info{background:#DBEAFE;color:#1E40AF}
        .bill-badge--success{background:#DCFCE7;color:#166534}
        .bill-badge--danger{background:#FEE2E2;color:#991B1B}
        .bill-badge--muted{background:#F5F5F4;color:#57534E}
        .bill-orders{display:flex;flex-direction:column;gap:.9rem}
        .bill-order{border:1px dashed #E7E5E4;border-radius:.65rem;padding:.85rem 1rem}
        .bill-order__head{display:flex;flex-wrap:wrap;justify-content:space-between;gap:.5rem;margin-bottom:.5rem}
        .bill-order__head strong{font-size:.92rem}
        .bill-order__head span{color:#78716C;font-size:.76rem}
        .bill-items{margin:.25rem 0 0;padding:0;list-style:none;display:flex;flex-direction:column;gap:.35rem}
        .bill-items li{display:flex;justify-content:space-between;gap:1rem;font-size:.85rem;color:#44403C}
        .bill-summary-row{display:flex;justify-content:space-between;gap:1rem;padding:.35rem 0;font-size:.92rem;border-bottom:1px dashed #E7E5E4}
        .bill-summary-row:last-child{border-bottom:0;padding-top:.6rem;font-size:1.05rem;font-weight:700}
        .bill-note{padding:.85rem 1rem;border:1px solid #FDE68A;border-radius:.65rem;background:#FFFBEB;color:#92400E;font-size:.86rem}
        .bill-note--success{border-color:#BBF7D0;background:#F0FDF4;color:#166534}
        .bill-note--danger{border-color:#FECACA;background:#FEF2F2;color:#991B1B}
        .bill-payments{margin:0;padding:0;list-style:none;display:flex;flex-direction:column;gap:.55rem}
        .bill-payments li{display:flex;justify-content:space-between;gap:1rem;font-size:.86rem}
        .bill-payments small{color:#78716C}
        .bill-actions{display:flex;flex-wrap:wrap;gap:.6rem;margin-top:1.25rem}
    </style>
@endpush

@push('scripts')
    <script>
        (function () {
            var statusUrl = @json(route('bill.status', ['token' => $bill->access_token]));
            var initialStatus = @json($bill->status);
            var billBadge = document.getElementById('bill-status-badge');
            var sessionBadge = document.getElementById('bill-session-badge');

            var billLabels = {
                requested: 'Menunggu Pembayaran',
                paid: 'Lunas',
                void: 'Dibatalkan',
            };

            var billClasses = {
                requested: 'bill-badge--warn',
                paid: 'bill-badge--success',
                void: 'bill-badge--danger',
            };

            var setBadge = function (element, text, className) {
                if (!element) {
                    return;
                }

                element.textContent = text;

                ['bill-badge--warn', 'bill-badge--info', 'bill-badge--success', 'bill-badge--danger', 'bill-badge--muted']
                    .forEach(function (name) {
                        element.classList.remove(name);
                    });

                if (className) {
                    element.classList.add(className);
                }
            };

            var poll = function () {
                fetch(statusUrl, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('Status request failed');
                        }

                        return response.json();
                    })
                    .then(function (data) {
                        setBadge(billBadge, billLabels[data.bill_status] || data.bill_status, billClasses[data.bill_status]);
                        setBadge(
                            sessionBadge,
                            data.session_status === 'closed' ? 'Meja Ditutup' : 'Meja Aktif',
                            data.session_status === 'closed' ? 'bill-badge--muted' : 'bill-badge--info'
                        );

                        if (data.bill_status !== initialStatus) {
                            window.location.reload();
                        }
                    })
                    .catch(function () {
                        // Abaikan error jaringan sementara.
                    });
            };

            window.setInterval(poll, 5000);
        })();
    </script>
@endpush

@section('body')
    @include('partials.site-navbar')

    <main>
        <section class="section">
            <div class="container">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Tagihan Meja</li>
                    </ol>
                </nav>

                <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
                    <div>
                        <p class="eyebrow mb-1">Tagihan Meja</p>
                        <h1 class="mb-1">Meja {{ $session?->table?->number ?? '-' }}</h1>
                        <p class="text-soft mb-0">
                            Tagihan ini mencakup semua pesanan pada sesi meja yang sama.
                        </p>
                    </div>

                    <div class="bill-badges">
                        <span id="bill-status-badge" class="bill-badge {{ $billStatusClass }}">
                            {{ $billStatusLabel }}
                        </span>
                        <span id="bill-session-badge" class="bill-badge {{ $sessionStatusClass }}">
                            {{ $sessionStatusLabel }}
                        </span>
                    </div>
                </div>

                @if ($bill->status === 'requested')
                    <div class="bill-note mb-4">
                        <i class="bi bi-info-circle me-1"></i>
                        Silakan lakukan pembayaran di kasir. Setelah kasir mencatat pembayaran,
                        status tagihan ini akan berubah menjadi <strong>Lunas</strong>.
                    </div>
                @elseif ($bill->status === 'paid')
                    <div class="bill-note bill-note--success mb-4">
                        <i class="bi bi-check-circle me-1"></i>
                        Pembayaran sudah diterima. Terima kasih.
                    </div>
                @else
                    <div class="bill-note bill-note--danger mb-4">
                        <i class="bi bi-x-circle me-1"></i>
                        Tagihan ini dibatalkan.
                        @if ($bill->void_reason)
                            Alasan: {{ $bill->void_reason }}
                        @endif
                    </div>
                @endif

                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="bill-panel">
                            <h2>Rincian Pesanan</h2>

                            <div class="bill-orders">
                                @forelse ($orders as $order)
                                    <article class="bill-order">
                                        <div class="bill-order__head">
                                            <div>
                                                <strong>{{ $order->number }}</strong>
                                                <span class="d-block">
                                                    {{ $order->created_at?->format('d M Y H:i') }}
                                                </span>
                                            </div>
                                            <span>Rp {{ number_format((int) $order->pivot->subtotal, 0, ',', '.') }}</span>
                                        </div>

                                        <ul class="bill-items">
                                            @foreach ($order->items as $item)
                                                <li>
                                                    <span>{{ $item->menu_name }} &times; {{ $item->quantity }}</span>
                                                    <span>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </article>
                                @empty
                                    <p class="text-soft mb-0">Tidak ada pesanan pada tagihan ini.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="bill-panel">
                            <h2>Ringkasan Tagihan</h2>

                            <div class="bill-summary-row">
                                <span>Subtotal</span>
                                <span>Rp {{ number_format($bill->subtotal, 0, ',', '.') }}</span>
                            </div>
                            <div class="bill-summary-row">
                                <span>Pajak {{ rtrim(rtrim(number_format($bill->tax_rate * 100, 2, ',', '.'), '0'), ',') }}%</span>
                                <span>Rp {{ number_format($bill->tax, 0, ',', '.') }}</span>
                            </div>
                            <div class="bill-summary-row">
                                <span>Service {{ rtrim(rtrim(number_format($bill->service_rate * 100, 2, ',', '.'), '0'), ',') }}%</span>
                                <span>Rp {{ number_format($bill->service, 0, ',', '.') }}</span>
                            </div>
                            <div class="bill-summary-row">
                                <strong>Total</strong>
                                <strong>Rp {{ number_format($bill->total, 0, ',', '.') }}</strong>
                            </div>

                            @if ($payments->isNotEmpty())
                                <h2 class="mt-4">Pembayaran</h2>
                                <ul class="bill-payments">
                                    @foreach ($payments as $payment)
                                        <li>
                                            <span>
                                                {{ $methodLabels[$payment->method] ?? ucfirst((string) $payment->method) }}
                                                @if ($payment->change_amount)
                                                    <small class="d-block">
                                                        Kembali Rp {{ number_format($payment->change_amount, 0, ',', '.') }}
                                                    </small>
                                                @endif
                                            </span>
                                            <span>Rp {{ number_format($payment->amount, 0, ',', '.') }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            <div class="bill-actions">
                                <a class="btn btn-brand" href="{{ route('home') }}">Kembali ke Beranda</a>
                            </div>

                            <p class="text-soft small mt-3 mb-0">
                                <i class="bi bi-info-circle me-1"></i>
                                Pesanan baru tidak dapat ditambahkan setelah tagihan diminta.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    @include('partials.site-footer')
@endsection
