@extends('layouts.base')

@section('title', 'Booking Meja')
@section('description', 'Formulir reservasi meja untuk 2–20 orang. Kasir akan mengonfirmasi via WhatsApp.')

@section('body')
    @include('partials.site-navbar')

    <main>
        @include('partials.page-head', [
            'eyebrow' => 'Reservasi',
            'title' => 'Pesan meja.',
            'lead' => 'Isi detailnya, kasir akan mengonfirmasi via WhatsApp maksimal 1 jam pada jam operasional.',
            'crumbs' => ['Booking' => null],
        ])

        <section class="section pt-0">
            <div class="container">
                <div class="row g-4 g-lg-5">
                    <div class="col-lg-7">
                        <div class="card-soft">
                            <div class="card-body p-4 p-lg-5">
                                <form class="row g-3" data-demo-form novalidate>
                                    <div class="col-md-6">
                                        <label class="form-label" for="booking-name">Nama lengkap</label>
                                        <input class="form-control" id="booking-name" name="name" type="text"
                                            autocomplete="name" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="booking-phone">No. WhatsApp</label>
                                        <input class="form-control" id="booking-phone" name="phone" type="tel"
                                            autocomplete="tel" placeholder="0812-3456-7890" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="booking-date">Tanggal</label>
                                        <input class="form-control" id="booking-date" name="date" type="date"
                                            min="{{ date('Y-m-d') }}" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="booking-time">Jam</label>
                                        <select class="form-select" id="booking-time" name="time" required>
                                            <option value="" selected disabled>Pilih jam</option>
                                            @for ($hour = 11; $hour <= 21; $hour++)
                                                <option value="{{ sprintf('%02d:00', $hour) }}">
                                                    {{ sprintf('%02d.00', $hour) }}</option>
                                                @if ($hour < 21)
                                                    <option value="{{ sprintf('%02d:30', $hour) }}">
                                                        {{ sprintf('%02d.30', $hour) }}</option>
                                                @endif
                                            @endfor
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="booking-guests">Jumlah orang</label>
                                        <select class="form-select" id="booking-guests" name="guests" required>
                                            @for ($guest = 1; $guest <= 12; $guest++)
                                                <option value="{{ $guest }}" @selected($guest === 2)>{{ $guest }} orang</option>
                                            @endfor
                                            <option value="13+">Lebih dari 12 orang</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="booking-area">Area</label>
                                        <select class="form-select" id="booking-area" name="area" required>
                                            <option value="indoor" selected>Dalam ruangan</option>
                                            <option value="teras">Teras</option>
                                            <option value="private">Private room (maks. 10)</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="booking-notes">Catatan <span
                                                class="text-soft fw-normal">(opsional)</span></label>
                                        <textarea class="form-control" id="booking-notes" name="notes" rows="3"
                                            placeholder="Alergi, perayaan, atau kebutuhan khusus"></textarea>
                                    </div>
                                    <div class="col-12">
                                        <button class="btn btn-brand w-100 py-2" type="submit">Kirim permintaan</button>
                                        <p class="form-text mt-2 mb-0">
                                            Ini permintaan reservasi, bukan konfirmasi. Kasir akan menghubungi
                                            via WhatsApp.
                                        </p>
                                    </div>
                                    <div class="col-12" data-form-success hidden>
                                        <div class="alert alert-success mb-0" role="status">
                                            Permintaan reservasi diterima. Kasir akan mengonfirmasi via WhatsApp
                                            maksimal 1 jam pada jam operasional.
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="card-soft mb-3">
                            <div class="card-body">
                                <h2 class="h5 mb-3">Jam buka</h2>
                                <ul class="info-list">
                                    <li><span class="text-soft">Senin–Kamis</span><strong>11.00–22.00</strong></li>
                                    <li><span class="text-soft">Jumat–Sabtu</span><strong>11.00–23.00</strong></li>
                                    <li><span class="text-soft">Minggu</span><strong>11.00–22.00</strong></li>
                                </ul>
                            </div>
                        </div>

                        <div class="card-soft mb-3">
                            <div class="card-body">
                                <h2 class="h5 mb-3">Sebelum booking</h2>
                                <ul class="check-list">
                                    <li><i class="bi bi-check-circle-fill"></i> Meja ditahan 15 menit dari waktu reservasi.</li>
                                    <li><i class="bi bi-check-circle-fill"></i> Grup di atas 8 orang mohon booking H-1.</li>
                                    <li><i class="bi bi-check-circle-fill"></i> Private room untuk maksimal 10 orang.</li>
                                    <li><i class="bi bi-check-circle-fill"></i> Anak-anak dan kursi bayi tersedia.</li>
                                </ul>
                            </div>
                        </div>

                        <div class="card-soft">
                            <div class="card-body">
                                <h2 class="h5 mb-2">Butuh bantuan?</h2>
                                <p class="text-soft small mb-3">
                                    Untuk grup besar atau kebutuhan khusus, hubungi kami langsung.
                                </p>
                                <div class="d-flex flex-column flex-sm-row gap-2">
                                    <a class="btn btn-outline-ink btn-sm px-3" href="tel:+62215550123">
                                        <i class="bi bi-telephone me-1"></i>(021) 555-0123
                                    </a>
                                    <a class="btn btn-outline-ink btn-sm px-3" href="https://wa.me/6281234567890">
                                        <i class="bi bi-whatsapp me-1"></i>WhatsApp
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    @include('partials.site-footer')
@endsection
