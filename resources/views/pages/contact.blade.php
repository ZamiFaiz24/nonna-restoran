@extends('layouts.base')

@section('title', 'Kontak')
@section('description', 'Alamat, telepon, jam buka, dan formulir kontak trattoria di Senopati, Jakarta.')

@section('body')
    @include('partials.site-navbar')

    <main>
        @include('partials.page-head', [
            'eyebrow' => 'Kontak',
            'title' => 'Mampir atau hubungi kami.',
            'lead' => 'Untuk reservasi, pertanyaan menu, atau acara kelompok — tim kami siap membantu.',
            'crumbs' => ['Kontak' => null],
        ])

        <section class="section pt-0">
            <div class="container">
                <div class="row g-3 mb-4 mb-lg-5">
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="feature">
                            <span class="feature-icon"><i class="bi bi-geo-alt" aria-hidden="true"></i></span>
                            <div>
                                <strong>Alamat</strong>
                                <p>Jl. Senopati No. 27, Kebayoran Baru, Jakarta Selatan</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="feature">
                            <span class="feature-icon"><i class="bi bi-telephone" aria-hidden="true"></i></span>
                            <div>
                                <strong>Telepon &amp; WhatsApp</strong>
                                <p><a class="text-soft" href="tel:+62215550123">(021) 555-0123</a><br>
                                    <a class="text-soft" href="https://wa.me/6281234567890">+62 812-3456-7890</a>
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="feature">
                            <span class="feature-icon"><i class="bi bi-envelope" aria-hidden="true"></i></span>
                            <div>
                                <strong>Email</strong>
                                <p><a class="text-soft" href="mailto:halo@restoran.id">halo@restoran.id</a><br>
                                    Balasan 1×24 jam</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="feature">
                            <span class="feature-icon"><i class="bi bi-clock" aria-hidden="true"></i></span>
                            <div>
                                <strong>Jam buka</strong>
                                <p>Sen–Kam 11.00–22.00<br>Jum–Sab 11.00–23.00<br>Min 11.00–22.00</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-4 g-lg-5">
                    <div class="col-lg-6">
                        <iframe class="map-embed" src="https://www.google.com/maps?q=Jl.%20Senopati%20No.%2027%2C%20Jakarta&output=embed"
                            title="Lokasi restoran di Jl. Senopati No. 27, Jakarta" loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                    </div>

                    <div class="col-lg-6">
                        <div class="card-soft">
                            <div class="card-body p-4 p-lg-5">
                                <p class="eyebrow mb-1">Kirim pesan</p>
                                <h2 class="h3 mb-3">Ada yang bisa kami bantu?</h2>

                                <form class="row g-3" data-demo-form novalidate>
                                    <div class="col-md-6">
                                        <label class="form-label" for="contact-name">Nama</label>
                                        <input class="form-control" id="contact-name" name="name" type="text"
                                            autocomplete="name" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="contact-email">Email</label>
                                        <input class="form-control" id="contact-email" name="email" type="email"
                                            autocomplete="email" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="contact-subject">Subjek</label>
                                        <select class="form-select" id="contact-subject" name="subject" required>
                                            <option value="" selected disabled>Pilih subjek</option>
                                            <option>Reservasi</option>
                                            <option>Menu &amp; alergi</option>
                                            <option>Acara kelompok</option>
                                            <option>Lainnya</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="contact-message">Pesan</label>
                                        <textarea class="form-control" id="contact-message" name="message" rows="5"
                                            required></textarea>
                                    </div>
                                    <div class="col-12">
                                        <button class="btn btn-brand w-100 py-2" type="submit">Kirim pesan</button>
                                    </div>
                                    <div class="col-12" data-form-success hidden>
                                        <div class="alert alert-success mb-0" role="status">
                                            Terima kasih! Pesanmu sudah kami terima. Kami balas dalam 1×24 jam
                                            pada hari kerja.
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        @include('partials.cta-band')
    </main>

    @include('partials.site-footer')
@endsection
