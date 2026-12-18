@php
    $currentUser = auth()->user();
    $currentRole = $currentUser?->role;

    $roleLabel = match ($currentRole) {
        'admin' => 'Admin',
        'kasir' => 'Kasir',
        'kitchen' => 'Kitchen',
        default => $currentRole ? ucfirst($currentRole) : 'Pengguna',
    };

    $homeUrl = match ($currentRole) {
        'kasir' => route('kasir.index'),
        'kitchen' => route('kitchen.index'),
        default => route('admin.dashboard'),
    };

    $navigation = [
        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'roles' => ['admin']],
        ['label' => 'Monitoring Pesanan', 'route' => 'admin.orders.index', 'pattern' => 'admin.orders.*', 'roles' => ['admin']],
        ['label' => 'Monitoring Booking', 'route' => 'admin.bookings.index', 'pattern' => 'admin.bookings.*', 'roles' => ['admin']],
        ['label' => 'Menu', 'route' => 'admin.menus.index', 'pattern' => 'admin.menus.*', 'roles' => ['admin']],
        ['label' => 'Meja', 'route' => 'admin.tables.index', 'pattern' => 'admin.tables.*', 'roles' => ['admin']],
        ['label' => 'Laporan', 'route' => 'admin.reports.index', 'pattern' => 'admin.reports.*', 'roles' => ['admin']],
        ['label' => 'Pesanan', 'route' => 'kasir.index', 'pattern' => 'kasir.index', 'roles' => ['kasir']],
        ['label' => 'Booking', 'route' => 'kasir.booking.index', 'pattern' => 'kasir.booking.*', 'roles' => ['kasir']],
        ['label' => 'Tagihan Meja', 'route' => 'kasir.bills.index', 'pattern' => 'kasir.bills.*', 'roles' => ['kasir']],
        ['label' => 'Riwayat pembayaran', 'route' => 'kasir.payments.index', 'pattern' => 'kasir.payments.*', 'roles' => ['kasir']],
        ['label' => 'Antrean', 'route' => 'kitchen.index', 'pattern' => 'kitchen.index', 'roles' => ['kitchen']],
        ['label' => 'Riwayat', 'route' => 'kitchen.history.index', 'pattern' => 'kitchen.history.*', 'roles' => ['kitchen']],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $roleLabel) &middot; {{ config('app.name', 'Nonna Trattoria') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('img/logo/nonna-trattoria-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/logo/nonna-trattoria-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --canvas: #FAF7F2;
            --surface: #FFFFFF;
            --surface-muted: #FBF8F4;
            --brand: #C2410C;
            --brand-soft: #FDF0E8;
            --brand-strong: #9A3412;
            --ink: #1C1917;
            --basil: #15803D;
            --gold: #CA8A04;
            --muted: #78716C;
            --line: #E7E5E4;
            --line-strong: #DFD7CC;
        }

        * {
            box-sizing: border-box;
        }

        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin: 0;
            font-family: "Poppins", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background-color: #FFFFFF;
            color: var(--ink);
            -webkit-font-smoothing: antialiased;
        }

        .site-header {
            position: sticky;
            top: 0;
            z-index: 40;
            background-color: rgba(255, 255, 255, .97);
            border-bottom: 1px solid var(--line);
            backdrop-filter: blur(10px);
        }

        .admin-header__top {
            display: flex;
            align-items: center;
            gap: 1.25rem;
            max-width: 1440px;
            margin: 0 auto;
            padding: .9rem 1.75rem;
        }

        .admin-brand {
            display: inline-flex;
            align-items: center;
            flex: 0 0 auto;
            gap: .6rem;
            color: var(--ink);
            font-size: 1.05rem;
            font-weight: 800;
            letter-spacing: -.01em;
            text-decoration: none;
        }

        .admin-brand__mark {
            display: block;
            flex: 0 0 auto;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: contain;
        }

        .admin-brand__text {
            display: flex;
            flex-direction: column;
            line-height: 1;
        }

        .admin-brand__name {
            font-family: "Fraunces", Georgia, "Times New Roman", serif;
            font-size: 1.15rem;
            font-weight: 600;
            letter-spacing: -.015em;
        }

        .admin-brand__sub {
            margin-top: .18rem;
            font-family: "Poppins", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            font-size: .55rem;
            font-weight: 600;
            letter-spacing: .24em;
            text-transform: uppercase;
            color: var(--muted);
        }

        .admin-search {
            display: flex;
            align-items: center;
            flex: 1 1 320px;
            gap: .55rem;
            max-width: 460px;
            margin: 0 auto;
            padding: .55rem .9rem;
            border: 1px solid var(--line);
            border-radius: 999px;
            background-color: var(--surface-muted);
            color: var(--muted);
            transition: border-color .15s ease, background-color .15s ease, box-shadow .15s ease;
        }

        .admin-search:focus-within {
            border-color: #E7C9B8;
            background-color: #FFFFFF;
            box-shadow: 0 0 0 4px rgba(194, 65, 12, .08);
        }

        .admin-search input {
            width: 100%;
            border: 0;
            outline: 0;
            background: transparent;
            color: var(--ink);
            font: inherit;
            font-size: .85rem;
        }

        .admin-search input::placeholder {
            color: #A8A29E;
        }

        .admin-actions {
            display: flex;
            align-items: center;
            flex: 0 0 auto;
            gap: .6rem;
        }

        .admin-icon-btn {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border: 1px solid var(--line);
            border-radius: 50%;
            background-color: #FFFFFF;
            color: var(--muted);
            cursor: pointer;
            transition: border-color .15s ease, color .15s ease, background-color .15s ease;
        }

        .admin-icon-btn:hover {
            border-color: var(--line-strong);
            background-color: var(--surface-muted);
            color: var(--ink);
        }

        .admin-icon-btn__dot {
            position: absolute;
            top: 9px;
            right: 10px;
            width: 6px;
            height: 6px;
            border: 1px solid #FFFFFF;
            border-radius: 50%;
            background-color: var(--brand);
        }

        .admin-profile {
            position: relative;
        }

        .admin-profile__summary {
            cursor: pointer;
            list-style: none;
        }

        .admin-profile__summary::-webkit-details-marker {
            display: none;
        }

        .admin-profile__chevron {
            flex: 0 0 auto;
            color: var(--muted);
            transition: transform .15s ease;
        }

        .admin-profile[open] .admin-profile__chevron {
            transform: rotate(180deg);
        }

        .admin-profile__menu {
            position: absolute;
            top: calc(100% + .55rem);
            right: 0;
            z-index: 50;
            width: 13rem;
            overflow: hidden;
            padding: .4rem;
            border: 1px solid var(--line);
            border-radius: 12px;
            background-color: #FFFFFF;
            box-shadow: 0 18px 40px rgba(28, 25, 23, .12);
        }

        .admin-profile__link {
            display: flex;
            align-items: center;
            width: 100%;
            padding: .55rem .7rem;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: var(--ink);
            font: inherit;
            font-size: .8rem;
            font-weight: 600;
            text-align: left;
            text-decoration: none;
            cursor: pointer;
            transition: background-color .15s ease, color .15s ease;
        }

        .admin-profile__link:hover {
            background-color: var(--surface-muted);
            color: var(--brand);
        }

        .admin-profile__link--danger {
            color: var(--brand);
        }

        .admin-profile__divider {
            height: 1px;
            margin: .35rem .2rem;
            background-color: var(--line);
        }

        .admin-profile__logout-form {
            margin: 0;
        }

        .admin-user {
            display: flex;
            align-items: center;
            gap: .55rem;
            padding-left: .15rem;
        }

        .admin-user__avatar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background-color: var(--brand-soft);
            color: var(--brand);
            font-size: .8rem;
            font-weight: 800;
            text-transform: uppercase;
        }

        .admin-user__meta {
            display: flex;
            flex-direction: column;
            line-height: 1.15;
        }

        .admin-user__name {
            max-width: 16ch;
            overflow: hidden;
            font-size: .82rem;
            font-weight: 700;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .admin-user__role {
            color: var(--muted);
            font-size: .62rem;
            font-weight: 800;
            letter-spacing: .09em;
            text-transform: uppercase;
        }

        .admin-logout {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            padding: .5rem .85rem;
            border: 1px solid var(--line-strong);
            border-radius: 999px;
            background-color: #FFFFFF;
            color: var(--ink);
            font: inherit;
            font-size: .8rem;
            font-weight: 700;
            cursor: pointer;
            transition: border-color .15s ease, color .15s ease, background-color .15s ease;
        }

        .admin-logout:hover {
            border-color: var(--brand);
            background-color: var(--brand-soft);
            color: var(--brand);
        }

        .admin-nav {
            display: flex;
            align-items: center;
            gap: 1.6rem;
            max-width: 1440px;
            margin: 0 auto;
            padding: 0 1.75rem;
            overflow-x: auto;
            scrollbar-width: none;
        }

        .admin-nav::-webkit-scrollbar {
            display: none;
        }

        .admin-nav__link {
            position: relative;
            padding: .85rem .1rem;
            border-bottom: 2px solid transparent;
            color: var(--muted);
            font-size: .86rem;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            transition: color .15s ease, border-color .15s ease;
        }

        .admin-nav__link:hover {
            color: var(--ink);
        }

        .admin-nav__link.is-active {
            border-bottom-color: var(--brand);
            color: var(--brand);
        }

        .admin-nav__link.is-disabled {
            color: var(--muted);
            cursor: default;
            opacity: .55;
        }

        main {
            flex: 1 0 auto;
            width: calc(100% - 2.5rem);
            max-width: 1240px;
            margin: 1.25rem auto 2.5rem;
            padding: .5rem 0 2rem;
        }

        main.main--wide {
            width: calc(100% - 2.5rem);
            max-width: 1600px;
        }

        .page-head {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .page-head h1 {
            margin: 0;
            font-size: 1.6rem;
            font-weight: 800;
            letter-spacing: -.02em;
        }

        .page-sub {
            margin: .35rem 0 0;
            color: var(--muted);
            font-size: .88rem;
        }

        .eyebrow {
            margin: 0 0 .35rem;
            color: var(--brand);
            font-size: .7rem;
            font-weight: 800;
            letter-spacing: .16em;
            text-transform: uppercase;
        }

        .page-title {
            margin: 0;
            font-size: 1.55rem;
            font-weight: 800;
            letter-spacing: -.02em;
        }

        .page-subtitle {
            margin: .35rem 0 1.5rem;
            color: var(--muted);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .stat-card {
            padding: 1.15rem 1.25rem;
            border: 1px solid var(--line);
            border-radius: 14px;
            background-color: var(--surface-muted);
        }

        .stat-card__label {
            margin: 0;
            color: var(--muted);
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .stat-card__value {
            margin: .45rem 0 0;
            color: var(--ink);
            font-size: 1.7rem;
            font-weight: 800;
            line-height: 1;
        }

        .stat-card--brand {
            border-color: #F0D6C8;
            background-color: var(--brand-soft);
        }

        .stat-card--brand .stat-card__value {
            color: var(--brand);
        }

        .flash-stack {
            display: flex;
            flex-direction: column;
            gap: .5rem;
            margin-bottom: 1.25rem;
        }

        .flash-alert {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: .75rem;
            padding: .85rem 1rem;
            border: 1px solid transparent;
            border-radius: 12px;
            box-shadow: 0 18px 40px rgba(28, 25, 23, .16);
            font-size: .9rem;
            animation: flashIn .25s ease-out;
            transition: opacity .3s ease, transform .3s ease;
            pointer-events: auto;
        }

        .flash-alert span {
            line-height: 1.4;
        }

        .flash-alert.is-leaving {
            opacity: 0;
            transform: translateX(.75rem);
        }

        .flash-alert--success {
            border-color: #BBF7D0;
            background-color: #DCFCE7;
            color: #166534;
        }

        .flash-alert--error {
            border-color: #FECACA;
            background-color: #FEE2E2;
            color: #991B1B;
        }

        .flash-alert__close {
            flex: 0 0 auto;
            padding: 0;
            border: 0;
            background: transparent;
            color: inherit;
            font-size: 1.2rem;
            line-height: 1;
            cursor: pointer;
            opacity: .65;
        }

        .flash-alert__close:hover,
        .flash-alert__close:focus-visible {
            opacity: 1;
        }

        .body--kitchen .admin-actions {
            margin-left: auto;
        }

        @keyframes flashIn {
            from {
                opacity: 0;
                transform: translateY(-.5rem) translateX(.75rem);
            }

            to {
                opacity: 1;
                transform: translateY(0) translateX(0);
            }
        }

        @media (max-width: 1024px) {
            .admin-header__top {
                flex-wrap: wrap;
                gap: .75rem 1rem;
                padding: .8rem 1.25rem;
            }

            .admin-search {
                order: 3;
                flex-basis: 100%;
                max-width: none;
                margin: .1rem 0 0;
            }

            .admin-actions {
                margin-left: auto;
            }

            .admin-nav {
                padding: 0 1.25rem;
            }

            main,
            main.main--wide {
                width: calc(100% - 1.75rem);
                margin: 1rem auto 1.75rem;
            }
        }

        @media (max-width: 640px) {
            .admin-brand__name {
                font-size: 1rem;
            }

            .admin-brand__sub {
                font-size: .5rem;
                letter-spacing: .2em;
            }

            .admin-user__meta {
                display: none;
            }

            main,
            main.main--wide {
                width: calc(100% - 1.5rem);
                margin: .85rem auto 1.25rem;
                padding: 0 0 1.25rem;
            }

            .page-head h1 {
                font-size: 1.4rem;
            }
        }

        @media print {
            .site-header,
            .flash-stack {
                display: none !important;
            }

            body {
                background-color: #FFFFFF;
            }

            main,
            main.main--wide {
                width: 100%;
                max-width: 100%;
                margin: 0;
                padding: 0;
                border: 0;
                border-radius: 0;
                box-shadow: none;
            }
        }
    </style>
    @vite('resources/css/app-tokens.css')
    @stack('head')
    @stack('styles')
</head>
<body class="@yield('body-class')">
    <header class="site-header">
        <div class="admin-header__top">
            <a class="admin-brand" href="{{ $homeUrl }}">
                <img class="admin-brand__mark" src="{{ asset('img/logo/nonna-trattoria-mark-sm.png') }}" alt=""
                    width="38" height="38" decoding="async">
                <span class="admin-brand__text">
                    <span class="admin-brand__name">Nonna</span>
                    <span class="admin-brand__sub">Trattoria</span>
                </span>
            </a>

            <form method="GET" class="admin-search" role="search">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/>
                    <path d="m20 20-3.2-3.2"/>
                </svg>
                <input type="search"
                       name="search"
                       value="{{ is_string(request('search')) ? request('search') : '' }}"
                       placeholder="@yield('search-placeholder', 'Cari pesanan, meja, atau pelanggan...')"
                       aria-label="Pencarian"
                       autocomplete="off"
                       spellcheck="false"
                       enterkeyhint="search">
            </form>

            <div class="admin-actions">
                <button type="button"
                        class="admin-icon-btn admin-notif"
                        aria-label="Notifikasi"
                        title="Notifikasi">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 8a6 6 0 1 0-12 0c0 5-2 6-2 6h16s-2-1-2-6"/>
                        <path d="M13.7 20a2 2 0 0 1-3.4 0"/>
                    </svg>
                </button>

                <details class="admin-profile">
                    <summary class="admin-user admin-profile__summary">
                        <span class="admin-user__avatar" aria-hidden="true">
                            {{ mb_strtoupper(mb_substr($currentUser?->name ?? 'U', 0, 1)) }}
                        </span>
                        <span class="admin-user__meta">
                            <span class="admin-user__name">{{ $currentUser?->name ?? 'Pengguna' }}</span>
                            <span class="admin-user__role">{{ $roleLabel }}</span>
                        </span>
                        <svg class="admin-profile__chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </summary>

                    <div class="admin-profile__menu">
                        @if ($currentRole === 'admin')
                            <a href="{{ route('admin.categories.index') }}" class="admin-profile__link">
                                Kategori
                            </a>
                            <a href="{{ route('admin.users.index') }}" class="admin-profile__link">
                                Pengguna
                            </a>
                            <a href="{{ route('admin.settings.index') }}" class="admin-profile__link">
                                Pengaturan
                            </a>
                            <div class="admin-profile__divider" aria-hidden="true"></div>
                        @endif

                        <form method="POST" action="{{ route('logout') }}" class="admin-profile__logout-form">
                            @csrf
                            <button type="submit" class="admin-profile__link admin-profile__link--danger">
                                Logout
                            </button>
                        </form>
                    </div>
                </details>
            </div>
        </div>

        <nav class="admin-nav" aria-label="Navigasi panel">
            @foreach ($navigation as $item)
                @if (in_array($currentRole, $item['roles'], true))
                    @if (\Illuminate\Support\Facades\Route::has($item['route']))
                        @php($active = request()->routeIs($item['pattern']))

                        <a class="admin-nav__link {{ $active ? 'is-active' : '' }}"
                           href="{{ route($item['route']) }}"
                           @if ($active) aria-current="page" @endif>
                            {{ $item['label'] }}
                        </a>
                    @else
                        <span class="admin-nav__link is-disabled" aria-disabled="true" title="Segera hadir">
                            {{ $item['label'] }}
                        </span>
                    @endif
                @endif
            @endforeach
        </nav>
    </header>

    <main id="main-content" class="@yield('main-class')">
        @if (session('success') || session('error'))
            <div class="flash-stack" aria-live="polite">
                @if (session('success'))
                    <div class="flash-alert flash-alert--success" role="status">
                        <span>{{ session('success') }}</span>
                        <button type="button" class="flash-alert__close" aria-label="Tutup notifikasi">&times;</button>
                    </div>
                @endif

                @if (session('error'))
                    <div class="flash-alert flash-alert--error" role="alert">
                        <span>{{ session('error') }}</span>
                        <button type="button" class="flash-alert__close" aria-label="Tutup notifikasi">&times;</button>
                    </div>
                @endif
            </div>
        @endif

        @yield('body')
    </main>

    <script>
        document.querySelectorAll('.flash-alert').forEach(function (alert) {
            var closeButton = alert.querySelector('.flash-alert__close');

            var dismiss = function () {
                alert.classList.add('is-leaving');

                window.setTimeout(function () {
                    alert.remove();
                }, 300);
            };

            var timeout = window.setTimeout(dismiss, 6000);

            if (closeButton) {
                closeButton.addEventListener('click', function () {
                    window.clearTimeout(timeout);
                    dismiss();
                });
            }
        });
    </script>

    @stack('scripts')
</body>
</html>
