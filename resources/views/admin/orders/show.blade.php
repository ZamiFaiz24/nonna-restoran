@extends('layouts.admin')

@section('title', 'Detail Pesanan')

@push('head')
    @include('admin.partials.monitoring-styles')
@endpush

@section('body')
    @php
        $statusLabels = [
            'pending' => 'Menunggu',
            'confirmed' => 'Dikonfirmasi',
            'preparing' => 'Diproses',
            'ready' => 'Siap',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];

        $statusClasses = [
            'pending' => 'warn',
            'confirmed' => 'info',
            'preparing' => 'info',
            'ready' => 'success',
            'completed' => 'muted',
            'cancelled' => 'danger',
        ];

        $paymentLabels = [
            'unpaid' => 'Belum Dibayar',
            'paid' => 'Lunas',
            'refunded' => 'Dikembalikan',
        ];

        $paymentClasses = [
            'unpaid' => 'warn',
            'paid' => 'success',
            'refunded' => 'info',
        ];

        $methodLabels = [
            'cash' => 'Tunai',
            'card' => 'Kartu',
            'qris' => 'QRIS',
            'gateway' => 'Gateway',
        ];

        $bill = $order->tableSession?->bill;
        $displayPayments = $order->payments->isNotEmpty()
            ? $order->payments
            : ($bill?->payments ?? collect());
    @endphp

    <div class="mon-page">
        <a href="{{ route('admin.orders.index') }}" class="mon-back">&larr; Kembali ke monitoring pesanan</a>

        <header class="mon-head">
            <div>
                <p class="mon-eyebrow">Detail Pesanan</p>
                <h1 class="mon-title">{{ $order->number }}</h1>
                <p class="mon-sub">Dibuat {{ $order->created_at?->format('d M Y H:i') }} &middot; data hanya untuk dilihat.</p>
            </div>

            <span class="mon-readonly">Read-only</span>
        </header>

        @if ($order->cancel_reason)
            <div class="mon-alert">
                <strong>Alasan pembatalan:</strong> {{ $order->cancel_reason }}
            </div>
        @endif

        <div class="mon-detail-grid">
            <section class="mon-panel">
                <div class="mon-panel__head">
                    <h2>Informasi Pesanan</h2>
                </div>
                <div class="mon-panel__body">
                    <dl class="mon-kv">
                        <dt>Pelanggan</dt>
                        <dd>{{ $order->customer_name ?: 'Tamu' }}</dd>
                        <dt>Meja</dt>
                        <dd>{{ $order->table?->number ?? '-' }}</dd>
                        <dt>Status</dt>
                        <dd>
                            <span class="mon-badge mon-badge--{{ $statusClasses[$order->status] ?? 'muted' }}">
                                {{ $statusLabels[$order->status] ?? ucfirst((string) $order->status) }}
                            </span>
                        </dd>
                        <dt>Pembayaran</dt>
                        <dd>
                            <span class="mon-badge mon-badge--{{ $paymentClasses[$order->payment_status] ?? 'muted' }}">
                                {{ $paymentLabels[$order->payment_status] ?? ucfirst((string) $order->payment_status) }}
                            </span>
                        </dd>
                        <dt>Dikonfirmasi</dt>
                        <dd>{{ $order->confirmed_at?->format('d M Y H:i') ?? '-' }}</dd>
                        <dt>Oleh</dt>
                        <dd>{{ $order->confirmedBy?->name ?? '-' }}</dd>
                        <dt>Selesai</dt>
                        <dd>{{ $order->completed_at?->format('d M Y H:i') ?? '-' }}</dd>
                        <dt>Dibatalkan</dt>
                        <dd>{{ $order->cancelled_at?->format('d M Y H:i') ?? '-' }}</dd>
                    </dl>
                </div>
            </section>

            <section class="mon-panel">
                <div class="mon-panel__head">
                    <h2>Ringkasan Pembayaran</h2>
                </div>
                <div class="mon-panel__body">
                    <div class="mon-totals">
                        <div class="mon-total-row">
                            <span>Subtotal</span>
                            <span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="mon-total-row">
                            <span>Pajak 10%</span>
                            <span>Rp {{ number_format($order->tax, 0, ',', '.') }}</span>
                        </div>
                        <div class="mon-total-row">
                            <span>Service 5%</span>
                            <span>Rp {{ number_format($order->service, 0, ',', '.') }}</span>
                        </div>
                        <div class="mon-total-row mon-total-row--grand">
                            <span>Total</span>
                            <span>Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    @if ($bill)
                        <p class="mon-subtext" style="margin-top: 1rem;">
                            Pembayaran mengikuti tagihan meja.
                            Total tagihan: <strong>Rp {{ number_format($bill->total, 0, ',', '.') }}</strong>.
                        </p>
                    @endif

                    @if ($displayPayments->isNotEmpty())
                        <dl class="mon-kv" style="margin-top: 1rem;">
                            @foreach ($displayPayments as $payment)
                                <dt>Metode</dt>
                                <dd>{{ $methodLabels[$payment->method] ?? ucfirst((string) $payment->method) }}</dd>
                                <dt>Nominal</dt>
                                <dd>
                                    Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                    @if ($payment->change_amount)
                                        <span class="d-block text-muted small">
                                            Kembali Rp {{ number_format($payment->change_amount, 0, ',', '.') }}
                                        </span>
                                    @endif
                                </dd>
                                <dt>Status</dt>
                                <dd>{{ ucfirst((string) $payment->status) }}</dd>
                                <dt>Referensi</dt>
                                <dd>{{ $payment->reference ?: '-' }}</dd>
                                <dt>Diterima</dt>
                                <dd>{{ $payment->receivedBy?->name ?? '-' }}</dd>
                                <dt>Waktu bayar</dt>
                                <dd>{{ ($payment->paid_at ?? $payment->created_at)?->format('d M Y H:i') ?? '-' }}</dd>
                            @endforeach
                        </dl>
                    @else
                        <p class="mon-subtext" style="margin-top: 1rem;">Belum ada pembayaran tercatat.</p>
                    @endif
                </div>
            </section>
        </div>

        <section class="mon-panel">
            <div class="mon-panel__head">
                <h2>Item Pesanan</h2>
            </div>

            @if ($order->items->isEmpty())
                <div class="mon-empty">Tidak ada item pada pesanan ini.</div>
            @else
                <div class="mon-table-wrap">
                    <table class="mon-table">
                        <thead>
                            <tr>
                                <th scope="col">Menu</th>
                                <th scope="col" class="is-num">Qty</th>
                                <th scope="col" class="is-num">Harga</th>
                                <th scope="col" class="is-num">Subtotal</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>
                                        <div class="mon-item-name">
                                            <strong>{{ $item->menu_name }}</strong>
                                            @if ($item->notes)
                                                <span>{{ $item->notes }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="is-num">{{ $item->quantity }}</td>
                                    <td class="is-num">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                    <td class="is-num">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                    <td>{{ ucfirst((string) $item->status) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
