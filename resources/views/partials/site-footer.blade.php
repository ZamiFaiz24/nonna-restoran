<footer class="site-footer">
    <div class="container">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-4">
                <a class="d-inline-flex align-items-center gap-2 text-decoration-none mb-3" href="{{ route('home') }}">
                    <img class="brand-mark" src="{{ asset('img/logo/nonna-trattoria-mark-sm.png') }}" alt=""
                        width="44" height="44" decoding="async"
                        style="display:block;width:44px;height:44px;object-fit:contain;border-radius:0;background:transparent;flex:0 0 auto;">
                    <span class="brand-text">
                        <span class="footer-brand">Nonna</span>
                        <span class="brand-sub text-white-50">Trattoria</span>
                    </span>
                </a>
                <p class="small text-white-50 mb-3" style="max-width: 22rem;">
                    Pasta buatan rumah, pizza dari oven batu, dan bahan segar yang dibeli setiap pagi.
                    Pesan langsung dari meja, tanpa menunggu.
                </p>
                <div class="social-links">
                    <a href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="#" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    <a href="#" aria-label="TikTok"><i class="bi bi-tiktok"></i></a>
                </div>
            </div>

            <div class="col-6 col-lg-2">
                <h2 class="footer-title">Jelajahi</h2>
                <ul class="footer-list">
                    <li><a href="{{ route('menu') }}">Menu</a></li>
                    <li><a href="{{ route('about') }}">Tentang kami</a></li>
                    <li><a href="{{ route('booking') }}">Booking meja</a></li>
                    <li><a href="{{ route('contact') }}">Kontak</a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-3">
                <h2 class="footer-title">Jam buka</h2>
                <table class="footer-hours">
                    <tr>
                        <td class="text-white-50">Senin–Kamis</td>
                        <td>11.00–22.00</td>
                    </tr>
                    <tr>
                        <td class="text-white-50">Jumat–Sabtu</td>
                        <td>11.00–23.00</td>
                    </tr>
                    <tr>
                        <td class="text-white-50">Minggu</td>
                        <td>11.00–22.00</td>
                    </tr>
                </table>
            </div>

            <div class="col-lg-3">
                <h2 class="footer-title">Kontak</h2>
                <ul class="footer-list">
                    <li class="text-white-50">Jl. Senopati No. 27, Jakarta Selatan</li>
                    <li><a href="tel:+62215550123">(021) 555-0123</a></li>
                    <li><a href="mailto:halo@restoran.id">halo@restoran.id</a></li>
                </ul>
            </div>
        </div>

        <hr>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small text-white-50">
            <span>&copy; {{ date('Y') }} {{ config('app.name', 'Nonna Trattoria') }}. Semua hak dilindungi.</span>
            <span class="d-inline-flex flex-wrap align-items-center gap-3">
                <a href="{{ route('login') }}"><i class="bi bi-shield-lock me-1" aria-hidden="true"></i>Portal staf</a>
                <span>Dibangun dengan Laravel &amp; Bootstrap</span>
            </span>
        </div>
    </div>
</footer>
