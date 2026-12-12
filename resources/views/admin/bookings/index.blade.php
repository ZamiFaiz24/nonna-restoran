@extends('layouts.admin')

@section('title', 'Monitoring Booking')

@push('head')
    @include('admin.partials.monitoring-styles')
@endpush

@section('body')
    @php
        $statusLabels = [
            'pending' => 'Menunggu',
            'confirmed' => 'Disetujui',
            'cancelled' => 'Dibatalkan',
            'completed' => 'Selesai',
        ];

        $statusClasses = [
            'pending' => 'warn',
            'confirmed' => 'success',
            'cancelled' => 'danger',
            'completed' => 'info',
        ];

        $preserved = request()->except(['period', 'from', 'to', 'page']);
    @endphp

    <div class="mon-page">
        <header class="mon-head">
            <div>
                <p class="mon-eyebrow">Admin</p>
                <h1 class="mon-title">Monitoring Booking</h1>
                <p class="mon-sub">Pantau riwayat dan status reservasi tanpa mengubah data operasional.</p>
            </div>

            <span class="mon-readonly">Read-only</span>
        </header>

        <div class="mon-presets" aria-label="Preset periode booking">
            @foreach ($periodOptions as $key => $label)
                <a href="{{ route('admin.bookings.index', array_merge($preserved, ['period' => $key])) }}"
                   class="mon-preset {{ $period === $key ? 'is-active' : '' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.bookings.index') }}" class="mon-filter">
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

            <label class="mon-field mon-field--grow">
                Cari
                <input type="search"
                       name="search"
                       value="{{ $validated['search'] ?? '' }}"
                       placeholder="Kode, nama, atau telepon"
                       class="mon-input">
            </label>

            <button type="submit" class="mon-btn mon-btn--brand">Terapkan</button>
            <a href="{{ route('admin.bookings.index') }}" class="mon-btn mon-btn--ghost">Reset</a>
        </form>

        <section class="mon-stats" aria-label="Ringkasan booking">
            <article class="mon-stat">
                <p class="mon-stat__label">Total Booking</p>
                <p class="mon-stat__value">{{ number_format($stats['total'], 0, ',', '.') }}</p>
                <p class="mon-stat__note">{{ $from->format('d M Y') }} &ndash; {{ $to->format('d M Y') }}</p>
            </article>

            <article class="mon-stat">
                <p class="mon-stat__label">Menunggu</p>
                <p class="mon-stat__value">{{ number_format($stats['pending'], 0, ',', '.') }}</p>
                <p class="mon-stat__note">Belum ditangani kasir</p>
            </article>

            <article class="mon-stat">
                <p class="mon-stat__label">Disetujui</p>
                <p class="mon-stat__value">{{ number_format($stats['confirmed'], 0, ',', '.') }}</p>
                <p class="mon-stat__note">Sudah dikonfirmasi</p>
            </article>

            <article class="mon-stat mon-stat--brand">
                <p class="mon-stat__label">Dibatalkan</p>
                <p class="mon-stat__value">{{ number_format($stats['cancelled'], 0, ',', '.') }}</p>
                <p class="mon-stat__note">Tidak jadi datang</p>
            </article>
        </section>

        <section class="mon-card" aria-label="Daftar booking">
            <div class="mon-card__head">
                <div>
                    <h2 class="mon-card__title">Daftar Booking</h2>
                    <p class="mon-card__meta">
                        {{ number_format($bookings->total(), 0, ',', '.') }} data
                        &middot; {{ $from->format('d M Y') }} &ndash; {{ $to->format('d M Y') }}
                    </p>
                </div>
            </div>

            @if ($bookings->isEmpty())
                <div class="mon-empty">Tidak ada booking pada filter ini.</div>
            @else
                <div class="mon-table-wrap">
                    <table class="mon-table">
                        <thead>
                            <tr>
                                <th scope="col">Kode</th>
                                <th scope="col">Nama</th>
                                <th scope="col">Telepon</th>
                                <th scope="col">Jadwal</th>
                                <th scope="col" class="is-num">Tamu</th>
                                <th scope="col">Meja</th>
                                <th scope="col">Status</th>
                                <th scope="col">Ditangani</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bookings as $booking)
                                @php
                                    $statusLabel = $statusLabels[$booking->status] ?? ucfirst((string) $booking->status);
                                    $statusClass = $statusClasses[$booking->status] ?? 'muted';
                                @endphp

                                <tr>
                                    <td>
                                        <strong>{{ $booking->code }}</strong>
                                        <span class="mon-subtext">Dibuat {{ $booking->created_at?->format('d M Y') }}</span>
                                    </td>
                                    <td>{{ $booking->name }}</td>
                                    <td>{{ $booking->phone }}</td>
                                    <td>
                                        <strong>{{ $booking->booking_date?->format('d M Y') ?? '-' }}</strong>
                                        <span class="mon-subtext">{{ $booking->booking_time?->format('H:i') ?? '-' }}</span>
                                    </td>
                                    <td class="is-num">{{ $booking->guests }}</td>
                                    <td>{{ $booking->table?->number ?? '-' }}</td>
                                    <td>
                                        <span class="mon-badge mon-badge--{{ $statusClass }}">{{ $statusLabel }}</span>
                                    </td>
                                    <td>{{ $booking->handledBy?->name ?? '-' }}</td>
                                    <td>
                                        <a href="{{ route('admin.bookings.show', $booking) }}" class="mon-link">Lihat</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @include('admin.partials.pagination', ['paginator' => $bookings])
            @endif
        </section>
    </div>
@endsection
