<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FAF7F2">
    <title>@yield('title', 'Home') - {{ config('app.name') }}</title>
    <meta name="description" content="@yield('description', 'Trattoria modern: pasta, pizza, dan cerita di meja.')">

    <link rel="icon" type="image/png" href="{{ asset('img/logo/nonna-trattoria-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/logo/nonna-trattoria-touch-icon.png') }}">

    @stack('head')

    @vite(['resources/sass/app.scss', 'resources/js/public.js', 'resources/css/app-tokens.css'])

    <style>
        .flash-stack {
            position: fixed;
            top: 1rem;
            right: 1rem;
            z-index: 1080;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            width: min(360px, calc(100vw - 2rem));
            pointer-events: none;
        }

        .flash-alert {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.75rem;
            margin-bottom: 0;
            padding: 0.85rem 1rem;
            border-radius: 0.6rem;
            font-size: 0.9rem;
            box-shadow: 0 12px 30px rgba(28, 25, 23, 0.18);
            animation: flash-slide-in 0.25s ease-out;
            transition: opacity 0.3s ease, transform 0.3s ease;
            pointer-events: auto;
        }

        .flash-alert span {
            line-height: 1.4;
        }

        .flash-alert.is-leaving {
            opacity: 0;
            transform: translateX(0.75rem);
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
            opacity: 0.65;
        }

        .flash-alert__close:hover,
        .flash-alert__close:focus-visible {
            opacity: 1;
        }

        .alert--success {
            background-color: #DCFCE7;
            color: #166534;
            border: 1px solid #BBF7D0;
        }

        .alert--error {
            background-color: #FEE2E2;
            color: #991B1B;
            border: 1px solid #FECACA;
        }

        @keyframes flash-slide-in {
            from {
                opacity: 0;
                transform: translateY(-0.5rem) translateX(0.75rem);
            }

            to {
                opacity: 1;
                transform: translateY(0) translateX(0);
            }
        }
    </style>

    @stack('styles')
</head>

<body class="@yield('body-class')">
    @if (session('table_id'))
        <nav class="public-cart-nav" aria-label="Keranjang">
            <a href="{{ route('cart') }}"
               title="Keranjang"
               style="position:fixed;top:1rem;right:1rem;z-index:1070;display:inline-flex;align-items:center;gap:.45rem;padding:.55rem .85rem;border-radius:999px;background:#C2410C;color:#FFFFFF;font-size:.85rem;font-weight:700;text-decoration:none;box-shadow:0 8px 24px rgba(28,25,23,.18)">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="9" cy="21" r="1"></circle>
                    <circle cx="20" cy="21" r="1"></circle>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                </svg>
                Keranjang ({{ count(session('cart.' . session('table_id'), [])) }})
            </a>
        </nav>
    @endif

    @if (session('success') || session('error'))
        <div class="flash-stack" aria-live="polite">
            @if (session('success'))
                <div class="alert alert--success flash-alert" role="status">
                    <span>{{ session('success') }}</span>
                    <button type="button" class="flash-alert__close" aria-label="Tutup notifikasi">&times;</button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert--error flash-alert" role="alert">
                    <span>{{ session('error') }}</span>
                    <button type="button" class="flash-alert__close" aria-label="Tutup notifikasi">&times;</button>
                </div>
            @endif
        </div>
    @endif

    @yield('body')

    <script>
        document.querySelectorAll('.flash-alert').forEach(function (element) {
            var closeButton = element.querySelector('.flash-alert__close');

            var dismiss = function () {
                element.classList.add('is-leaving');

                window.setTimeout(function () {
                    element.remove();
                }, 300);
            };

            var timeout = window.setTimeout(dismiss, 5000);

            if (closeButton) {
                closeButton.addEventListener('click', function () {
                    window.clearTimeout(timeout);
                    dismiss();
                });
            }
        });
    </script>

    @vite('resources/js/public.js')

    @stack('scripts')
</body>

</html>
