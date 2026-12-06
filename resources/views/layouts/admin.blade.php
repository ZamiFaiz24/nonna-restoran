<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') &middot; Restoran</title>
    <style>
        :root {
            --canvas: #FAF7F2;
            --brand: #C2410C;
            --ink: #1C1917;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background-color: var(--canvas);
            color: var(--ink);
        }

        .admin-nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 1rem 1.5rem;
            background-color: var(--ink);
            color: var(--canvas);
        }

        .admin-nav a {
            color: inherit;
            text-decoration: none;
        }

        .admin-nav__brand {
            font-size: 1.05rem;
            font-weight: 700;
            letter-spacing: .02em;
        }

        .admin-nav__links {
            display: flex;
            align-items: center;
            gap: .75rem;
        }

        .admin-nav__link {
            padding: .5rem .75rem;
            border-radius: .5rem;
            font-size: .9rem;
            transition: background-color .15s ease;
        }

        .admin-nav__link:hover,
        .admin-nav__link.is-active {
            background-color: rgba(250, 247, 242, .12);
        }

        .admin-nav__logout {
            padding: .5rem .9rem;
            border: 1px solid var(--brand);
            border-radius: .5rem;
            background: transparent;
            color: var(--canvas);
            font: inherit;
            font-size: .9rem;
            cursor: pointer;
            transition: background-color .15s ease;
        }

        .admin-nav__logout:hover {
            background-color: var(--brand);
        }

        main {
            max-width: 1100px;
            margin: 0 auto;
            padding: 2rem 1.5rem;
        }

        .page-title {
            margin: 0;
            font-size: 1.5rem;
        }

        .page-subtitle {
            margin: .35rem 0 1.5rem;
            color: #57534E;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .stat-card {
            padding: 1.25rem;
            background-color: #FFFFFF;
            border: 1px solid rgba(28, 25, 23, .08);
            border-radius: .75rem;
            box-shadow: 0 1px 2px rgba(28, 25, 23, .04);
        }

        .stat-card__label {
            margin: 0;
            font-size: .8rem;
            font-weight: 600;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #78716C;
        }

        .stat-card__value {
            margin: .5rem 0 0;
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--ink);
        }

        .stat-card--brand {
            border-top: 3px solid var(--brand);
        }

        .stat-card--brand .stat-card__value {
            color: var(--brand);
        }
    </style>
    @stack('styles')
</head>
<body>
    <nav class="admin-nav">
        <a class="admin-nav__brand" href="{{ route('admin.dashboard') }}">Restoran Admin</a>

        <div class="admin-nav__links">
            <a class="admin-nav__link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"
               href="{{ route('admin.dashboard') }}">Dashboard</a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="admin-nav__logout">Logout</button>
            </form>
        </div>
    </nav>

    <main>
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
