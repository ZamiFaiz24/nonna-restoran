@extends('layouts.admin')

@section('title', 'Dashboard')

@section('body')
<header>
    <h1 class="page-title">Dashboard</h1>
    <p class="page-subtitle">Ringkasan pesanan restoran.</p>
</header>

<div class="mon-page">
    <section class="stats-grid" aria-label="Statistik pesanan">
        <article class="stat-card">
            <p class="stat-card__label">Total Pesanan</p>
            <p class="stat-card__value">{{ number_format($stats['total_orders'], 0, ',', '.') }}</p>
        </article>

        <article class="stat-card">
            <p class="stat-card__label">Pending</p>
            <p class="stat-card__value">{{ number_format($stats['pending_orders'], 0, ',', '.') }}</p>
        </article>

        <article class="stat-card">
            <p class="stat-card__label">Pesanan Aktif</p>
            <p class="stat-card__value">{{ number_format($stats['active_orders'], 0, ',', '.') }}</p>
        </article>

        <article class="stat-card">
            <p class="stat-card__label">Booking Pending</p>
            <p class="stat-card__value">{{ number_format($stats['pending_bookings'], 0, ',', '.') }}</p>
        </article>

        <article class="stat-card">
            <p class="stat-card__label">Lunas</p>
            <p class="stat-card__value">{{ number_format($stats['paid_orders'], 0, ',', '.') }}</p>
        </article>

        <article class="stat-card stat-card--brand">
            <p class="stat-card__label">Omzet Lunas</p>
            <p class="stat-card__value">Rp {{ number_format($stats['total_revenue'], 0, ',', '.') }}</p>
        </article>
    </section>

    <section class="mon-stats" aria-label="Ringkasan operasional">
        <article class="mon-stat">
            <p class="mon-stat__label">Antrean Dapur</p>
            <p class="mon-stat__value">{{ number_format($kitchenCount, 0, ',', '.') }}</p>
        </article>

        <article class="mon-stat">
            <p class="mon-stat__label">Tagihan Berjalan</p>
            <p class="mon-stat__value">{{ number_format($openBillCount, 0, ',', '.') }}</p>
        </article>

        <article class="mon-stat">
            <p class="mon-stat__label">Meja Terisi</p>
            <p class="mon-stat__value">{{ number_format($tablesOccupied, 0, ',', '.') }}</p>
        </article>

        <article class="mon-stat">
            <p class="mon-stat__label">Meja Tersedia</p>
            <p class="mon-stat__value">{{ number_format($tablesAvailable, 0, ',', '.') }}</p>
        </article>

        <article class="mon-stat mon-stat--brand">
            <p class="mon-stat__label">Omzet Hari Ini</p>
            <p class="mon-stat__value">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</p>
        </article>
    </section>

    <section class="mon-card" aria-label="Antrean dapur">
        <div class="mon-card__head">
            <div>
                <h2 class="mon-card__title">Antrean Dapur</h2>
                <p class="mon-card__meta">{{ $kitchenCount }} pesanan menunggu diproses</p>
            </div>
        </div>

        @if ($kitchenQueue->isEmpty())
        <div class="mon-empty">Tidak ada antrean</div>
        @else
        <div class="mon-table-wrap">
            <table class="mon-table">
                <thead>
                    <tr>
                        <th>Nomor Pesanan</th>
                        <th>Meja</th>
                        <th class="is-num">Jumlah Item</th>
                        <th>Status</th>
                        <th>Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($kitchenQueue as $order)
                    <tr>
                        <td><strong>{{ $order->number }}</strong></td>
                        <td>{{ $order->table?->number ?? '-' }}</td>
                        <td class="is-num">{{ $order->items->sum('quantity') }}</td>
                        <td>
                            <span class="mon-badge {{ $order->status === 'preparing' ? 'mon-badge--warn' : 'mon-badge--info' }}">
                                {{ $order->status === 'confirmed' ? 'Dikonfirmasi' : 'Diproses' }}
                            </span>
                        </td>
                        <td>{{ $order->created_at?->format('H:i') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </section>

    <section class="mon-card" aria-label="Tagihan berjalan">
        <div class="mon-card__head">
            <div>
                <h2 class="mon-card__title">Tagihan Berjalan</h2>
                <p class="mon-card__meta">{{ $openBillCount }} tagihan menunggu pembayaran</p>
            </div>
        </div>

        @if ($openBills->isEmpty())
        <div class="mon-empty">Tidak ada tagihan berjalan</div>
        @else
        <div class="mon-table-wrap">
            <table class="mon-table">
                <thead>
                    <tr>
                        <th>Meja</th>
                        <th class="is-num">Total</th>
                        <th>Diminta Sejak</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($openBills as $bill)
                    <tr>
                        <td><strong>Meja {{ $bill->tableSession?->table?->number ?? '-' }}</strong></td>
                        <td class="is-num">Rp {{ number_format($bill->total, 0, ',', '.') }}</td>
                        <td>{{ $bill->requested_at?->format('d M Y H:i') }}</td>
                        <td>
                            <a class="mon-btn mon-btn--brand" href="{{ route('kasir.bills.show', $bill) }}">Lihat</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </section>

    <section class="mon-card" aria-label="Daftar meja">
        <div class="mon-card__head">
            <div>
                <h2 class="mon-card__title">Daftar Meja</h2>
                <p class="mon-card__meta">{{ $tablesOccupied }} terisi &middot; {{ $tablesAvailable }} tersedia</p>
            </div>
        </div>

        @if ($tables->isEmpty())
        <div class="mon-empty">Belum ada meja</div>
        @else
        <div class="mon-table-wrap">
            <table class="mon-table">
                <thead>
                    <tr>
                        <th>Nomor Meja</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tables as $table)
                    <tr>
                        <td><strong>{{ $table->number }}</strong></td>
                        <td>
                            @if ($table->status === 'occupied')
                            <span class="badge badge--warn">Terisi</span>
                            @elseif ($table->status === 'available')
                            <span class="badge badge--success">Tersedia</span>
                            @else
                            <span class="badge badge--info">{{ ucfirst($table->status) }}</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </section>

    <section class="mon-card" aria-label="Pesanan terbaru">
        <div class="mon-card__head">
            <div>
                <h2 class="mon-card__title">Pesanan Terbaru</h2>
                <p class="mon-card__meta">8 pesanan terakhir</p>
            </div>
        </div>

        @if ($recentOrders->isEmpty())
        <div class="mon-empty">Belum ada pesanan</div>
        @else
        <div class="mon-table-wrap">
            <table class="mon-table">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Meja</th>
                        <th>Pelanggan</th>
                        <th class="is-num">Total</th>
                        <th>Status</th>
                        <th>Dibuat</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentOrders as $order)
                    <tr>
                        <td><strong>{{ $order->number }}</strong></td>
                        <td>{{ $order->table?->number ?? '-' }}</td>
                        <td>{{ $order->customer_name ?: '-' }}</td>
                        <td class="is-num">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                        <td><span class="mon-badge mon-badge--muted">{{ ucfirst($order->status) }}</span></td>
                        <td>{{ $order->created_at?->format('d M Y H:i') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </section>

    <section class="mon-card" aria-label="Pintasan">
        <div class="mon-card__head">
            <h2 class="mon-card__title">Pintasan</h2>
        </div>
        <div class="mon-panel__body">
            <div class="mon-presets">
                <a class="mon-preset" href="{{ route('admin.menus.index') }}">Menu</a>
                <a class="mon-preset" href="{{ route('admin.tables.index') }}">Meja</a>
                <a class="mon-preset" href="{{ route('admin.reports.index') }}">Laporan</a>
                <a class="mon-preset" href="{{ route('admin.users.index') }}">Pengguna</a>
                <a class="mon-preset" href="{{ route('kasir.index') }}">Kasir</a>
            </div>
        </div>
    </section>
</div>
@endsection