@extends('layouts.admin')

@section('title', 'Riwayat Pembayaran')

@php
    $methodLabels = [
        'cash' => 'Tunai',
        'card' => 'Kartu',
        'qris' => 'QRIS',
        'gateway' => 'Gateway',
    ];

    $statusLabels = [
        'pending' => 'Menunggu',
        'paid' => 'Lunas',
        'failed' => 'Gagal',
        'refunded' => 'Dikembalikan',
    ];
@endphp

@push('head')
    @vite('resources/css/kasir-payments-index.css')
@endpush

@section('body')
    <div class="pay-page">
        <header class="pay-head">
            <div>
                <p class="eyebrow">Front of House</p>
                <h1>Riwayat Pembayaran</h1>
                <p class="page-sub">Pantau transaksi tunai dan non-tunai yang telah dicatat kasir.</p>
            </div>
        </header>

        @if ($errors->any())
            <div class="pay-alert">
                <strong>Filter tidak valid.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="GET" action="{{ route('kasir.payments.index') }}" class="pay-filter">
            <label>
                Cari pesanan
                <input type="search" name="search" value="{{ $search }}" placeholder="Nomor pesanan / meja" autocomplete="off">
            </label>

            <label>
                Dari tanggal
                <input type="date" name="from" value="{{ $from?->format('Y-m-d') }}">
            </label>

            <label>
                Sampai tanggal
                <input type="date" name="to" value="{{ $to?->format('Y-m-d') }}">
            </label>

            <label>
                Metode
                <select name="method">
                    <option value="">Semua metode</option>
                    @foreach ($methodLabels as $value => $label)
                        <option value="{{ $value }}" @selected($method === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <label>
                Status
                <select name="status">
                    <option value="">Semua status</option>
                    @foreach ($statusLabels as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <div class="pay-filter__actions">
                <button type="submit" class="pay-btn pay-btn--brand">Terapkan</button>
                <a href="{{ route('kasir.payments.index') }}" class="pay-btn pay-btn--ghost">Reset</a>
            </div>
        </form>

        <section class="pay-stats" aria-label="Ringkasan pembayaran">
            <article class="pay-stat">
                <span class="pay-stat__icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 2h12a1 1 0 0 1 1 1v18l-3-2-2 2-2-2-2 2-3-2V3a1 1 0 0 1 1-1Z"/>
                        <path d="M9 7h6M9 11h6M9 15h4"/>
                    </svg>
                </span>
                <div>
                    <p class="pay-stat__label">Total Transaksi</p>
                    <p class="pay-stat__value">{{ number_format($stats['transactions'], 0, ',', '.') }}</p>
                </div>
            </article>

            <article class="pay-stat pay-stat--brand">
                <span class="pay-stat__icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="6" width="18" height="12" rx="2"/>
                        <path d="M3 10h18M7 15h4"/>
                    </svg>
                </span>
                <div>
                    <p class="pay-stat__label">Total Diterima</p>
                    <p class="pay-stat__value">Rp {{ number_format($stats['revenue'], 0, ',', '.') }}</p>
                </div>
            </article>

            <article class="pay-stat pay-stat--cash">
                <span class="pay-stat__icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v10M15 9.5c0-1.4-1.3-2.5-3-2.5s-3 1.1-3 2.5 1.3 2.5 3 2.5 3 1.1 3 2.5-1.3 2.5-3 2.5-3-1.1-3-2.5"/>
                    </svg>
                </span>
                <div>
                    <p class="pay-stat__label">Tunai</p>
                    <p class="pay-stat__value">Rp {{ number_format($stats['cash'], 0, ',', '.') }}</p>
                </div>
            </article>

            <article class="pay-stat pay-stat--noncash">
                <span class="pay-stat__icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="5" width="20" height="14" rx="2"/>
                        <path d="M2 10h20M6 15h4"/>
                    </svg>
                </span>
                <div>
                    <p class="pay-stat__label">Non-Tunai</p>
                    <p class="pay-stat__value">Rp {{ number_format($stats['non_cash'], 0, ',', '.') }}</p>
                </div>
            </article>
        </section>

        <section class="pay-panel" aria-label="Daftar pembayaran">
            <div class="pay-panel__head">
                <h2>Daftar Pembayaran</h2>
                <span>{{ $payments->count() }} transaksi ditampilkan</span>
            </div>

            @if ($payments->isEmpty())
                <div class="pay-empty">
                    <span class="pay-empty__icon" aria-hidden="true">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="6" width="18" height="12" rx="2"/>
                            <path d="M3 10h18M7 15h4"/>
                        </svg>
                    </span>
                    <strong>Belum ada pembayaran</strong>
                    <p>Pembayaran dari tagihan meja akan muncul di sini.</p>
                </div>
            @else
                <div class="pay-table-wrap">
                    <table class="pay-table">
                        <thead>
                            <tr>
                                <th scope="col">Waktu</th>
                                <th scope="col">Pesanan</th>
                                <th scope="col">Meja / Pelanggan</th>
                                <th scope="col">Metode</th>
                                <th scope="col">Status</th>
                                <th scope="col">Diterima Oleh</th>
                                <th scope="col">Referensi</th>
                                <th scope="col" class="is-num">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($payments as $payment)
                                <tr>
                                    <td>
                                        <div class="pay-order">
                                            <strong>{{ ($payment->paid_at ?? $payment->created_at)?->format('H:i') }}</strong>
                                            <span>{{ ($payment->paid_at ?? $payment->created_at)?->format('d M Y') }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="pay-order">
                                            <strong>
                                                {{ $payment->order?->number ?? ($payment->bill ? 'Tagihan Meja '.$payment->bill->tableSession?->table?->number : '-') }}
                                            </strong>
                                            <span>Rp {{ number_format($payment->amount, 0, ',', '.') }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="pay-meta">
                                            <strong>
                                                {{ $payment->order?->table?->number ?? ($payment->bill?->tableSession?->table?->number ?? '-') }}
                                            </strong>
                                            <span>{{ $payment->order?->customer_name ?: 'Tamu Meja' }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="pay-badge pay-badge--{{ $payment->method }}">
                                            {{ $methodLabels[$payment->method] ?? ucfirst((string) $payment->method) }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="pay-badge pay-badge--{{ $payment->status }}">
                                            {{ $statusLabels[$payment->status] ?? ucfirst((string) $payment->status) }}
                                        </span>
                                    </td>
                                    <td>{{ $payment->receivedBy?->name ?? '-' }}</td>
                                    <td>{{ $payment->reference ?: '-' }}</td>
                                    <td class="is-num pay-amount">
                                        Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                        @if ($payment->change_amount)
                                            <span class="d-block text-muted small">
                                                Kembali Rp {{ number_format($payment->change_amount, 0, ',', '.') }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
