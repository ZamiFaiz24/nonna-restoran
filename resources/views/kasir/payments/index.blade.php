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
    <style>
        .pay-page{display:flex;flex-direction:column;gap:1.35rem}
        .pay-head{display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:1rem}
        .pay-head h1{margin:0;font-size:1.6rem;font-weight:800;letter-spacing:-.02em}
        .pay-head .page-sub{margin:.35rem 0 0;color:var(--muted);font-size:.88rem}
        .pay-filter{display:grid;grid-template-columns:repeat(5,minmax(0,1fr)) auto;align-items:end;gap:.5rem;padding:.75rem .9rem;border:1px solid var(--line);border-radius:12px;background:var(--surface-muted)}
        .pay-filter label{display:flex;flex-direction:column;gap:.25rem;color:var(--muted);font-size:.66rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase}
        .pay-filter input,.pay-filter select{width:100%;padding:.45rem .55rem;border:1px solid var(--line-strong);border-radius:8px;background:#FFFFFF;color:var(--ink);font:inherit;font-size:.78rem;outline:none}
        .pay-filter input:focus,.pay-filter select:focus{border-color:var(--brand);box-shadow:0 0 0 3px rgba(194,65,12,.12)}
        .pay-filter__actions{display:flex;gap:.4rem}
        .pay-btn{display:inline-flex;align-items:center;justify-content:center;gap:.3rem;padding:.5rem .8rem;border:1px solid transparent;border-radius:8px;font:inherit;font-size:.78rem;font-weight:800;text-decoration:none;white-space:nowrap;cursor:pointer;transition:background-color .15s ease,border-color .15s ease,color .15s ease}
        .pay-btn--brand{background:var(--brand);color:#FFFFFF}
        .pay-btn--brand:hover{background:var(--brand-strong)}
        .pay-btn--ghost{border-color:var(--line-strong);background:#FFFFFF;color:var(--ink)}
        .pay-btn--ghost:hover{background:var(--surface-muted)}
        .pay-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(185px,1fr));gap:.85rem}
        .pay-stat{display:flex;align-items:center;gap:.8rem;padding:1rem 1.1rem;border:1px solid var(--line);border-radius:14px;background:#FFFFFF}
        .pay-stat__icon{display:inline-flex;align-items:center;justify-content:center;flex:0 0 auto;width:40px;height:40px;border-radius:12px;border:1px solid var(--line);background:var(--surface-muted);color:var(--muted)}
        .pay-stat--brand .pay-stat__icon{border-color:#F0D6C8;background:var(--brand-soft);color:var(--brand)}
        .pay-stat--cash .pay-stat__icon{border-color:#BBF7D0;background:#F0FDF4;color:var(--basil)}
        .pay-stat--noncash .pay-stat__icon{border-color:#BFDBFE;background:#EFF6FF;color:#1E40AF}
        .pay-stat__label{margin:0;color:var(--muted);font-size:.68rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase}
        .pay-stat__value{margin:.2rem 0 0;font-size:1.35rem;font-weight:800;line-height:1.1;letter-spacing:-.02em}
        .pay-panel{border:1px solid var(--line);border-radius:16px;background:#FFFFFF;overflow:hidden}
        .pay-panel__head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem;padding:1rem 1.15rem;border-bottom:1px solid var(--line)}
        .pay-panel__head h2{margin:0;font-size:1rem;font-weight:800;letter-spacing:-.01em}
        .pay-panel__head span{color:var(--muted);font-size:.74rem;font-weight:700}
        .pay-table-wrap{overflow-x:auto}
        .pay-table{width:100%;min-width:960px;border-collapse:collapse;font-size:.84rem}
        .pay-table th,.pay-table td{padding:.72rem 1rem;border-bottom:1px solid #F4F0EA;text-align:left;vertical-align:middle}
        .pay-table th{background:#FBF8F4;color:var(--muted);font-size:.66rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;white-space:nowrap}
        .pay-table tbody tr:last-child td{border-bottom:0}
        .pay-table tbody tr:hover{background:#FDFBF8}
        .pay-table .is-num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
        .pay-order{display:flex;flex-direction:column;gap:.15rem}
        .pay-order strong{font-weight:800}
        .pay-order span{color:var(--muted);font-size:.72rem}
        .pay-meta{display:flex;flex-direction:column;gap:.12rem}
        .pay-meta span{color:var(--muted);font-size:.72rem}
        .pay-badge{display:inline-flex;align-items:center;gap:.3rem;padding:.22rem .55rem;border:1px solid transparent;border-radius:999px;font-size:.68rem;font-weight:800;white-space:nowrap}
        .pay-badge::before{content:"";width:5px;height:5px;border-radius:50%;background:currentColor;opacity:.9}
        .pay-badge--cash{border-color:#BBF7D0;background:#DCFCE7;color:#15803D}
        .pay-badge--card{border-color:#BFDBFE;background:#DBEAFE;color:#1E40AF}
        .pay-badge--qris{border-color:#FDE68A;background:#FEF3C7;color:#92400E}
        .pay-badge--gateway{border-color:#E9D5FF;background:#F3E8FF;color:#6B21A8}
        .pay-badge--paid{border-color:#BBF7D0;background:#DCFCE7;color:#15803D}
        .pay-badge--pending{border-color:#FDE68A;background:#FEF3C7;color:#92400E}
        .pay-badge--failed{border-color:#FECACA;background:#FEE2E2;color:#991B1B}
        .pay-badge--refunded{border-color:#BFDBFE;background:#DBEAFE;color:#1E40AF}
        .pay-amount{font-weight:800}
        .pay-empty{display:flex;flex-direction:column;align-items:center;gap:.35rem;padding:3.5rem 1.5rem;text-align:center;color:var(--muted)}
        .pay-empty__icon{display:flex;align-items:center;justify-content:center;width:64px;height:64px;margin-bottom:.35rem;border-radius:50%;background:var(--brand-soft);color:var(--brand)}
        .pay-empty strong{color:var(--ink);font-size:1.02rem}
        .pay-empty p{margin:0;max-width:42ch;font-size:.84rem}
        .pay-alert{margin-bottom:1rem;padding:.75rem 1rem;border:1px solid #FECACA;border-radius:10px;background:#FEF2F2;color:#991B1B;font-size:.82rem}
        .pay-alert ul{margin:.25rem 0 0;padding-left:1.1rem}
        @media (max-width:1100px){.pay-filter{grid-template-columns:repeat(3,minmax(0,1fr))}.pay-filter__actions{grid-column:1/-1}}
        @media (max-width:640px){.pay-head h1{font-size:1.4rem}.pay-filter{grid-template-columns:1fr 1fr}.pay-filter__actions{grid-column:1/-1}.pay-filter__actions .pay-btn{flex:1}}
        @media print{.pay-filter{display:none}.pay-panel{box-shadow:none}}
    </style>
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
