@extends('layouts.admin')

@section('title', 'Monitoring Pesanan')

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

        $preserved = request()->except(['period', 'from', 'to', 'page']);
    @endphp

    <div class="mon-page">
        <header class="mon-head">
            <div>
                <p class="mon-eyebrow">Admin</p>
                <h1 class="mon-title">Monitoring Pesanan</h1>
                <p class="mon-sub">Pantau riwayat dan status pesanan tanpa mengubah data operasional.</p>
            </div>

            <span class="mon-readonly">Read-only</span>
        </header>

        <div class="mon-presets" aria-label="Preset periode pesanan">
            @foreach ($periodOptions as $key => $label)
                <a href="{{ route('admin.orders.index', array_merge($preserved, ['period' => $key])) }}"
                   class="mon-preset {{ $period === $key ? 'is-active' : '' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.orders.index') }}" class="mon-filter">
            <input type="hidden" name="period" value="custom">

            <label class="mon-field">
                Dari
                <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="mon-input">
            </label>

            <label class="mon-field">
                Sampai
                <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="mon-input">
            </label>

            <label class="mon-field">
                Status
                <select name="status" class="mon-input">
                    <option value="">Semua Status</option>
                    @foreach ($statusLabels as $key => $label)
                        <option value="{{ $key }}" @selected(($validated['status'] ?? '') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label class="mon-field">
                Pembayaran
                <select name="payment_status" class="mon-input">
                    <option value="">Semua Pembayaran</option>
                    @foreach ($paymentLabels as $key => $label)
                        <option value="{{ $key }}" @selected(($validated['payment_status'] ?? '') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label class="mon-field mon-field--grow">
                Cari
                <input type="search"
                       name="search"
                       value="{{ $validated['search'] ?? '' }}"
                       placeholder="Nomor pesanan atau nama pelanggan"
                       class="mon-input">
            </label>

            <button type="submit" class="mon-btn mon-btn--brand">Terapkan</button>
            <a href="{{ route('admin.orders.index') }}" class="mon-btn mon-btn--ghost">Reset</a>
        </form>

        <section class="mon-stats" aria-label="Ringkasan pesanan">
            <article class="mon-stat">
                <p class="mon-stat__label">Total Pesanan</p>
                <p class="mon-stat__value">{{ number_format($stats['total'], 0, ',', '.') }}</p>
                <p class="mon-stat__note">{{ $from->format('d M Y') }} &ndash; {{ $to->format('d M Y') }}</p>
            </article>

            <article class="mon-stat">
                <p class="mon-stat__label">Aktif</p>
                <p class="mon-stat__value">{{ number_format($stats['active'], 0, ',', '.') }}</p>
                <p class="mon-stat__note">Menunggu sampai siap</p>
            </article>

            <article class="mon-stat">
                <p class="mon-stat__label">Selesai</p>
                <p class="mon-stat__value">{{ number_format($stats['completed'], 0, ',', '.') }}</p>
                <p class="mon-stat__note">Pesanan tuntas</p>
            </article>

            <article class="mon-stat mon-stat--brand">
                <p class="mon-stat__label">Dibatalkan</p>
                <p class="mon-stat__value">{{ number_format($stats['cancelled'], 0, ',', '.') }}</p>
                <p class="mon-stat__note">Tidak termasuk pendapatan</p>
            </article>
        </section>

        <section class="mon-card" aria-label="Daftar pesanan">
            <div class="mon-card__head">
                <div>
                    <h2 class="mon-card__title">Daftar Pesanan</h2>
                    <p class="mon-card__meta">
                        {{ number_format($orders->total(), 0, ',', '.') }} data
                        &middot; {{ $from->format('d M Y') }} &ndash; {{ $to->format('d M Y') }}
                    </p>
                </div>
            </div>

            @if ($orders->isEmpty())
                <div class="mon-empty">Tidak ada pesanan pada filter ini.</div>
            @else
                <div class="mon-table-wrap">
                    <table class="mon-table">
                        <thead>
                            <tr>
                                <th scope="col">Pesanan</th>
                                <th scope="col">Pelanggan</th>
                                <th scope="col">Meja</th>
                                <th scope="col" class="is-num">Item</th>
                                <th scope="col" class="is-num">Total</th>
                                <th scope="col">Status</th>
                                <th scope="col">Pembayaran</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                @php
                                    $statusLabel = $statusLabels[$order->status] ?? ucfirst((string) $order->status);
                                    $statusClass = $statusClasses[$order->status] ?? 'muted';
                                    $paymentLabel = $paymentLabels[$order->payment_status] ?? ucfirst((string) $order->payment_status);
                                    $paymentClass = $paymentClasses[$order->payment_status] ?? 'muted';
                                @endphp

                                <tr>
                                    <td>
                                        <strong>{{ $order->number }}</strong>
                                        <span class="mon-subtext">{{ $order->created_at?->format('d M Y H:i') }}</span>
                                    </td>
                                    <td>{{ $order->customer_name ?: 'Tamu' }}</td>
                                    <td>{{ $order->table?->number ?? '-' }}</td>
                                    <td class="is-num">{{ $order->items->sum('quantity') }}</td>
                                    <td class="is-num">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                                    <td>
                                        <span class="mon-badge mon-badge--{{ $statusClass }}">{{ $statusLabel }}</span>
                                    </td>
                                    <td>
                                        <span class="mon-badge mon-badge--{{ $paymentClass }}">{{ $paymentLabel }}</span>
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.orders.show', $order) }}" class="mon-link">Lihat</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @include('admin.partials.pagination', ['paginator' => $orders])
            @endif
        </section>
    </div>
@endsection
