@extends('layouts.base')

@section('title', 'Tentang Kami')
@section('description', 'Cerita trattoria kami: resep keluarga, pasta buatan tangan, dan bahan segar dari pasar.')

@section('body')
    @include('partials.site-navbar')

    <main>
        @include('partials.page-head', [
            'eyebrow' => 'Cerita kami',
            'title' => 'Dari buku resep nonna.',
            'lead' => 'Kami membuka trattoria kecil di Senopati pada 2019 dengan satu oven batu dan satu prinsip: masak seperti di rumah, untuk tamu yang kami anggap keluarga.',
            'crumbs' => ['Tentang' => null],
        ])

        <section class="section pt-0">
            <div class="container">
                <div class="row align-items-center g-4 g-lg-5">
                    <div class="col-lg-6">
                        <div class="story-media">
                            <img class="story-media-main" src="{{ asset('img/card-interior-modern.webp') }}"
                                alt="Ruang makan trattoria" loading="lazy" decoding="async">
                            <img class="story-media-inset" src="{{ asset('img/thumb-about-1.webp') }}"
                                alt="Sudut ruang makan dengan lampu hangat" loading="lazy" decoding="async">
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <h2 class="display-6 mb-3">Menu yang tidak terburu-buru.</h2>
                        <p class="text-soft">
                            Semuanya dimulai dari buku catatan Nonna Lucia: resep pasta yang ditulis tangan,
                            tanpa takaran pasti. Marco, cucunya, membawa buku itu ke Jakarta dan mulai
                            menggulung pasta di dapur kecil bersama dua orang.
                        </p>
                        <p class="text-soft">
                            Hari ini dapur kami lebih besar, tetapi caranya tetap sama. Pasta digulung setiap
                            pagi, tomat dimasak perlahan, dan pizza dipanggang di oven batu 400°C. Tidak ada
                            yang disiapkan jauh-jauh hari.
                        </p>
                        <p class="text-soft mb-0">
                            Kami percaya makan malam yang baik tidak harus rumit. Cukup bahan segar, api yang
                            tepat, dan waktu untuk menikmatinya.
                        </p>

                        <div class="row g-3 mt-4">
                            <div class="col-4">
                                <div class="stat">
                                    <span class="stat-value">2019</span>
                                    <span class="stat-label">Berdiri sejak</span>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="stat">
                                    <span class="stat-value">24</span>
                                    <span class="stat-label">Menu di dapur</span>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="stat">
                                    <span class="stat-value">4,9</span>
                                    <span class="stat-label">Rating tamu</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="section section--surface">
            <div class="container">
                <div class="text-center mb-4">
                    <p class="eyebrow mb-1">Yang kami jaga</p>
                    <h2 class="h1 mb-0">Tiga hal, setiap hari.</h2>
                </div>

                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="service-card">
                            <span class="service-icon"><i class="bi bi-basket" aria-hidden="true"></i></span>
                            <h3>Bahan harian</h3>
                            <p>
                                Sayur, ikan, dan daging dibeli dari pasar setiap pagi. Menu bisa habis lebih
                                cepat — itu kabar baik.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="service-card">
                            <span class="service-icon"><i class="bi bi-egg-fried" aria-hidden="true"></i></span>
                            <h3>Pasta buatan tangan</h3>
                            <p>
                                Digulung setiap pagi dalam porsi kecil. Teksturnya lebih kasar, jadi saus
                                menempel lebih baik.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="service-card">
                            <span class="service-icon"><i class="bi bi-fire" aria-hidden="true"></i></span>
                            <h3>Oven batu</h3>
                            <p>
                                Pizza dipanggang 400°C selama 90 detik. Pinggirnya menggelembung, bagian
                                tengahnya tetap lembut.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="section">
            <div class="container">
                <div class="row align-items-center g-4 g-lg-5">
                    <div class="col-lg-5">
                        <p class="eyebrow mb-2">Dapur terbuka</p>
                        <h2 class="display-6 mb-3">Lihat pesananmu dibuat.</h2>
                        <p class="text-soft">
                            Dapur kami terbuka ke ruang makan. Duduk di counter, dan kamu bisa melihat pasta
                            digulung, saus diaduk, dan pizza masuk ke oven. Kami tidak menyembunyikan apa pun
                            — termasuk saat pesanan sedang ramai.
                        </p>

                        <ul class="check-list mt-4">
                            <li><i class="bi bi-check-circle-fill"></i> Counter 6 kursi untuk makan sambil melihat dapur.</li>
                            <li><i class="bi bi-check-circle-fill"></i> Pasta digulung tangan setiap pagi.</li>
                            <li><i class="bi bi-check-circle-fill"></i> Oven batu dipanaskan sejak pukul 10.00.</li>
                        </ul>
                    </div>

                    <div class="col-lg-7">
                        <img class="rounded-lg w-100 detail-media" src="{{ asset('img/about-3.webp') }}"
                            alt="Chef menyiapkan hidangan di dapur" loading="lazy" decoding="async">
                    </div>
                </div>
            </div>
        </section>

        <section class="section section--surface">
            <div class="container">
                <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
                    <div>
                        <p class="eyebrow mb-1">Tim</p>
                        <h2 class="h1 mb-0">Orang di balik dapur.</h2>
                    </div>
                    <a class="link-arrow" href="{{ route('team') }}">Kenali tim <i class="bi bi-arrow-right"></i></a>
                </div>

                <div class="row g-3">
                    @foreach ($team as $member)
                        <div class="col-6 col-lg-3">
                            @include('partials.team-mini', ['member' => $member])
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        @include('partials.cta-band')
    </main>

    @include('partials.site-footer')
@endsection
