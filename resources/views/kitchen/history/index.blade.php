@extends('layouts.admin')

@section('title', 'Riwayat Dapur')

@section('body-class', 'body--kitchen')

@push('head')
    @vite('resources/css/kitchen-history-index.css')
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
