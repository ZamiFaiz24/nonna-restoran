<header class="site-header">
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 p-0" href="{{ route('home') }}">
                <img class="brand-mark" src="{{ asset('img/logo/nonna-trattoria-mark-sm.png') }}" alt=""
                    width="44" height="44" decoding="async"
                    style="display:block;width:44px;height:44px;object-fit:contain;border-radius:0;background:transparent;flex:0 0 auto;">
                <span class="brand-text">
                    <span class="brand-name">Nonna</span>
                    <span class="brand-sub">Trattoria</span>
                </span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Buka menu navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav mx-auto gap-lg-1">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}"
                            @if (request()->routeIs('home')) aria-current="page" @endif
                            href="{{ route('home') }}">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('menu', 'menu.*') ? 'active' : '' }}"
                            @if (request()->routeIs('menu', 'menu.*')) aria-current="page" @endif
                            href="{{ route('menu') }}">Menu</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('about') ? 'active' : '' }}"
                            @if (request()->routeIs('about')) aria-current="page" @endif
                            href="{{ route('about') }}">Tentang</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('contact') ? 'active' : '' }}"
                            @if (request()->routeIs('contact')) aria-current="page" @endif
                            href="{{ route('contact') }}">Kontak</a>
                    </li>
                </ul>

                <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-2 mt-3 mt-lg-0">
                    <a class="btn btn-outline-ink btn-sm px-3" href="{{ route('booking') }}">Booking meja</a>
                    <a class="btn btn-brand btn-sm px-3" href="{{ route('menu') }}">
                        <i class="bi bi-qr-code-scan me-1"></i>Pesan di meja
                    </a>
                </div>
            </div>
        </div>
    </nav>
</header>
