@extends('layouts.admin')

@section('title', 'Laporan')

@php
    $methodLabels = [
        'cash' => 'Tunai',
        'card' => 'Kartu',
        'qris' => 'QRIS',
        'gateway' => 'Gateway',
    ];

    $breakdownTotal = (int) $paymentBreakdown->sum('total');
    $maxDailyRevenue = max(1, (int) $daily->max('revenue'));
@endphp

@push('head')
    <style>
        .rep-page{display:flex;flex-direction:column;gap:1.35rem}
        .rep-head{display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:1rem}
        .rep-head h1{margin:0;font-size:1.6rem;font-weight:800;letter-spacing:-.02em}
        .rep-head .page-sub{margin:.35rem 0 0;color:var(--muted);font-size:.88rem}
        .rep-filter{display:flex;align-items:flex-end;flex-wrap:wrap;gap:.55rem;padding:.7rem .85rem;border:1px solid var(--line);border-radius:12px;background:var(--surface-muted)}
        .rep-filter label{display:flex;flex-direction:column;gap:.25rem;color:var(--muted);font-size:.68rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase}
        .rep-filter input{padding:.45rem .6rem;border:1px solid var(--line-strong);border-radius:8px;background:#FFFFFF;color:var(--ink);font:inherit;font-size:.8rem;outline:none}
        .rep-filter input:focus{border-color:var(--brand);box-shadow:0 0 0 3px rgba(194,65,12,.12)}
        .rep-btn{display:inline-flex;align-items:center;justify-content:center;gap:.35rem;padding:.5rem .85rem;border:1px solid transparent;border-radius:8px;font:inherit;font-size:.8rem;font-weight:800;text-decoration:none;cursor:pointer;white-space:nowrap;transition:background-color .15s ease,border-color .15s ease,color .15s ease}
        .rep-btn--brand{background:var(--brand);color:#FFFFFF}
        .rep-btn--brand:hover{background:var(--brand-strong)}
        .rep-btn--ghost{border-color:var(--line-strong);background:#FFFFFF;color:var(--ink)}
        .rep-btn--ghost:hover{background:var(--surface-muted)}
        .rep-presets{display:flex;flex-wrap:wrap;gap:.4rem}
        .rep-preset{display:inline-flex;align-items:center;padding:.38rem .7rem;border:1px solid var(--line-strong);border-radius:999px;background:#FFFFFF;color:var(--ink);font-size:.72rem;font-weight:800;text-decoration:none;white-space:nowrap;transition:background-color .15s ease,border-color .15s ease,color .15s ease}
        .rep-preset:hover{background:var(--surface-muted)}
        .rep-preset.is-active{border-color:var(--brand);background:var(--brand);color:#FFFFFF}
        .rep-groups{display:flex;flex-wrap:wrap;gap:.35rem}
        .rep-group{display:inline-flex;align-items:center;padding:.35rem .65rem;border:1px solid var(--line-strong);border-radius:8px;background:#FFFFFF;color:var(--ink);font-size:.72rem;font-weight:800;text-decoration:none;white-space:nowrap}
        .rep-group:hover{background:var(--surface-muted)}
        .rep-group.is-active{border-color:var(--brand);background:var(--brand-soft);color:var(--brand-strong)}
        .rep-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(185px,1fr));gap:.85rem}
        .rep-stat{padding:1rem 1.1rem;border:1px solid var(--line);border-radius:14px;background:#FFFFFF}
        .rep-stat--brand{border-color:#F0D6C8;background:var(--brand-soft)}
        .rep-stat__label{margin:0;color:var(--muted);font-size:.7rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase}
        .rep-stat__value{margin:.3rem 0 0;font-size:1.45rem;font-weight:800;line-height:1.1;letter-spacing:-.02em}
        .rep-stat__note{margin:.35rem 0 0;color:var(--muted);font-size:.72rem;font-weight:600}
        .rep-grid{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(280px,.85fr);gap:1rem}
        .rep-card{border:1px solid var(--line);border-radius:16px;background:#FFFFFF;overflow:hidden}
        .rep-card__head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem;padding:1rem 1.15rem;border-bottom:1px solid var(--line)}
        .rep-card__head h2{margin:0;font-size:1rem;font-weight:800;letter-spacing:-.01em}
        .rep-card__head span{color:var(--muted);font-size:.74rem;font-weight:700}
        .rep-table-wrap{overflow-x:auto}
        .rep-table{width:100%;min-width:620px;border-collapse:collapse;font-size:.84rem}
        .rep-table th,.rep-table td{padding:.7rem 1.15rem;border-bottom:1px solid #F4F0EA;text-align:left;vertical-align:middle}
        .rep-table th{background:#FBF8F4;color:var(--muted);font-size:.66rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;white-space:nowrap}
        .rep-table tbody tr:last-child td{border-bottom:0}
        .rep-table tbody tr:hover{background:#FDFBF8}
        .rep-table .is-num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
        .rep-day{display:flex;flex-direction:column;gap:.15rem}
        .rep-day strong{font-weight:800}
        .rep-day span{color:var(--muted);font-size:.72rem}
        .rep-bar{display:flex;align-items:center;gap:.55rem;min-width:150px}
        .rep-bar__track{flex:1;height:7px;border-radius:999px;background:#F1ECE6;overflow:hidden}
        .rep-bar__fill{height:100%;border-radius:999px;background:var(--brand)}
        .rep-bar__value{min-width:5.5rem;text-align:right;font-size:.74rem;font-weight:800;font-variant-numeric:tabular-nums;white-space:nowrap}
        .rep-method{display:flex;align-items:center;justify-content:space-between;gap:.75rem;padding:.7rem 0;border-bottom:1px solid #F4F0EA}
        .rep-method:first-child{padding-top:0}
        .rep-method:last-child{padding-bottom:0;border-bottom:0}
        .rep-method__name{display:flex;align-items:center;gap:.45rem;font-size:.82rem;font-weight:700}
        .rep-method__dot{width:8px;height:8px;border-radius:50%;background:var(--brand)}
        .rep-method__value{text-align:right;font-size:.78rem;font-weight:800;font-variant-numeric:tabular-nums;white-space:nowrap}
        .rep-method__value span{display:block;color:var(--muted);font-size:.66rem;font-weight:700}
        .rep-methods{padding:.9rem 1.15rem}
        .rep-badge{display:inline-flex;align-items:center;gap:.3rem;padding:.22rem .55rem;border:1px solid transparent;border-radius:999px;font-size:.68rem;font-weight:800;white-space:nowrap}
        .rep-badge::before{content:"";width:5px;height:5px;border-radius:50%;background:currentColor;opacity:.9}
        .rep-badge--cash{border-color:#BBF7D0;background:#DCFCE7;color:#15803D}
        .rep-badge--card{border-color:#BFDBFE;background:#DBEAFE;color:#1E40AF}
        .rep-badge--qris{border-color:#FDE68A;background:#FEF3C7;color:#92400E}
        .rep-badge--gateway{border-color:#E9D5FF;background:#F3E8FF;color:#6B21A8}
        .rep-empty{padding:2.5rem 1.5rem;text-align:center;color:var(--muted);font-size:.85rem}
        .rep-alert{margin-bottom:1rem;padding:.75rem 1rem;border:1px solid #FECACA;border-radius:10px;background:#FEF2F2;color:#991B1B;font-size:.82rem}
        .rep-alert ul{margin:.25rem 0 0;padding-left:1.1rem}
        @media (max-width:1000px){.rep-grid{grid-template-columns:1fr}}
        @media (max-width:640px){.rep-head h1{font-size:1.4rem}.rep-filter{width:100%}.rep-filter label{flex:1 1 140px}.rep-filter .rep-btn{flex:1 1 auto}}
        @media print{.rep-filter{display:none}.rep-card{box-shadow:none}.rep-bar__fill{background:#444}}
    </style>
@endpush

@section('body')
    <div class="rep-page">
        <header class="rep-head">
            <div>
                <p class="eyebrow">Business Overview</p>
                <h1>Laporan</h1>
                <p class="page-sub">Ringkasan transaksi dan pendapatan restoran.</p>
            </div>

            <form method="GET" action="{{ route('admin.reports.index') }}" class="rep-filter">
                <input type="hidden" name="period" value="custom">
                <input type="hidden" name="group" value="{{ $group }}">

                <label>
                    Dari tanggal
                    <input type="date" name="from" value="{{ $from->format('Y-m-d') }}">
                </label>

                <label>
                    Sampai tanggal
                    <input type="date" name="to" value="{{ $to->format('Y-m-d') }}">
                </label>

                <button type="submit" class="rep-btn rep-btn--brand">Terapkan</button>
                <a href="{{ route('admin.reports.index') }}" class="rep-btn rep-btn--ghost">Reset</a>
            </form>
        </header>

        <div class="rep-presets" aria-label="Preset periode laporan">
            @php
                $presetQuery = request()->except(['period', 'from', 'to', 'page']);
            @endphp

            @foreach ($periodOptions as $key => $label)
                <a href="{{ route('admin.reports.index', array_merge($presetQuery, ['period' => $key])) }}"
                   class="rep-preset {{ $period === $key ? 'is-active' : '' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if ($errors->any())
            <div class="rep-alert">
                <strong>Periksa tanggal yang dipilih.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="rep-stats" aria-label="Ringkasan laporan">
            <article class="rep-stat">
                <p class="rep-stat__label">Total Pesanan</p>
                <p class="rep-stat__value">{{ number_format($stats['orders'], 0, ',', '.') }}</p>
                <p class="rep-stat__note">{{ $from->format('d M Y') }} &ndash; {{ $to->format('d M Y') }}</p>
            </article>

            <article class="rep-stat">
                <p class="rep-stat__label">Pembayaran Lunas</p>
                <p class="rep-stat__value">{{ number_format($stats['paid'], 0, ',', '.') }}</p>
                <p class="rep-stat__note">Transaksi pembayaran berhasil</p>
            </article>

            <article class="rep-stat rep-stat--brand">
                <p class="rep-stat__label">Total Pendapatan</p>
                <p class="rep-stat__value">Rp {{ number_format($stats['revenue'], 0, ',', '.') }}</p>
                <p class="rep-stat__note">Rata-rata Rp {{ number_format($stats['average'], 0, ',', '.') }} / transaksi</p>
            </article>

            <article class="rep-stat">
                <p class="rep-stat__label">Pesanan Dibatalkan</p>
                <p class="rep-stat__value">{{ number_format($stats['cancelled'], 0, ',', '.') }}</p>
                <p class="rep-stat__note">Tidak termasuk pendapatan</p>
            </article>
        </section>

        <div class="rep-grid">
            <section class="rep-card" aria-label="Rekap {{ strtolower($groupLabel) }}">
                <div class="rep-card__head">
                    <div>
                        <h2>Rekap {{ $groupLabel }}</h2>
                        <span>{{ $daily->count() }} periode tercatat</span>
                    </div>

                    <div class="rep-groups" aria-label="Kelompok laporan">
                        @php
                            $groupQuery = request()->except(['group', 'page']);
                        @endphp

                        @foreach ($groups as $key => $label)
                            <a href="{{ route('admin.reports.index', array_merge($groupQuery, ['group' => $key])) }}"
                               class="rep-group {{ $group === $key ? 'is-active' : '' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                </div>

                @if ($daily->isEmpty())
                    <div class="rep-empty">Belum ada pesanan atau pembayaran pada rentang tanggal ini.</div>
                @else
                    <div class="rep-table-wrap">
                        <table class="rep-table">
                            <thead>
                                <tr>
                                    <th scope="col">Periode</th>
                                    <th scope="col" class="is-num">Pesanan</th>
                                    <th scope="col" class="is-num">Pembayaran</th>
                                    <th scope="col">Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($daily as $day)
                                    <tr>
                                        <td>
                                            <div class="rep-day">
                                                <strong>{{ $day['label'] }}</strong>
                                                <span>{{ $day['sub'] }}</span>
                                            </div>
                                        </td>
                                        <td class="is-num">{{ number_format($day['orders'], 0, ',', '.') }}</td>
                                        <td class="is-num">{{ number_format($day['paid'], 0, ',', '.') }}</td>
                                        <td>
                                            <div class="rep-bar">
                                                <div class="rep-bar__track" aria-hidden="true">
                                                    <div class="rep-bar__fill" style="width: {{ $maxDailyRevenue > 0 ? max(2, (int) round($day['revenue'] / $maxDailyRevenue * 100)) : 0 }}%"></div>
                                                </div>
                                                <span class="rep-bar__value">Rp {{ number_format($day['revenue'], 0, ',', '.') }}</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="rep-card" aria-label="Metode pembayaran">
                <div class="rep-card__head">
                    <h2>Metode Pembayaran</h2>
                    <span>Lunas</span>
                </div>

                <div class="rep-methods">
                    @forelse ($paymentBreakdown as $method)
                        <div class="rep-method">
                            <div class="rep-method__name">
                                <span class="rep-method__dot" aria-hidden="true"></span>
                                {{ $methodLabels[$method->method] ?? ucfirst((string) $method->method) }}
                            </div>
                            <div class="rep-method__value">
                                Rp {{ number_format((int) $method->total, 0, ',', '.') }}
                                <span>{{ number_format((int) $method->transactions, 0, ',', '.') }} transaksi &middot; {{ $breakdownTotal > 0 ? (int) round((int) $method->total / $breakdownTotal * 100) : 0 }}%</span>
                            </div>
                        </div>
                    @empty
                        <div class="rep-empty">Belum ada pembayaran lunas.</div>
                    @endforelse
                </div>
            </section>
        </div>

        <section class="rep-card" aria-label="Pembayaran terbaru">
            <div class="rep-card__head">
                <h2>Pembayaran Terbaru</h2>
                <span>{{ $recentPayments->count() }} transaksi</span>
            </div>

            @if ($recentPayments->isEmpty())
                <div class="rep-empty">Belum ada pembayaran pada rentang tanggal ini.</div>
            @else
                <div class="rep-table-wrap">
                    <table class="rep-table">
                        <thead>
                            <tr>
                                <th scope="col">Waktu</th>
                                <th scope="col">Pesanan</th>
                                <th scope="col">Meja</th>
                                <th scope="col">Metode</th>
                                <th scope="col">Diterima Oleh</th>
                                <th scope="col" class="is-num">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentPayments as $payment)
                                @php
                                    $methodClass = match ($payment->method) {
                                        'cash' => 'rep-badge--cash',
                                        'card' => 'rep-badge--card',
                                        'qris' => 'rep-badge--qris',
                                        default => 'rep-badge--gateway',
                                    };
                                @endphp

                                <tr>
                                    <td>
                                        <div class="rep-day">
                                            <strong>{{ ($payment->paid_at ?? $payment->created_at)?->format('H:i') }}</strong>
                                            <span>{{ ($payment->paid_at ?? $payment->created_at)?->format('d M Y') }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <strong>
                                            {{ $payment->order?->number ?? ($payment->bill ? 'Tagihan Meja '.$payment->bill->tableSession?->table?->number : '-') }}
                                        </strong>
                                    </td>
                                    <td>{{ $payment->order?->table?->number ?? ($payment->bill?->tableSession?->table?->number ?? '-') }}</td>
                                    <td>
                                        <span class="rep-badge {{ $methodClass }}">
                                            {{ $methodLabels[$payment->method] ?? ucfirst((string) $payment->method) }}
                                        </span>
                                    </td>
                                    <td>{{ $payment->receivedBy?->name ?? '-' }}</td>
                                    <td class="is-num">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
