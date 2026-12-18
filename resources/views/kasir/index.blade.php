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
    @vite('resources/css/kasir-index.css')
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
