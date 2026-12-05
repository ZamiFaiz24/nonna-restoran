@extends('layouts.base')

@section('title', 'Layanan')
@section('description', 'Layanan trattoria: makan di tempat, pesan lewat QR, reservasi grup, dan bawa pulang.')

@section('body')
    @include('partials.site-navbar')

    <main>
        @include('partials.page-head', [
            'eyebrow' => 'Layanan',
            'title' => 'Cara kami melayani.',
            'lead' => 'Dari makan santai di meja sampai acara kelompok — semua dengan dapur yang sama dan perhatian yang sama.',
            'crumbs' => ['Layanan' => null],
        ])

        <section class="section pt-0">
            <div class="container">
                <div class="row g-4">
                    <div class="col-md-6 col-lg-3">
                        <div class="service-card">
                            <span class="service-icon"><i class="bi bi-shop-window" aria-hidden="true"></i></span>
                            <h3>Makan di tempat</h3>
                            <p>
                                Ruang utama 40 kursi, teras, dan private room untuk 10 orang. Datang langsung
                                atau reservasi lebih dulu.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <div class="service-card">
                            <span class="service-icon"><i class="bi bi-qr-code-scan" aria-hidden="true"></i></span>
                            <h3>Pesan lewat QR</h3>
                            <p>
                                Scan kode di meja, pilih menu, dan kirim. Kasir dan dapur langsung menerima
                                pesananmu.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <div class="service-card">
                            <span class="service-icon"><i class="bi bi-calendar2-check" aria-hidden="true"></i></span>
                            <h3>Reservasi &amp; grup</h3>
                            <p>
                                Meja untuk 2–20 orang. Set menu untuk grup bisa diatur minimal sehari
                                sebelumnya.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <div class="service-card">
                            <span class="service-icon"><i class="bi bi-bag" aria-hidden="true"></i></span>
                            <h3>Bawa pulang</h3>
                            <p>
                                Pasta dan pizza dikemas siap santap. Pesan lewat WhatsApp, ambil 20 menit
                                kemudian.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="section section--surface">
            <div class="container">
                <div class="text-center mb-4">
                    <p class="eyebrow mb-1">Alur pesan</p>
                    <h2 class="h1 mb-0">Empat langkah dari meja.</h2>
                </div>

                <div class="row g-4">
                    <div class="col-6 col-lg-3">
                        <div class="step-card">
                            <span class="step-index">01</span>
                            <h3>Scan QR di meja</h3>
                            <p>Setiap meja punya kode sendiri. Tidak perlu install aplikasi.</p>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="step-card">
                            <span class="step-index">02</span>
                            <h3>Pilih &amp; kirim</h3>
                            <p>Tambahkan catatan, lalu kirim pesanan ke kasir dan dapur.</p>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="step-card">
                            <span class="step-index">03</span>
                            <h3>Dapur memasak</h3>
                            <p>Status pesanan bisa dipantau dari HP, tanpa perlu bertanya.</p>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="step-card">
                            <span class="step-index">04</span>
                            <h3>Bayar di kasir</h3>
                            <p>Tunai atau kartu, setelah pesanan dikonfirmasi dan disajikan.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="section">
            <div class="container">
                <div class="row align-items-center g-4 g-lg-5">
                    <div class="col-lg-6">
                        <img class="detail-media" src="{{ asset('img/card-interior-modern.webp') }}"
                            alt="Area makan dengan pencahayaan hangat" loading="lazy" decoding="async">
                    </div>

                    <div class="col-lg-6">
                        <p class="eyebrow mb-2">Untuk kelompok</p>
                        <h2 class="display-6 mb-3">Acara kecil, perhatian penuh.</h2>
                        <p class="text-soft">
                            Private room kami muat 10 orang, dan area utama bisa diatur untuk grup hingga
                            20 orang. Untuk ulang tahun, makan keluarga, atau makan malam tim — beri tahu
                            kami kebutuhannya.
                        </p>

                        <ul class="check-list mt-4">
                            <li><i class="bi bi-check-circle-fill"></i> Private room 10 orang, tanpa biaya tambahan.</li>
                            <li><i class="bi bi-check-circle-fill"></i> Set menu 3–4 hidangan, mulai Rp 250.000/orang.</li>
                            <li><i class="bi bi-check-circle-fill"></i> Reservasi grup minimal H-1 agar dapur bisa menyiapkan.</li>
                        </ul>

                        <div class="d-flex flex-column flex-sm-row gap-2 mt-4">
                            <a class="btn btn-brand px-4" href="{{ route('booking') }}">Booking grup</a>
                            <a class="btn btn-outline-ink px-4" href="{{ route('contact') }}">Tanya dulu</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        @include('partials.cta-band')
    </main>

    @include('partials.site-footer')
@endsection
