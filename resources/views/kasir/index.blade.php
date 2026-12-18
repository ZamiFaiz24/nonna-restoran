@extends('layouts.admin')

@section('title', 'Panel Kasir')

@php
    $avatarPalette = [
        ['#FDE8E4', '#B42318'],
        ['#FEF3C7', '#92400E'],
        ['#DBEAFE', '#1E40AF'],
        ['#DCFCE7', '#15803D'],
        ['#F3E8FF', '#6B21A8'],
    ];
@endphp

@push('head')
    <style>
        .kasir-page{display:flex;flex-direction:column;gap:1.35rem}
        .kasir-head{display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:1rem}
        .kasir-head h1{margin:0;font-size:1.6rem;font-weight:800;letter-spacing:-.02em}
        .kasir-head .page-sub{margin:.35rem 0 0;color:var(--muted);font-size:.88rem}
        .kasir-head__actions{display:flex;align-items:center;gap:.55rem;flex-wrap:wrap}
        .date-chip{display:inline-flex;align-items:center;gap:.45rem;padding:.5rem .85rem;border:1px solid var(--line);border-radius:999px;background:#FFFFFF;color:var(--ink);font-size:.8rem;font-weight:700;font-variant-numeric:tabular-nums;white-space:nowrap}
        .date-chip svg{color:var(--muted)}
        .kasir-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:.85rem}
        .kasir-stat{display:flex;align-items:center;gap:.85rem;padding:1rem 1.1rem;border:1px solid var(--line);border-radius:14px;background:var(--surface-muted)}
        .kasir-stat__icon{display:inline-flex;align-items:center;justify-content:center;flex:0 0 auto;width:40px;height:40px;border-radius:12px;background:#FFFFFF;border:1px solid var(--line);color:var(--muted)}
        .kasir-stat--warn .kasir-stat__icon{background:#FFFBEB;border-color:#FDE68A;color:#92400E}
        .kasir-stat--brand .kasir-stat__icon{background:var(--brand-soft);border-color:#F0D6C8;color:var(--brand)}
        .kasir-stat--basil .kasir-stat__icon{background:#F0FDF4;border-color:#BBF7D0;color:var(--basil)}
        .kasir-stat--ink .kasir-stat__icon{background:#F5F5F4;border-color:var(--line);color:var(--ink)}
        .kasir-stat__label{margin:0;color:var(--muted);font-size:.7rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase}
        .kasir-stat__value{margin:.2rem 0 0;font-size:1.5rem;font-weight:800;line-height:1}
        .orders-panel{border:1px solid var(--line);border-radius:16px;background:#FFFFFF;overflow:hidden}
        .orders-toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem;padding:1rem 1.15rem;border-bottom:1px solid var(--line)}
        .orders-toolbar__left{display:flex;align-items:center;gap:.55rem;flex-wrap:wrap}
        .orders-toolbar h2{margin:0;font-size:1rem;font-weight:800;letter-spacing:-.01em}
        .orders-count{padding:.15rem .5rem;border-radius:999px;background:var(--surface-muted);border:1px solid var(--line);color:var(--muted);font-size:.7rem;font-weight:800}
        .orders-search{display:flex;align-items:center;gap:.4rem;flex-wrap:wrap}
        .orders-search input{min-width:230px;padding:.45rem .7rem;border:1px solid var(--line-strong);border-radius:999px;background:#FFFFFF;color:var(--ink);font:inherit;font-size:.78rem}
        .orders-search input:focus{outline:2px solid var(--brand-soft);outline-offset:1px;border-color:var(--brand)}
        .orders-filterbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.65rem;padding:.7rem 1.15rem;border-bottom:1px solid var(--line);background:#FDFBF8}
        .status-tabs{display:flex;gap:.35rem;overflow-x:auto;scrollbar-width:none;padding-bottom:1px}
        .status-tabs::-webkit-scrollbar{display:none}
        .status-tab{display:inline-flex;align-items:center;gap:.35rem;padding:.4rem .8rem;border:1px solid var(--line-strong);border-radius:999px;background:#FFFFFF;color:var(--muted);font:inherit;font-size:.74rem;font-weight:700;white-space:nowrap;text-decoration:none;cursor:pointer;transition:background-color .15s ease,color .15s ease,border-color .15s ease}
        .status-tab:hover{border-color:#D8CBBC;color:var(--ink);background:var(--surface-muted)}
        .status-tab.is-active{border-color:var(--brand);background:var(--brand);color:#FFFFFF}
        .status-tab span{font-size:.66rem;font-weight:800;opacity:.75}
        .filter-note{color:var(--muted);font-size:.74rem;font-weight:600}
        .orders-table-wrap{max-height:min(60vh,720px);overflow:auto}
        .orders-table{width:100%;min-width:960px;border-collapse:separate;border-spacing:0;font-size:.87rem}
        .orders-table th{position:sticky;top:0;z-index:1;padding:.75rem 1rem;background:#FBF8F4;color:var(--muted);font-size:.68rem;font-weight:800;letter-spacing:.07em;text-align:left;text-transform:uppercase;white-space:nowrap;border-bottom:1px solid var(--line)}
        .orders-table td{padding:.8rem 1rem;border-bottom:1px solid #F4F0EA;vertical-align:middle}
        .orders-table tbody tr:last-child td{border-bottom:0}
        .orders-table tbody tr{transition:background-color .15s ease}
        .orders-table tbody tr:hover{background:#FDFBF8}
        .orders-table th:last-child,.orders-table td:last-child{text-align:right}
        .order-id{font-weight:800;font-size:.9rem;letter-spacing:.01em}
        .order-time{display:block;margin-top:.15rem;color:var(--muted);font-size:.72rem}
        .customer{display:flex;align-items:center;gap:.55rem;min-width:0}
        .customer__avatar{display:inline-flex;align-items:center;justify-content:center;flex:0 0 auto;width:30px;height:30px;border-radius:50%;font-size:.75rem;font-weight:800;text-transform:uppercase}
        .customer__name{font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:18ch}
        .table-number{display:inline-flex;align-items:center;justify-content:center;min-width:2.4rem;padding:.2rem .55rem;border:1px solid var(--line);border-radius:8px;background:var(--surface-muted);color:var(--ink);font-size:.76rem;font-weight:800}
        .item-count{color:var(--muted);font-size:.78rem;font-weight:700;white-space:nowrap}
        .order-total{font-weight:800;white-space:nowrap}
        .badge{display:inline-flex;align-items:center;gap:.35rem;padding:.25rem .55rem;border:1px solid transparent;border-radius:999px;font-size:.69rem;font-weight:800;white-space:nowrap}
        .badge::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor;opacity:.9}
        .badge--warn{border-color:#FDE68A;background:#FEF3C7;color:#92400E}
        .badge--info{border-color:#BFDBFE;background:#DBEAFE;color:#1E40AF}
        .badge--success{border-color:#BBF7D0;background:#DCFCE7;color:#15803D}
        .badge--danger{border-color:#FECACA;background:#FEE2E2;color:#991B1B}
        .badge--muted{border-color:var(--line);background:#F5F5F4;color:#57534E}
        .row-actions{display:flex;align-items:center;flex-wrap:wrap;gap:.4rem;justify-content:flex-end}
        .row-actions form{margin:0}
        .btn{display:inline-flex;align-items:center;justify-content:center;gap:.3rem;padding:.42rem .8rem;border:1px solid transparent;border-radius:999px;font:inherit;font-size:.76rem;font-weight:800;line-height:1.2;white-space:nowrap;text-decoration:none;cursor:pointer;transition:background-color .15s ease,border-color .15s ease,color .15s ease,transform .15s ease}
        .btn:active{transform:translateY(1px)}
        .btn--brand{background:var(--brand);color:#FFFFFF;box-shadow:0 6px 14px rgba(194,65,12,.22)}
        .btn--brand:hover{background:var(--brand-strong)}
        .btn--success{background:var(--basil);color:#FFFFFF;box-shadow:0 6px 14px rgba(21,128,61,.2)}
        .btn--success:hover{background:#166534}
        .btn--danger{border-color:#FCA5A5;background:#FEF2F2;color:#991B1B}
        .btn--danger:hover{background:#FEE2E2}
        .btn--ghost{border-color:var(--line-strong);background:#FFFFFF;color:var(--ink)}
        .btn--ghost:hover{background:var(--surface-muted)}
        .btn:focus-visible,.status-tab:focus-visible{outline:2px solid var(--brand);outline-offset:2px}
        .row-hint{color:var(--muted);font-size:.74rem;white-space:nowrap}
        .orders-empty{display:flex;flex-direction:column;align-items:center;gap:.35rem;padding:3.5rem 1.5rem;text-align:center;color:var(--muted)}
        .orders-empty__icon{display:flex;align-items:center;justify-content:center;width:64px;height:64px;margin-bottom:.4rem;border-radius:50%;background:var(--brand-soft);color:var(--brand)}
        .orders-empty strong{color:var(--ink);font-size:1.05rem}
        .orders-empty p{margin:0;max-width:40ch;font-size:.86rem}
        .filter-empty{padding:2.5rem 1rem;text-align:center;color:var(--muted);font-size:.86rem}
        @media (max-width:900px){.kasir-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media (max-width:767.98px){.orders-table-wrap{max-height:none}.orders-toolbar{align-items:flex-start;flex-direction:column}.orders-search{width:100%}.orders-search input{flex:1;min-width:0}.row-actions{justify-content:flex-start}}
        @media (max-width:520px){.kasir-stats{grid-template-columns:1fr}.orders-toolbar__left{flex-wrap:wrap}.orders-filterbar{align-items:flex-start;flex-direction:column}}
        @media print{.status-tabs,.row-actions{display:none!important}.orders-table-wrap{max-height:none}.orders-panel{box-shadow:none}}
    </style>
@endpush

@section('body')
    <div class="kasir-page">
        <header class="kasir-head">
            <div>
                <p class="eyebrow">Front of House</p>
                <h1>Pesanan</h1>
                <p class="page-sub">Konfirmasi pesanan, catat pembayaran, dan selesaikan transaksi.</p>
            </div>

            <div class="kasir-head__actions">
                <a href="{{ route('kasir.bills.index') }}" class="btn btn--ghost">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 2h12a1 1 0 0 1 1 1v18l-3-2-2 2-2-2-2 2-3-2V3a1 1 0 0 1 1-1Z"/>
                        <path d="M9 7h6M9 11h6M9 15h4"/>
                    </svg>
                    Tagihan Meja
                </a>

                <span class="date-chip">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="16" rx="2"/>
                        <path d="M8 3v4M16 3v4M3 10h18"/>
                    </svg>
                    <span data-kasir-clock>{{ now()->format('d M Y H:i') }}</span>
                </span>
            </div>
        </header>

        <section class="kasir-stats" aria-label="Ringkasan pesanan">
            <article class="kasir-stat kasir-stat--warn">
                <span class="kasir-stat__icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </span>
                <div>
                    <p class="kasir-stat__label">Menunggu</p>
                    <p class="kasir-stat__value">{{ $stats['pending'] }}</p>
                </div>
            </article>

            <article class="kasir-stat kasir-stat--brand">
                <span class="kasir-stat__icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 12h4l3 8 4-16 3 8h4"/>
                    </svg>
                </span>
                <div>
                    <p class="kasir-stat__label">Berjalan</p>
                    <p class="kasir-stat__value">{{ $stats['active'] }}</p>
                </div>
            </article>

            <article class="kasir-stat kasir-stat--basil">
                <span class="kasir-stat__icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 6 9 17l-5-5"/>
                    </svg>
                </span>
                <div>
                    <p class="kasir-stat__label">Siap Disajikan</p>
                    <p class="kasir-stat__value">{{ $stats['ready'] }}</p>
                </div>
            </article>

            <article class="kasir-stat kasir-stat--ink">
                <span class="kasir-stat__icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/>
                        <path d="M3 10h18M7 15h4"/>
                    </svg>
                </span>
                <div>
                    <p class="kasir-stat__label">Belum Dibayar</p>
                    <p class="kasir-stat__value">{{ $stats['unpaid'] }}</p>
                </div>
            </article>
        </section>

        <section class="orders-panel" aria-label="Daftar pesanan kasir">
            <div class="orders-toolbar">
                <div class="orders-toolbar__left">
                    <h2>Daftar Pesanan</h2>
                    <span class="orders-count">
                        @if ($activeStatus === 'all' && $search === '')
                            {{ $allOrders->count() }} total
                        @else
                            {{ $orders->count() }} dari {{ $allOrders->count() }}
                        @endif
                    </span>
                </div>

                <form class="orders-search" method="GET" action="{{ route('kasir.index') }}">
                    @if ($activeStatus !== 'all')
                        <input type="hidden" name="status" value="{{ $activeStatus }}">
                    @endif
                    <input type="search" name="q" value="{{ $search }}" placeholder="Cari order, tamu, atau meja" aria-label="Cari pesanan">
                    <button type="submit" class="btn btn--ghost">Cari</button>
                    @if ($activeStatus !== 'all' || $search !== '')
                        <a href="{{ route('kasir.index') }}" class="btn btn--ghost">Reset</a>
                    @endif
                </form>
            </div>

            <div class="orders-filterbar">
                <div class="status-tabs" role="group" aria-label="Filter status pesanan">
                    @foreach ([
                        'all' => 'Semua',
                        'pending' => 'Menunggu',
                        'confirmed' => 'Dikonfirmasi',
                        'preparing' => 'Diproses',
                        'ready' => 'Siap',
                        'completed' => 'Selesai',
                    ] as $filterKey => $filterLabel)
                        @php
                            $tabQuery = [];

                            if ($filterKey !== 'all') {
                                $tabQuery['status'] = $filterKey;
                            }

                            if ($search !== '') {
                                $tabQuery['q'] = $search;
                            }
                        @endphp
                        <a href="{{ route('kasir.index', $tabQuery) }}"
                           class="status-tab {{ $activeStatus === $filterKey ? 'is-active' : '' }}">
                            {{ $filterLabel }}
                            <span>{{ $filterCounts[$filterKey] }}</span>
                        </a>
                    @endforeach
                </div>

                @if ($search !== '')
                    <span class="filter-note">Pencarian: &ldquo;{{ $search }}&rdquo;</span>
                @endif
            </div>

            @if ($orders->isEmpty())
                <div class="orders-empty">
                    <span class="orders-empty__icon" aria-hidden="true">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 2h12a1 1 0 0 1 1 1v18l-3-2-2 2-2-2-2 2-3-2V3a1 1 0 0 1 1-1Z"/>
                            <path d="M9 7h6M9 11h6M9 15h4"/>
                        </svg>
                    </span>

                    @if ($allOrders->isEmpty())
                        <strong>Belum ada pesanan</strong>
                        <p>Pesanan baru dari pelanggan akan muncul otomatis di sini. Anda bisa memantau status meja dari halaman ini.</p>
                    @else
                        <strong>Tidak ada pesanan pada filter ini</strong>
                        <p>Coba pilih status lain atau bersihkan kata kunci pencarian.</p>
                        <a href="{{ route('kasir.index') }}" class="btn btn--ghost">Tampilkan semua pesanan</a>
                    @endif
                </div>
            @else
                <div class="orders-table-wrap">
                    <table class="orders-table">
                        <thead>
                            <tr>
                                <th scope="col">Pesanan</th>
                                <th scope="col">Pelanggan</th>
                                <th scope="col">Meja</th>
                                <th scope="col">Item</th>
                                <th scope="col">Total</th>
                                <th scope="col">Status</th>
                                <th scope="col">Pembayaran</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                @php
                                    $statusLabel = match ($order->status) {
                                        'pending' => 'Menunggu',
                                        'confirmed' => 'Dikonfirmasi',
                                        'preparing' => 'Diproses',
                                        'ready' => 'Siap',
                                        'completed' => 'Selesai',
                                        'cancelled' => 'Dibatalkan',
                                        default => ucfirst((string) $order->status),
                                    };

                                    $statusClass = match ($order->status) {
                                        'pending' => 'badge--warn',
                                        'confirmed' => 'badge--info',
                                        'preparing' => 'badge--info',
                                        'ready' => 'badge--success',
                                        'completed' => 'badge--muted',
                                        'cancelled' => 'badge--danger',
                                        default => 'badge--muted',
                                    };

                                    $paymentLabel = match ($order->payment_status) {
                                        'paid' => 'Lunas',
                                        'refunded' => 'Dikembalikan',
                                        default => 'Belum Dibayar',
                                    };

                                    $paymentClass = match ($order->payment_status) {
                                        'paid' => 'badge--success',
                                        'refunded' => 'badge--info',
                                        default => 'badge--warn',
                                    };

                                    $customerName = $order->customer_name ?: 'Tamu';
                                    [$avatarBg, $avatarFg] = $avatarPalette[abs(crc32($customerName)) % count($avatarPalette)];
                                @endphp

                                <tr data-status="{{ $order->status }}">
                                    <td>
                                        <span class="order-id">{{ $order->number }}</span>
                                        <span class="order-time">{{ $order->created_at?->format('H:i') }} &middot; {{ $order->created_at?->format('d M Y') }}</span>
                                    </td>
                                    <td>
                                        <div class="customer">
                                            <span class="customer__avatar"
                                                  style="background-color: {{ $avatarBg }}; color: {{ $avatarFg }};"
                                                  aria-hidden="true">
                                                {{ mb_strtoupper(mb_substr($customerName, 0, 1)) }}
                                            </span>
                                            <span class="customer__name">{{ $customerName }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="table-number">{{ $order->table?->number ?? '-' }}</span>
                                    </td>
                                    <td>
                                        <span class="item-count">{{ $order->items->sum('quantity') }} item</span>
                                    </td>
                                    <td>
                                        <span class="order-total">Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                                    </td>
                                    <td>
                                        <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
                                    </td>
                                    <td>
                                        <span class="badge {{ $paymentClass }}">{{ $paymentLabel }}</span>
                                    </td>
                                    <td>
                                        <div class="row-actions">
                                            @if ($order->table_session_id !== null)
                                                @switch($order->status)
                                                    @case('pending')
                                                        <form method="POST" action="{{ route('kasir.order.confirm', $order) }}">
                                                            @csrf
                                                            @method('POST')
                                                            <button type="submit" class="btn btn--brand">Konfirmasi</button>
                                                        </form>

                                                        @if ($order->tableSession?->bill)
                                                            <span class="row-hint">Tagihan sudah diminta</span>
                                                        @else
                                                            <form method="POST" action="{{ route('kasir.order.cancel', $order) }}"
                                                                  onsubmit="return confirm('Batalkan pesanan ini? Tindakan ini tidak dapat diurungkan.');">
                                                                @csrf
                                                                @method('POST')
                                                                <input type="hidden" name="cancel_reason" value="Dibatalkan oleh kasir">
                                                                <button type="submit" class="btn btn--danger">Batalkan</button>
                                                            </form>
                                                        @endif
                                                        @break

                                                    @case('confirmed')
                                                        @if ($order->tableSession?->bill)
                                                            <span class="row-hint">Tagihan sudah diminta</span>
                                                        @else
                                                            <form method="POST" action="{{ route('kasir.order.cancel', $order) }}"
                                                                  onsubmit="return confirm('Batalkan pesanan ini? Tindakan ini tidak dapat diurungkan.');">
                                                                @csrf
                                                                @method('POST')
                                                                <input type="hidden" name="cancel_reason" value="Dibatalkan oleh kasir">
                                                                <button type="submit" class="btn btn--danger">Batalkan</button>
                                                            </form>
                                                        @endif
                                                        <span class="row-hint">Menunggu dapur</span>
                                                        @break

                                                    @case('preparing')
                                                        <span class="row-hint">Disiapkan dapur</span>
                                                        @break

                                                    @case('ready')
                                                        @if ($order->tableSession?->bill)
                                                            <a href="{{ route('kasir.bills.show', $order->tableSession->bill) }}"
                                                               class="btn btn--brand">Lihat Tagihan</a>
                                                        @else
                                                            <span class="row-hint">Menunggu tagihan</span>
                                                        @endif
                                                        @break

                                                    @case('completed')
                                                        <span class="row-hint">{{ $order->completed_at?->format('H:i') }} selesai</span>
                                                        @break

                                                    @default
                                                        <span class="row-hint">&mdash;</span>
                                                @endswitch
                                            @else
                                                @switch($order->status)
                                                    @case('pending')
                                                        <form method="POST" action="{{ route('kasir.order.confirm', $order) }}">
                                                            @csrf
                                                            @method('POST')
                                                            <button type="submit" class="btn btn--brand">Konfirmasi</button>
                                                        </form>

                                                        <form method="POST" action="{{ route('kasir.order.cancel', $order) }}"
                                                              onsubmit="return confirm('Batalkan pesanan ini? Tindakan ini tidak dapat diurungkan.');">
                                                            @csrf
                                                            @method('POST')
                                                            <input type="hidden" name="cancel_reason" value="Dibatalkan oleh kasir">
                                                            <button type="submit" class="btn btn--danger">Batalkan</button>
                                                        </form>
                                                        @break

                                                    @case('confirmed')
                                                        @if ($order->canBePaid())
                                                            <form method="POST" action="{{ route('kasir.order.pay', $order) }}">
                                                                @csrf
                                                                @method('POST')
                                                                <button type="submit" class="btn btn--success">Bayar</button>
                                                            </form>
                                                        @endif

                                                        <form method="POST" action="{{ route('kasir.order.cancel', $order) }}"
                                                              onsubmit="return confirm('Batalkan pesanan ini? Tindakan ini tidak dapat diurungkan.');">
                                                            @csrf
                                                            @method('POST')
                                                            <input type="hidden" name="cancel_reason" value="Dibatalkan oleh kasir">
                                                            <button type="submit" class="btn btn--danger">Batalkan</button>
                                                        </form>
                                                        @break

                                                    @case('preparing')
                                                        @if ($order->canBePaid())
                                                            <form method="POST" action="{{ route('kasir.order.pay', $order) }}">
                                                                @csrf
                                                                @method('POST')
                                                                <button type="submit" class="btn btn--success">Bayar</button>
                                                            </form>
                                                        @endif
                                                        <span class="row-hint">Disiapkan dapur</span>
                                                        @break

                                                    @case('ready')
                                                        @if ($order->canBePaid())
                                                            <form method="POST" action="{{ route('kasir.order.pay', $order) }}">
                                                                @csrf
                                                                @method('POST')
                                                                <button type="submit" class="btn btn--success">Bayar</button>
                                                            </form>
                                                        @elseif ($order->canBeCompleted())
                                                            <form method="POST" action="{{ route('kasir.order.complete', $order) }}">
                                                                @csrf
                                                                @method('POST')
                                                                <button type="submit" class="btn btn--success">Selesaikan</button>
                                                            </form>
                                                        @else
                                                            <span class="row-hint">Menunggu pembayaran</span>
                                                        @endif
                                                        @break

                                                    @case('completed')
                                                        <span class="row-hint">{{ $order->completed_at?->format('H:i') }} selesai</span>
                                                        @break

                                                    @default
                                                        <span class="row-hint">&mdash;</span>
                                                @endswitch
                                            @endif
                                        </div>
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

@push('scripts')
    <script>
        (function () {
            var clock = document.querySelector('[data-kasir-clock]');

            var renderClock = function () {
                if (!clock) {
                    return;
                }

                clock.textContent = new Intl.DateTimeFormat('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                }).format(new Date());
            };

            renderClock();
            window.setInterval(renderClock, 30000);
        })();
    </script>
@endpush
