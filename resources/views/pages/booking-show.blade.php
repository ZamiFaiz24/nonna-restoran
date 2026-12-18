@extends('layouts.base')

@section('title', 'Status Booking '.$booking->code)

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

        $statusLabel = $statusLabels[$booking->status] ?? ucfirst($booking->status);
        $statusClass = $statusClasses[$booking->status] ?? 'warn';
        $bookingDate = \Illuminate\Support\Carbon::parse($booking->booking_date)->format('d/m/Y');
        $bookingTime = \Illuminate\Support\Carbon::parse($booking->booking_time)->format('H:i');
    @endphp

    <section class="booking-show-page">
        <div class="booking-show-container">
            <div class="booking-show-topbar">
                <a href="{{ route('booking') }}" class="booking-show-back">
                    <span aria-hidden="true">&larr;</span>
                    Kembali ke halaman booking
                </a>
            </div>

            <article class="booking-show-card">
                <header class="booking-show-header">
                    <div class="booking-show-heading">
                        <span class="booking-show-eyebrow">Kode Booking</span>
                        <h1 class="booking-show-code">{{ $booking->code }}</h1>
                        <p class="booking-show-subtitle">
                            Simpan kode ini untuk mengecek status reservasi Anda.
                        </p>
                    </div>

                    <span class="booking-status-badge booking-status-badge--{{ $statusClass }}">
                        <span class="booking-status-dot" aria-hidden="true"></span>
                        {{ $statusLabel }}
                    </span>
                </header>

                @if (session('success'))
                    <div class="booking-show-alert booking-show-alert--success" role="status">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($booking->status === 'cancelled' && filled($booking->cancel_reason))
                    <div class="booking-show-alert booking-show-alert--danger" role="alert">
                        <strong>Alasan pembatalan</strong>
                        <p>{{ $booking->cancel_reason }}</p>
                    </div>
                @endif

                <div class="booking-show-section">
                    <h2>Detail Reservasi</h2>

                    <dl class="booking-show-details">
                        <div class="booking-show-detail">
                            <dt>Nama</dt>
                            <dd>{{ $booking->name }}</dd>
                        </div>

                        <div class="booking-show-detail">
                            <dt>No. WhatsApp</dt>
                            <dd>
                                <a href="tel:{{ $booking->phone }}">{{ $booking->phone }}</a>
                            </dd>
                        </div>

                        <div class="booking-show-detail">
                            <dt>Email</dt>
                            <dd>
                                @if ($booking->email)
                                    <a href="mailto:{{ $booking->email }}">{{ $booking->email }}</a>
                                @else
                                    <span class="booking-show-muted">Tidak diisi</span>
                                @endif
                            </dd>
                        </div>

                        <div class="booking-show-detail">
                            <dt>Tanggal</dt>
                            <dd>{{ $bookingDate }}</dd>
                        </div>

                        <div class="booking-show-detail">
                            <dt>Jam</dt>
                            <dd>{{ $bookingTime }}</dd>
                        </div>

                        <div class="booking-show-detail">
                            <dt>Jumlah Orang</dt>
                            <dd>{{ $booking->guests }} orang</dd>
                        </div>
                    </dl>
                </div>

                <div class="booking-show-section">
                    <h2>Meja</h2>

                    @if ($table)
                        <div class="booking-show-table">
                            <div class="booking-show-table-number">
                                <span>Nomor Meja</span>
                                <strong>{{ $table->number }}</strong>
                            </div>

                            @if (filled($table->status))
                                <div class="booking-show-table-status">
                                    <span>Status Meja</span>
                                    <strong>{{ ucfirst($table->status) }}</strong>
                                </div>
                            @endif
                        </div>
                    @else
                        <p class="booking-show-empty">
                            Meja belum di-assign. Meja akan ditentukan setelah booking
                            dikonfirmasi oleh tim kami.
                        </p>
                    @endif
                </div>

                <div class="booking-show-section">
                    <h2>Catatan</h2>
                    <p class="booking-show-notes">
                        {{ filled($booking->notes) ? $booking->notes : 'Tidak ada catatan tambahan.' }}
                    </p>
                </div>

                <footer class="booking-show-footer">
                    <a href="{{ route('booking') }}" class="booking-show-cta">
                        Kembali ke halaman booking
                    </a>
                </footer>
            </article>
        </div>
    </section>

    <style>
        .booking-show-page {
            min-height: 100vh;
            padding: 3.5rem 1.25rem 5rem;
            background:
                radial-gradient(circle at top left, rgba(194, 65, 12, 0.08), transparent 32rem),
                var(--canvas, #FAF7F2);
            color: var(--ink, #1C1917);
        }

        .booking-show-container {
            width: 100%;
            max-width: 840px;
            margin: 0 auto;
        }

        .booking-show-topbar {
            margin-bottom: 1.25rem;
        }

        .booking-show-back {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: #57534E;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            transition: color 160ms ease;
        }

        .booking-show-back:hover {
            color: var(--brand, #C2410C);
        }

        .booking-show-card {
            overflow: hidden;
            border: 1px solid #E7E1D8;
            border-radius: 1.5rem;
            background: #FFFFFF;
            box-shadow: 0 24px 60px rgba(28, 25, 23, 0.08);
        }

        .booking-show-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1.5rem;
            padding: clamp(1.5rem, 4vw, 2.5rem);
            border-bottom: 1px solid #EFEAE3;
            background:
                linear-gradient(135deg, rgba(194, 65, 12, 0.06), transparent 55%),
                #FFFFFF;
        }

        .booking-show-eyebrow {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--brand, #C2410C);
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
        }

        .booking-show-code {
            margin: 0;
            color: var(--ink, #1C1917);
            font-size: clamp(1.75rem, 5vw, 2.5rem);
            font-weight: 800;
            letter-spacing: 0.04em;
            line-height: 1.1;
        }

        .booking-show-subtitle {
            margin: 0.75rem 0 0;
            color: #78716C;
            font-size: 0.875rem;
            line-height: 1.6;
        }

        .booking-status-badge {
            display: inline-flex;
            flex-shrink: 0;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 0.85rem;
            border: 1px solid transparent;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.01em;
            white-space: nowrap;
        }

        .booking-status-dot {
            width: 0.45rem;
            height: 0.45rem;
            border-radius: 999px;
            background: currentColor;
        }

        .booking-status-badge--warn {
            border-color: #FDE68A;
            background: #FEF3C7;
            color: #92400E;
        }

        .booking-status-badge--success {
            border-color: #BBF7D0;
            background: #DCFCE7;
            color: #166534;
        }

        .booking-status-badge--danger {
            border-color: #FECACA;
            background: #FEE2E2;
            color: #991B1B;
        }

        .booking-status-badge--info {
            border-color: #BFDBFE;
            background: #DBEAFE;
            color: #1E40AF;
        }

        .booking-show-alert {
            margin: 1.5rem clamp(1.5rem, 4vw, 2.5rem) 0;
            padding: 1rem 1.125rem;
            border-radius: 0.75rem;
            font-size: 0.875rem;
            line-height: 1.55;
        }

        .booking-show-alert--success {
            border: 1px solid #BBF7D0;
            background: #F0FDF4;
            color: #166534;
        }

        .booking-show-alert--danger {
            border: 1px solid #FECACA;
            background: #FEF2F2;
            color: #991B1B;
        }

        .booking-show-alert strong {
            display: block;
            margin-bottom: 0.25rem;
        }

        .booking-show-alert p {
            margin: 0;
        }

        .booking-show-section {
            padding: 1.75rem clamp(1.5rem, 4vw, 2.5rem);
            border-bottom: 1px solid #EFEAE3;
        }

        .booking-show-section:last-of-type {
            border-bottom: 0;
        }

        .booking-show-section h2 {
            margin: 0 0 1.25rem;
            color: var(--ink, #1C1917);
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .booking-show-details {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.25rem 2rem;
            margin: 0;
        }

        .booking-show-detail {
            min-width: 0;
        }

        .booking-show-detail dt {
            margin-bottom: 0.35rem;
            color: #78716C;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .booking-show-detail dd {
            margin: 0;
            overflow-wrap: anywhere;
            color: var(--ink, #1C1917);
            font-size: 1rem;
            font-weight: 600;
            line-height: 1.5;
        }

        .booking-show-detail dd a {
            color: var(--brand, #C2410C);
            text-decoration: none;
        }

        .booking-show-detail dd a:hover {
            text-decoration: underline;
        }

        .booking-show-muted {
            color: #A8A29E;
            font-weight: 400;
        }

        .booking-show-table {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            padding: 1.25rem;
            border: 1px solid #E7E1D8;
            border-radius: 1rem;
            background: var(--canvas, #FAF7F2);
        }

        .booking-show-table-number,
        .booking-show-table-status {
            display: flex;
            flex: 1 1 12rem;
            flex-direction: column;
            gap: 0.35rem;
        }

        .booking-show-table span {
            color: #78716C;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
        }

        .booking-show-table strong {
            color: var(--ink, #1C1917);
            font-size: 1.25rem;
            line-height: 1.3;
        }

        .booking-show-empty,
        .booking-show-notes {
            margin: 0;
            color: #57534E;
            font-size: 0.925rem;
            line-height: 1.7;
            white-space: pre-line;
        }

        .booking-show-empty {
            padding: 1rem 1.125rem;
            border: 1px dashed #D6D0C7;
            border-radius: 0.75rem;
            background: #FFFCF8;
        }

        .booking-show-footer {
            padding: 1.5rem clamp(1.5rem, 4vw, 2.5rem) 2rem;
        }

        .booking-show-cta {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 3.25rem;
            padding: 0.875rem 1.5rem;
            border: 1px solid var(--brand, #C2410C);
            border-radius: 0.75rem;
            background: var(--brand, #C2410C);
            color: #FFFFFF;
            font-size: 0.95rem;
            font-weight: 700;
            text-decoration: none;
            transition: background-color 160ms ease, border-color 160ms ease, transform 160ms ease;
        }

        .booking-show-cta:hover {
            border-color: #9A3412;
            background: #9A3412;
            transform: translateY(-1px);
        }

        .booking-show-cta:focus-visible {
            outline: 3px solid rgba(194, 65, 12, 0.25);
            outline-offset: 2px;
        }

        @media (max-width: 640px) {
            .booking-show-page {
                padding-top: 2rem;
            }

            .booking-show-header {
                flex-direction: column;
            }

            .booking-show-details {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .booking-show-card {
                border-radius: 1.15rem;
            }
        }
    </style>
@endsection
