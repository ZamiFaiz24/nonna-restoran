@extends('layouts.admin')

@section('title', 'Manajemen Booking')

@push('head')
    @vite('resources/css/kasir-booking-index.css')
@endpush

@section('body')
    @php
        $statusLabels = [
            'pending' => 'Menunggu Persetujuan',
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

    <div class="kb-page">
        <div class="kb-page-header">
            <div>
                <span class="kb-eyebrow">Kasir</span>
                <h1>Manajemen Booking</h1>
                <p>Kelola permintaan reservasi yang menunggu persetujuan.</p>
            </div>

            <div class="kb-count-card">
                <strong>{{ $bookings->count() }}</strong>
                <span>Booking pending</span>
            </div>
        </div>

        @if ($errors->any())
            <div class="kb-alert kb-alert--danger" role="alert">
                <strong>Periksa kembali data yang dikirim.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="kb-card">
            @if ($bookings->isEmpty())
                <div class="kb-empty">
                    <div class="kb-empty-mark">BK</div>
                    <h2>Belum ada booking pending</h2>
                    <p>Booking baru dari halaman publik akan muncul di sini.</p>
                </div>
            @else
                <div class="kb-table-wrap">
                    <table class="kb-table">
                        <thead>
                            <tr>
                                <th scope="col">Kode</th>
                                <th scope="col">Nama</th>
                                <th scope="col">Telepon</th>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Jam</th>
                                <th scope="col">Jumlah Orang</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bookings as $booking)
                                @php
                                    $statusLabel = $statusLabels[$booking->status] ?? ucfirst($booking->status);
                                    $statusClass = $statusClasses[$booking->status] ?? 'warn';
                                    $bookingDate = \Illuminate\Support\Carbon::parse($booking->booking_date)->format('d/m/Y');
                                    $bookingTime = \Illuminate\Support\Carbon::parse($booking->booking_time)->format('H:i');
                                @endphp

                                <tr>
                                    <td data-label="Kode">
                                        <span class="kb-code">{{ $booking->code }}</span>
                                    </td>

                                    <td data-label="Nama">
                                        <strong class="kb-name">{{ $booking->name }}</strong>
                                    </td>

                                    <td data-label="Telepon">
                                        <a href="tel:{{ $booking->phone }}" class="kb-link">
                                            {{ $booking->phone }}
                                        </a>
                                    </td>

                                    <td data-label="Tanggal">
                                        {{ $bookingDate }}
                                    </td>

                                    <td data-label="Jam">
                                        {{ $bookingTime }}
                                    </td>

                                    <td data-label="Jumlah Orang">
                                        {{ $booking->guests }} orang
                                    </td>

                                    <td data-label="Status">
                                        <span class="kb-badge kb-badge--{{ $statusClass }}">
                                            <span class="kb-badge-dot" aria-hidden="true"></span>
                                            {{ $statusLabel }}
                                        </span>
                                    </td>

                                    <td data-label="Aksi">
                                        <div class="kb-actions">
                                            <form
                                                method="POST"
                                                action="{{ route('kasir.booking.approve', $booking) }}"
                                                class="kb-approve-form"
                                            >
                                                @csrf

                                                <div class="kb-field">
                                                    <label for="table-{{ $booking->id }}">Meja (opsional)</label>
                                                    <select
                                                        id="table-{{ $booking->id }}"
                                                        name="table_id"
                                                        class="kb-input"
                                                    >
                                                        <option value="">Tanpa meja</option>
                                                        @foreach ($tables as $table)
                                                            <option
                                                                value="{{ $table->id }}"
                                                                @selected((string) old('table_id') === (string) $table->id)
                                                            >
                                                                Meja {{ $table->number }}@if (filled($table->status)) &middot; {{ ucfirst($table->status) }}@endif
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <button type="submit" class="kb-btn kb-btn--brand">
                                                    Setujui
                                                </button>
                                            </form>

                                            <details class="kb-reject">
                                                <summary class="kb-btn kb-btn--danger">Tolak</summary>

                                                <form
                                                    method="POST"
                                                    action="{{ route('kasir.booking.reject', $booking) }}"
                                                    class="kb-reject-form"
                                                    onsubmit="return confirm('Tolak booking {{ $booking->code }}? Tindakan ini tidak dapat dibatalkan.');"
                                                >
                                                    @csrf

                                                    <label for="reason-{{ $booking->id }}">
                                                        Alasan penolakan
                                                    </label>
                                                    <textarea
                                                        id="reason-{{ $booking->id }}"
                                                        name="cancel_reason"
                                                        rows="3"
                                                        maxlength="255"
                                                        class="kb-textarea"
                                                        placeholder="Tulis alasan pembatalan..."
                                                        required
                                                    ></textarea>

                                                    <button type="submit" class="kb-btn kb-btn--danger kb-btn--block">
                                                        Kirim Penolakan
                                                    </button>
                                                </form>
                                            </details>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

@endsection
