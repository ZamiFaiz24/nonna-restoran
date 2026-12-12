@extends('layouts.admin')

@section('title', 'Detail Booking')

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
    @endphp

    <div class="mon-page">
        <a href="{{ route('admin.bookings.index') }}" class="mon-back">&larr; Kembali ke monitoring booking</a>

        <header class="mon-head">
            <div>
                <p class="mon-eyebrow">Detail Booking</p>
                <h1 class="mon-title">{{ $booking->code }}</h1>
                <p class="mon-sub">Data reservasi hanya untuk dilihat oleh admin.</p>
            </div>

            <span class="mon-readonly">Read-only</span>
        </header>

        @if ($booking->cancel_reason)
            <div class="mon-alert">
                <strong>Alasan pembatalan:</strong> {{ $booking->cancel_reason }}
            </div>
        @endif

        <div class="mon-detail-grid">
            <section class="mon-panel">
                <div class="mon-panel__head">
                    <h2>Informasi Tamu</h2>
                </div>
                <div class="mon-panel__body">
                    <dl class="mon-kv">
                        <dt>Nama</dt>
                        <dd>{{ $booking->name }}</dd>
                        <dt>Telepon</dt>
                        <dd>{{ $booking->phone }}</dd>
                        <dt>Email</dt>
                        <dd>{{ $booking->email ?: '-' }}</dd>
                        <dt>Jumlah tamu</dt>
                        <dd>{{ $booking->guests }} orang</dd>
                        <dt>Catatan</dt>
                        <dd>{{ $booking->notes ?: '-' }}</dd>
                    </dl>
                </div>
            </section>

            <section class="mon-panel">
                <div class="mon-panel__head">
                    <h2>Jadwal & Status</h2>
                </div>
                <div class="mon-panel__body">
                    <dl class="mon-kv">
                        <dt>Tanggal</dt>
                        <dd>{{ $booking->booking_date?->format('d M Y') ?? '-' }}</dd>
                        <dt>Jam</dt>
                        <dd>{{ $booking->booking_time?->format('H:i') ?? '-' }}</dd>
                        <dt>Meja</dt>
                        <dd>{{ $booking->table?->number ?? '-' }}</dd>
                        <dt>Status</dt>
                        <dd>
                            <span class="mon-badge mon-badge--{{ $statusClasses[$booking->status] ?? 'muted' }}">
                                {{ $statusLabels[$booking->status] ?? ucfirst((string) $booking->status) }}
                            </span>
                        </dd>
                        <dt>Ditangani</dt>
                        <dd>{{ $booking->handledBy?->name ?? '-' }}</dd>
                        <dt>Waktu proses</dt>
                        <dd>{{ $booking->handled_at?->format('d M Y H:i') ?? '-' }}</dd>
                        <dt>Dibuat</dt>
                        <dd>{{ $booking->created_at?->format('d M Y H:i') ?? '-' }}</dd>
                    </dl>
                </div>
            </section>
        </div>
    </div>
@endsection
