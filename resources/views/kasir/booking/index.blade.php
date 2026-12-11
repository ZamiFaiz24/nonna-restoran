@extends('layouts.admin')

@section('title', 'Manajemen Booking')

@section('content')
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

        @if (session('success'))
            <div class="kb-alert kb-alert--success" role="status">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="kb-alert kb-alert--danger" role="alert">
                {{ session('error') }}
            </div>
        @endif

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

    <style>
        .kb-page {
            color: var(--ink, #1C1917);
        }

        .kb-page-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .kb-eyebrow {
            display: block;
            margin-bottom: 0.35rem;
            color: var(--brand, #C2410C);
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
        }

        .kb-page-header h1 {
            margin: 0;
            color: var(--ink, #1C1917);
            font-size: clamp(1.65rem, 3vw, 2.15rem);
            font-weight: 800;
            letter-spacing: -0.035em;
            line-height: 1.15;
        }

        .kb-page-header p {
            max-width: 42rem;
            margin: 0.5rem 0 0;
            color: #78716C;
            font-size: 0.9rem;
            line-height: 1.6;
        }

        .kb-count-card {
            display: flex;
            flex-shrink: 0;
            flex-direction: column;
            align-items: flex-end;
            gap: 0.2rem;
            padding: 0.75rem 1rem;
            border: 1px solid #E7E1D8;
            border-radius: 0.85rem;
            background: #FFFFFF;
            box-shadow: 0 8px 24px rgba(28, 25, 23, 0.04);
        }

        .kb-count-card strong {
            color: var(--brand, #C2410C);
            font-size: 1.5rem;
            line-height: 1;
        }

        .kb-count-card span {
            color: #78716C;
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .kb-alert {
            margin-bottom: 1rem;
            padding: 0.9rem 1rem;
            border-radius: 0.75rem;
            font-size: 0.85rem;
            line-height: 1.55;
        }

        .kb-alert--success {
            border: 1px solid #BBF7D0;
            background: #F0FDF4;
            color: #166534;
        }

        .kb-alert--danger {
            border: 1px solid #FECACA;
            background: #FEF2F2;
            color: #991B1B;
        }

        .kb-alert strong {
            display: block;
            margin-bottom: 0.25rem;
        }

        .kb-alert ul {
            margin: 0.35rem 0 0;
            padding-left: 1.1rem;
        }

        .kb-card {
            overflow: hidden;
            border: 1px solid #E7E1D8;
            border-radius: 1rem;
            background: #FFFFFF;
            box-shadow: 0 12px 36px rgba(28, 25, 23, 0.05);
        }

        .kb-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .kb-table {
            width: 100%;
            min-width: 1120px;
            border-collapse: collapse;
            text-align: left;
        }

        .kb-table th {
            padding: 0.85rem 1rem;
            border-bottom: 1px solid #E7E1D8;
            background: var(--canvas, #FAF7F2);
            color: #78716C;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.09em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .kb-table td {
            padding: 1rem;
            border-bottom: 1px solid #EFEAE3;
            color: #44403C;
            font-size: 0.84rem;
            line-height: 1.5;
            vertical-align: top;
        }

        .kb-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .kb-table tbody tr:hover {
            background: #FFFCF8;
        }

        .kb-code {
            display: inline-block;
            padding: 0.3rem 0.5rem;
            border: 1px solid #E7E1D8;
            border-radius: 0.4rem;
            background: var(--canvas, #FAF7F2);
            color: var(--ink, #1C1917);
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            white-space: nowrap;
        }

        .kb-name {
            color: var(--ink, #1C1917);
            font-weight: 700;
        }

        .kb-link {
            color: var(--brand, #C2410C);
            font-weight: 600;
            text-decoration: none;
        }

        .kb-link:hover {
            text-decoration: underline;
        }

        .kb-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.35rem 0.65rem;
            border: 1px solid transparent;
            border-radius: 999px;
            font-size: 0.68rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .kb-badge-dot {
            width: 0.4rem;
            height: 0.4rem;
            border-radius: 999px;
            background: currentColor;
        }

        .kb-badge--warn {
            border-color: #FDE68A;
            background: #FEF3C7;
            color: #92400E;
        }

        .kb-badge--success {
            border-color: #BBF7D0;
            background: #DCFCE7;
            color: #166534;
        }

        .kb-badge--danger {
            border-color: #FECACA;
            background: #FEE2E2;
            color: #991B1B;
        }

        .kb-badge--info {
            border-color: #BFDBFE;
            background: #DBEAFE;
            color: #1E40AF;
        }

        .kb-actions {
            display: flex;
            flex-direction: column;
            gap: 0.55rem;
            min-width: 230px;
        }

        .kb-approve-form {
            display: flex;
            align-items: flex-end;
            gap: 0.45rem;
        }

        .kb-field {
            flex: 1;
            min-width: 0;
        }

        .kb-field label,
        .kb-reject-form label {
            display: block;
            margin-bottom: 0.3rem;
            color: #78716C;
            font-size: 0.65rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .kb-input,
        .kb-textarea {
            width: 100%;
            border: 1px solid #D6D0C7;
            border-radius: 0.5rem;
            outline: none;
            background: #FFFFFF;
            color: var(--ink, #1C1917);
            font: inherit;
            font-size: 0.8rem;
            transition: border-color 160ms ease, box-shadow 160ms ease;
        }

        .kb-input {
            height: 2.25rem;
            padding: 0 0.55rem;
        }

        .kb-textarea {
            padding: 0.55rem 0.65rem;
            line-height: 1.5;
            resize: vertical;
        }

        .kb-input:focus,
        .kb-textarea:focus {
            border-color: var(--brand, #C2410C);
            box-shadow: 0 0 0 3px rgba(194, 65, 12, 0.12);
        }

        .kb-btn {
            display: inline-flex;
            flex-shrink: 0;
            align-items: center;
            justify-content: center;
            min-height: 2.25rem;
            padding: 0.45rem 0.8rem;
            border: 1px solid transparent;
            border-radius: 0.5rem;
            cursor: pointer;
            font: inherit;
            font-size: 0.75rem;
            font-weight: 700;
            line-height: 1;
            text-decoration: none;
            white-space: nowrap;
            transition: background-color 160ms ease, border-color 160ms ease, transform 160ms ease;
        }

        .kb-btn:hover {
            transform: translateY(-1px);
        }

        .kb-btn--brand {
            border-color: var(--brand, #C2410C);
            background: var(--brand, #C2410C);
            color: #FFFFFF;
        }

        .kb-btn--brand:hover {
            border-color: #9A3412;
            background: #9A3412;
        }

        .kb-btn--danger {
            border-color: #DC2626;
            background: #FFFFFF;
            color: #B91C1C;
        }

        .kb-btn--danger:hover {
            border-color: #B91C1C;
            background: #FEF2F2;
        }

        .kb-btn--block {
            width: 100%;
            margin-top: 0.5rem;
        }

        .kb-reject summary {
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            list-style: none;
        }

        .kb-reject summary::-webkit-details-marker {
            display: none;
        }

        .kb-reject-form {
            margin-top: 0.55rem;
            padding: 0.7rem;
            border: 1px solid #FECACA;
            border-radius: 0.6rem;
            background: #FEF2F2;
        }

        .kb-empty {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 4rem 1.5rem;
            text-align: center;
        }

        .kb-empty-mark {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 3.5rem;
            height: 3.5rem;
            margin-bottom: 1rem;
            border: 1px solid #E7E1D8;
            border-radius: 999px;
            background: var(--canvas, #FAF7F2);
            color: var(--brand, #C2410C);
            font-size: 0.9rem;
            font-weight: 800;
            letter-spacing: 0.04em;
        }

        .kb-empty h2 {
            margin: 0;
            color: var(--ink, #1C1917);
            font-size: 1.1rem;
            font-weight: 700;
        }

        .kb-empty p {
            margin: 0.4rem 0 0;
            color: #78716C;
            font-size: 0.85rem;
        }

        @media (max-width: 1024px) {
            .kb-table {
                min-width: 0;
            }

            .kb-table thead {
                display: none;
            }

            .kb-table,
            .kb-table tbody,
            .kb-table tr,
            .kb-table td {
                display: block;
                width: 100%;
            }

            .kb-table tr {
                padding: 1rem;
                border-bottom: 1px solid #E7E1D8;
            }

            .kb-table tbody tr:last-child {
                border-bottom: 0;
            }

            .kb-table td {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 1rem;
                padding: 0.35rem 0;
                border: 0;
                text-align: right;
            }

            .kb-table td::before {
                flex: 0 0 7.5rem;
                color: #78716C;
                content: attr(data-label);
                font-size: 0.65rem;
                font-weight: 700;
                letter-spacing: 0.06em;
                text-align: left;
                text-transform: uppercase;
            }

            .kb-table td[data-label="Aksi"] {
                display: block;
                padding-top: 0.75rem;
                text-align: left;
            }

            .kb-table td[data-label="Aksi"]::before {
                display: block;
                margin-bottom: 0.45rem;
            }

            .kb-actions {
                min-width: 0;
            }
        }

        @media (max-width: 640px) {
            .kb-page-header {
                flex-direction: column;
            }

            .kb-count-card {
                align-items: flex-start;
            }

            .kb-approve-form {
                flex-wrap: wrap;
            }

            .kb-field {
                flex-basis: 100%;
            }

            .kb-approve-form .kb-btn {
                width: 100%;
            }
        }
    </style>
@endsection
