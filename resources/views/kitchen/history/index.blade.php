@extends('layouts.admin')

@section('title', 'Riwayat Dapur')

@section('body-class', 'body--kitchen')

@push('head')
    <style>
        .kh-page{display:flex;flex-direction:column;gap:1.25rem}
        .kh-head{display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:1rem}
        .kh-head h1{margin:0;font-size:1.6rem;font-weight:800;letter-spacing:-.02em}
        .kh-head .page-sub{margin:.35rem 0 0;color:var(--muted);font-size:.88rem}
        .kh-filter{display:flex;align-items:flex-end;flex-wrap:wrap;gap:.5rem;padding:.7rem .85rem;border:1px solid var(--line);border-radius:12px;background:var(--surface-muted)}
        .kh-filter label{display:flex;flex-direction:column;gap:.25rem;color:var(--muted);font-size:.66rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase}
        .kh-filter input{width:100%;padding:.45rem .55rem;border:1px solid var(--line-strong);border-radius:8px;background:#FFFFFF;color:var(--ink);font:inherit;font-size:.78rem;outline:none}
        .kh-filter input:focus{border-color:var(--brand);box-shadow:0 0 0 3px rgba(194,65,12,.12)}
        .kh-filter__search{flex:1 1 190px}
        .kh-btn{display:inline-flex;align-items:center;justify-content:center;gap:.3rem;padding:.5rem .8rem;border:1px solid transparent;border-radius:8px;font:inherit;font-size:.78rem;font-weight:800;text-decoration:none;white-space:nowrap;cursor:pointer;transition:background-color .15s ease,border-color .15s ease,color .15s ease}
        .kh-btn--brand{background:var(--brand);color:#FFFFFF}
        .kh-btn--brand:hover{background:var(--brand-strong)}
        .kh-btn--ghost{border-color:var(--line-strong);background:#FFFFFF;color:var(--ink)}
        .kh-btn--ghost:hover{background:var(--surface-muted)}
        .kh-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(185px,1fr));gap:.85rem}
        .kh-stat{display:flex;align-items:center;gap:.8rem;padding:1rem 1.1rem;border:1px solid var(--line);border-radius:14px;background:#FFFFFF}
        .kh-stat__icon{display:inline-flex;align-items:center;justify-content:center;flex:0 0 auto;width:40px;height:40px;border-radius:12px;border:1px solid var(--line);background:var(--surface-muted);color:var(--muted)}
        .kh-stat--ready .kh-stat__icon{border-color:#BBF7D0;background:#F0FDF4;color:var(--basil)}
        .kh-stat--done .kh-stat__icon{border-color:#BFDBFE;background:#EFF6FF;color:#1E40AF}
        .kh-stat--items .kh-stat__icon{border-color:#FDE68A;background:#FFFBEB;color:#92400E}
        .kh-stat__label{margin:0;color:var(--muted);font-size:.68rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase}
        .kh-stat__value{margin:.2rem 0 0;font-size:1.4rem;font-weight:800;line-height:1.1;letter-spacing:-.02em}
        .kh-panel{border:1px solid var(--line);border-radius:16px;background:#FFFFFF;overflow:hidden}
        .kh-panel__head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem;padding:1rem 1.15rem;border-bottom:1px solid var(--line)}
        .kh-panel__head h2{margin:0;font-size:1rem;font-weight:800;letter-spacing:-.01em}
        .kh-panel__head span{color:var(--muted);font-size:.74rem;font-weight:700}
        .kh-table-wrap{overflow-x:auto}
        .kh-table{width:100%;min-width:960px;border-collapse:collapse;font-size:.84rem}
        .kh-table th,.kh-table td{padding:.72rem 1rem;border-bottom:1px solid #F4F0EA;text-align:left;vertical-align:middle}
        .kh-table th{background:#FBF8F4;color:var(--muted);font-size:.66rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;white-space:nowrap}
        .kh-table tbody tr:last-child td{border-bottom:0}
        .kh-table tbody tr:hover{background:#FDFBF8}
        .kh-table .is-num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
        .kh-order{display:flex;flex-direction:column;gap:.15rem}
        .kh-order strong{font-weight:800;white-space:nowrap}
        .kh-order span{color:var(--muted);font-size:.72rem}
        .kh-meta{display:flex;flex-direction:column;gap:.12rem}
        .kh-meta strong{font-weight:700}
        .kh-meta span{color:var(--muted);font-size:.72rem}
        .kh-items{max-width:28rem}
        .kh-items__summary{display:block;color:var(--ink);font-weight:600;line-height:1.45}
        .kh-items__count{display:block;margin-top:.15rem;color:var(--muted);font-size:.7rem;font-weight:700}
        .kh-badge{display:inline-flex;align-items:center;gap:.3rem;padding:.22rem .55rem;border:1px solid transparent;border-radius:999px;font-size:.68rem;font-weight:800;white-space:nowrap}
        .kh-badge::before{content:"";width:5px;height:5px;border-radius:50%;background:currentColor;opacity:.9}
        .kh-badge--ready{border-color:#BBF7D0;background:#DCFCE7;color:#15803D}
        .kh-badge--completed{border-color:#BFDBFE;background:#DBEAFE;color:#1E40AF}
        .kh-empty{display:flex;flex-direction:column;align-items:center;gap:.35rem;padding:3.5rem 1.5rem;text-align:center;color:var(--muted)}
        .kh-empty__icon{display:flex;align-items:center;justify-content:center;width:64px;height:64px;margin-bottom:.35rem;border-radius:50%;background:var(--brand-soft);color:var(--brand)}
        .kh-empty strong{color:var(--ink);font-size:1.02rem}
        .kh-empty p{margin:0;max-width:42ch;font-size:.84rem}
        .kh-empty .kh-btn{margin-top:.55rem}
        .kh-alert{margin-bottom:1rem;padding:.75rem 1rem;border:1px solid #FECACA;border-radius:10px;background:#FEF2F2;color:#991B1B;font-size:.82rem}
        .kh-alert ul{margin:.25rem 0 0;padding-left:1.1rem}
        @media (max-width:640px){.kh-head h1{font-size:1.4rem}.kh-filter{width:100%}.kh-filter label{flex:1 1 130px}.kh-filter__search{flex:1 1 100%}.kh-filter .kh-btn{flex:1 1 auto}}
        @media print{.kh-filter{display:none}.kh-panel{box-shadow:none}}
    </style>
@endpush

@section('body')
    <div class="kh-page">
        <header class="kh-head">
            <div>
                <p class="eyebrow">Kitchen Display</p>
                <h1>Riwayat Dapur</h1>
                <p class="page-sub">Pesanan yang sudah siap atau selesai diproses. Filter tanggal mengikuti waktu siap/selesai.</p>
            </div>
        </header>

        @if ($errors->any())
            <div class="kh-alert">
                <strong>Filter tidak valid.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="GET" action="{{ route('kitchen.history.index') }}" class="kh-filter">
            <label class="kh-filter__search">
                Cari pesanan
                <input type="search" name="search" value="{{ $search }}" placeholder="Nomor, pelanggan, atau meja" autocomplete="off">
            </label>

            <label>
                Aktivitas dari
                <input type="date" name="from" value="{{ $from?->format('Y-m-d') }}">
            </label>

            <label>
                Aktivitas sampai
                <input type="date" name="to" value="{{ $to?->format('Y-m-d') }}">
            </label>

            <button type="submit" class="kh-btn kh-btn--brand">Terapkan</button>
            <a href="{{ route('kitchen.history.index') }}" class="kh-btn kh-btn--ghost">Reset</a>
        </form>

        <section class="kh-stats" aria-label="Ringkasan riwayat dapur">
            <article class="kh-stat kh-stat--ready">
                <span class="kh-stat__icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 6 9 17l-5-5"/>
                    </svg>
                </span>
                <div>
                    <p class="kh-stat__label">Siap Disajikan</p>
                    <p class="kh-stat__value">{{ number_format($stats['ready'], 0, ',', '.') }}</p>
                </div>
            </article>

            <article class="kh-stat kh-stat--done">
                <span class="kh-stat__icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="m8.5 12 2.3 2.3 4.7-4.8"/>
                    </svg>
                </span>
                <div>
                    <p class="kh-stat__label">Selesai</p>
                    <p class="kh-stat__value">{{ number_format($stats['completed'], 0, ',', '.') }}</p>
                </div>
            </article>

            <article class="kh-stat kh-stat--items">
                <span class="kh-stat__icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 3v18M8 3v18M4 8h4"/>
                        <path d="M14 3h4a2 2 0 0 1 2 2v6a3 3 0 0 1-3 3h0a3 3 0 0 1-3-3V3Z"/>
                        <path d="M17 14v7"/>
                    </svg>
                </span>
                <div>
                    <p class="kh-stat__label">Total Item</p>
                    <p class="kh-stat__value">{{ number_format($stats['items'], 0, ',', '.') }}</p>
                </div>
            </article>
        </section>

        <section class="kh-panel" aria-label="Daftar riwayat pesanan dapur">
            <div class="kh-panel__head">
                <h2>Daftar Riwayat</h2>
                <span>{{ $orders->count() }} pesanan ditampilkan</span>
            </div>

            @if ($orders->isEmpty())
                <div class="kh-empty">
                    <span class="kh-empty__icon" aria-hidden="true">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 3v18M8 3v18M4 8h4"/>
                            <path d="M14 3h4a2 2 0 0 1 2 2v6a3 3 0 0 1-3 3h0a3 3 0 0 1-3-3V3Z"/>
                            <path d="M17 14v7"/>
                        </svg>
                    </span>
                    @if ($from !== null || $to !== null || filled($search))
                        <strong>Tidak ada riwayat pada filter ini</strong>
                        <p>Coba ubah rentang tanggal atau kata kunci pencarian.</p>
                        <a href="{{ route('kitchen.history.index') }}" class="kh-btn kh-btn--ghost">Reset filter</a>
                    @else
                        <strong>Belum ada riwayat</strong>
                        <p>Pesanan yang telah siap atau selesai akan muncul di sini.</p>
                    @endif
                </div>
            @else
                <div class="kh-table-wrap">
                    <table class="kh-table">
                        <thead>
                            <tr>
                                <th scope="col">Pesanan</th>
                                <th scope="col">Meja</th>
                                <th scope="col">Pelanggan</th>
                                <th scope="col">Item</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aktivitas</th>
                                <th scope="col" class="is-num">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                @php
                                    $statusLabel = $order->status === 'ready' ? 'Siap Disajikan' : 'Selesai';
                                    $itemSummary = $order->items
                                        ->take(3)
                                        ->map(fn ($item): string => $item->quantity.'x '.$item->menu_name)
                                        ->join(', ');
                                    $extraItems = max(0, $order->items->count() - 3);
                                    $displayTime = $order->completed_at ?? $order->updated_at;
                                @endphp

                                <tr>
                                    <td>
                                        <div class="kh-order">
                                            <strong>{{ $order->number }}</strong>
                                            <span>Dibuat {{ $order->created_at?->format('H:i') }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="kh-meta">
                                            <strong>{{ $order->table?->number ?? '-' }}</strong>
                                            <span>Meja</span>
                                        </div>
                                    </td>
                                    <td>{{ $order->customer_name ?: 'Tamu' }}</td>
                                    <td>
                                        <div class="kh-items">
                                            <span class="kh-items__summary">
                                                {{ $itemSummary ?: 'Tidak ada item' }}{{ $extraItems > 0 ? ' +'.$extraItems.' item lain' : '' }}
                                            </span>
                                            <span class="kh-items__count">{{ $order->items->sum('quantity') }} item total</span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="kh-badge kh-badge--{{ $order->status }}">{{ $statusLabel }}</span>
                                    </td>
                                    <td>
                                        <div class="kh-meta">
                                            <strong>{{ $displayTime?->format('H:i') ?? '-' }}</strong>
                                            <span>{{ $displayTime?->format('d M Y') ?? '-' }}</span>
                                        </div>
                                    </td>
                                    <td class="is-num">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
