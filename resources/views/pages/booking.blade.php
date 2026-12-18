@extends('layouts.base')

@section('title', 'Booking Meja')

@section('body')
    <section class="booking-page">
        <div class="booking-container">
            <div class="booking-intro">
                <span class="booking-eyebrow">Reservasi</span>
                <h1>Amankan Meja Anda</h1>
                <p>
                    Isi detail kunjungan Anda. Tim kami akan menyiapkan meja terbaik
                    untuk pengalaman bersantap yang nyaman.
                </p>

                <div class="booking-info-card">
                    <span class="booking-info-label">Jam Operasional</span>
                    <strong>09:00 &ndash; 21:00</strong>
                    <span>Setiap hari</span>
                </div>

                <ul class="booking-benefits">
                    <li>Konfirmasi cepat melalui WhatsApp</li>
                    <li>Meja disiapkan sesuai jumlah tamu</li>
                    <li>Booking dapat dilakukan tanpa scan QR meja</li>
                </ul>
            </div>

            <div class="booking-card">
                @if ($errors->any())
                    <div class="booking-alert booking-alert--error" role="alert">
                        <strong>Periksa kembali data Anda.</strong>
                        <span>Beberapa kolom belum sesuai. Silakan perbaiki lalu kirim ulang.</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('booking.store') }}" class="booking-form">
                    @csrf

                    <div class="booking-grid">
                        <div class="booking-field">
                            <label for="name">Nama <span aria-hidden="true">*</span></label>
                            <input
                                type="text"
                                id="name"
                                name="name"
                                value="{{ old('name') }}"
                                class="booking-input @error('name') is-invalid @enderror"
                                maxlength="100"
                                autocomplete="name"
                                required
                            >
                            @error('name')
                                <p class="booking-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="booking-field">
                            <label for="phone">No. WhatsApp <span aria-hidden="true">*</span></label>
                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                value="{{ old('phone') }}"
                                class="booking-input @error('phone') is-invalid @enderror"
                                maxlength="20"
                                inputmode="tel"
                                autocomplete="tel"
                                placeholder="08xxxxxxxxxx"
                                required
                            >
                            @error('phone')
                                <p class="booking-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="booking-field booking-field--full">
                            <label for="email">Email <span class="booking-optional">(opsional)</span></label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="{{ old('email') }}"
                                class="booking-input @error('email') is-invalid @enderror"
                                maxlength="150"
                                autocomplete="email"
                                placeholder="nama@email.com"
                            >
                            @error('email')
                                <p class="booking-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="booking-field">
                            <label for="booking_date">Tanggal <span aria-hidden="true">*</span></label>
                            <input
                                type="date"
                                id="booking_date"
                                name="booking_date"
                                value="{{ old('booking_date') }}"
                                min="{{ now()->toDateString() }}"
                                class="booking-input @error('booking_date') is-invalid @enderror"
                                required
                            >
                            @error('booking_date')
                                <p class="booking-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="booking-field">
                            <label for="booking_time">Jam <span aria-hidden="true">*</span></label>
                            <select
                                id="booking_time"
                                name="booking_time"
                                class="booking-input @error('booking_time') is-invalid @enderror"
                                required
                            >
                                <option value="" disabled @selected(old('booking_time') === null)>Pilih jam</option>
                                @for ($minutes = 9 * 60; $minutes <= 21 * 60; $minutes += 30)
                                    @php
                                        $time = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
                                    @endphp
                                    <option value="{{ $time }}" @selected(old('booking_time') === $time)>
                                        {{ $time }}
                                    </option>
                                @endfor
                            </select>
                            @error('booking_time')
                                <p class="booking-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="booking-field">
                            <label for="guests">Jumlah Orang <span aria-hidden="true">*</span></label>
                            <select
                                id="guests"
                                name="guests"
                                class="booking-input @error('guests') is-invalid @enderror"
                                required
                            >
                                @for ($guest = 1; $guest <= 20; $guest++)
                                    <option value="{{ $guest }}" @selected((int) old('guests', 2) === $guest)>
                                        {{ $guest }} orang
                                    </option>
                                @endfor
                            </select>
                            @error('guests')
                                <p class="booking-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="booking-field booking-field--full">
                            <label for="notes">Catatan <span class="booking-optional">(opsional)</span></label>
                            <textarea
                                id="notes"
                                name="notes"
                                rows="4"
                                class="booking-input booking-textarea @error('notes') is-invalid @enderror"
                                maxlength="500"
                                placeholder="Contoh: butuh kursi bayi, alergi makanan, atau permintaan khusus lainnya."
                            >{{ old('notes') }}</textarea>
                            @error('notes')
                                <p class="booking-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <button type="submit" class="booking-submit">
                        Kirim Booking
                    </button>

                    <p class="booking-disclaimer">
                        Dengan mengirim booking, Anda menyetujui tim kami menghubungi
                        nomor WhatsApp yang terdaftar untuk konfirmasi.
                    </p>
                </form>
            </div>
        </div>
    </section>

    <style>
        .booking-page {
            min-height: 100vh;
            padding: 4.5rem 1.25rem 5rem;
            background:
                radial-gradient(circle at top right, rgba(194, 65, 12, 0.09), transparent 34rem),
                var(--canvas, #FAF7F2);
            color: var(--ink, #1C1917);
        }

        .booking-container {
            display: grid;
            grid-template-columns: minmax(0, 0.85fr) minmax(0, 1.15fr);
            gap: 3.5rem;
            align-items: start;
            width: 100%;
            max-width: 1080px;
            margin: 0 auto;
        }

        .booking-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.25rem;
            color: var(--brand, #C2410C);
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
        }

        .booking-eyebrow::before {
            width: 2rem;
            height: 2px;
            background: var(--brand, #C2410C);
            content: "";
        }

        .booking-intro h1 {
            max-width: 12ch;
            margin: 0;
            font-size: clamp(2.4rem, 5vw, 4rem);
            font-weight: 800;
            letter-spacing: -0.045em;
            line-height: 1.02;
        }

        .booking-intro > p {
            max-width: 36rem;
            margin: 1.5rem 0 2rem;
            color: #57534E;
            font-size: 1rem;
            line-height: 1.75;
        }

        .booking-info-card {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            max-width: 20rem;
            padding: 1.25rem 1.5rem;
            border: 1px solid #E7E1D8;
            border-radius: 1rem;
            background: #FFFFFF;
            box-shadow: 0 12px 32px rgba(28, 25, 23, 0.05);
        }

        .booking-info-card strong {
            font-size: 1.35rem;
            letter-spacing: -0.02em;
        }

        .booking-info-card span:last-child {
            color: #78716C;
            font-size: 0.85rem;
        }

        .booking-info-label {
            color: var(--brand, #C2410C);
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .booking-benefits {
            display: grid;
            gap: 0.75rem;
            margin: 2rem 0 0;
            padding: 0;
            color: #57534E;
            font-size: 0.9rem;
            list-style: none;
        }

        .booking-benefits li {
            position: relative;
            padding-left: 1.5rem;
        }

        .booking-benefits li::before {
            position: absolute;
            top: 0.45rem;
            left: 0;
            width: 0.45rem;
            height: 0.45rem;
            border-radius: 999px;
            background: var(--brand, #C2410C);
            content: "";
        }

        .booking-card {
            padding: clamp(1.5rem, 4vw, 2.5rem);
            border: 1px solid #E7E1D8;
            border-radius: 1.5rem;
            background: #FFFFFF;
            box-shadow: 0 24px 60px rgba(28, 25, 23, 0.08);
        }

        .booking-alert {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            margin-bottom: 1.5rem;
            padding: 1rem 1.125rem;
            border-radius: 0.75rem;
            font-size: 0.875rem;
            line-height: 1.5;
        }

        .booking-alert--error {
            border: 1px solid #FECACA;
            background: #FEF2F2;
            color: #991B1B;
        }

        .booking-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.25rem;
        }

        .booking-field {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            min-width: 0;
        }

        .booking-field--full {
            grid-column: 1 / -1;
        }

        .booking-field label {
            color: var(--ink, #1C1917);
            font-size: 0.85rem;
            font-weight: 650;
        }

        .booking-field label span[aria-hidden="true"] {
            color: var(--brand, #C2410C);
        }

        .booking-optional {
            color: #78716C;
            font-weight: 400;
        }

        .booking-input {
            width: 100%;
            min-height: 3rem;
            padding: 0.75rem 0.95rem;
            border: 1px solid #D6D0C7;
            border-radius: 0.7rem;
            outline: none;
            background: #FFFFFF;
            color: var(--ink, #1C1917);
            font: inherit;
            font-size: 0.95rem;
            transition: border-color 160ms ease, box-shadow 160ms ease, background-color 160ms ease;
        }

        .booking-input::placeholder {
            color: #A8A29E;
        }

        .booking-input:focus {
            border-color: var(--brand, #C2410C);
            box-shadow: 0 0 0 3px rgba(194, 65, 12, 0.14);
        }

        .booking-input.is-invalid {
            border-color: #DC2626;
            background: #FFFBFB;
        }

        .booking-textarea {
            min-height: 7.5rem;
            resize: vertical;
        }

        .booking-error {
            margin: 0;
            color: #B91C1C;
            font-size: 0.78rem;
            line-height: 1.4;
        }

        .booking-submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 3.25rem;
            margin-top: 1.75rem;
            padding: 0.875rem 1.5rem;
            border: 1px solid var(--brand, #C2410C);
            border-radius: 0.75rem;
            background: var(--brand, #C2410C);
            color: #FFFFFF;
            cursor: pointer;
            font: inherit;
            font-size: 0.95rem;
            font-weight: 700;
            letter-spacing: 0.01em;
            transition: background-color 160ms ease, border-color 160ms ease, transform 160ms ease;
        }

        .booking-submit:hover {
            border-color: #9A3412;
            background: #9A3412;
            transform: translateY(-1px);
        }

        .booking-submit:focus-visible {
            outline: 3px solid rgba(194, 65, 12, 0.25);
            outline-offset: 2px;
        }

        .booking-disclaimer {
            margin: 1rem 0 0;
            color: #78716C;
            font-size: 0.75rem;
            line-height: 1.55;
            text-align: center;
        }

        @media (max-width: 880px) {
            .booking-page {
                padding-top: 3rem;
            }

            .booking-container {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .booking-intro h1 {
                max-width: none;
            }

            .booking-benefits {
                margin-top: 1.5rem;
            }
        }

        @media (max-width: 560px) {
            .booking-page {
                padding-right: 1rem;
                padding-left: 1rem;
            }

            .booking-grid {
                grid-template-columns: 1fr;
            }

            .booking-field--full {
                grid-column: auto;
            }

            .booking-card {
                border-radius: 1.15rem;
            }
        }
    </style>
@endsection
