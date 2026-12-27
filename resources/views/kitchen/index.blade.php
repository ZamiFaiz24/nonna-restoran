@extends('layouts.admin')

@section('title', 'Panel Dapur')

@section('body-class', 'body--kitchen')

@push('head')
    @vite('resources/css/kitchen-index.css')
@endpush

@section('body')
    <div class="kitchen-page">
        <header class="kitchen-head">
            <div>
                <p class="eyebrow">Kitchen Display</p>
                <h1>Antrean Dapur</h1>
                <p class="page-sub">Pesanan yang perlu disiapkan dan sedang diproses.</p>
            </div>

            <div class="kitchen-head__side">
                <div class="kitchen-kpis">
                    <span class="kpi kpi--warn">
                        <strong data-kitchen-stat="confirmed">{{ $stats['confirmed'] }}</strong> Dikonfirmasi
                    </span>
                    <span class="kpi kpi--info">
                        <strong data-kitchen-stat="preparing">{{ $stats['preparing'] }}</strong> Diproses
                    </span>
                    <span class="kpi kpi--muted">
                        <strong data-kitchen-stat="pending_items">{{ $stats['pending_items'] }}</strong> Item Menunggu
                    </span>
                </div>

                <span class="live" data-kitchen-live>
                    <span class="live__dot" aria-hidden="true"></span>
                    <span data-kitchen-live-label>Live 5 detik</span>
                </span>

                <span class="kitchen-clock" data-kitchen-clock>--:--</span>
            </div>
        </header>

        <div id="kitchen-order-list">
            @if ($orders->isEmpty())
                <div class="kitchen-empty">
                    <span class="kitchen-empty__icon" aria-hidden="true">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 3v18M8 3v18M4 8h4"/>
                            <path d="M14 3h4a2 2 0 0 1 2 2v6a3 3 0 0 1-3 3h0a3 3 0 0 1-3-3V3Z"/>
                            <path d="M17 14v7"/>
                        </svg>
                    </span>
                    <strong>Belum ada pesanan antrean</strong>
                    <p>Pesanan terkonfirmasi dari kasir akan muncul otomatis di layar ini tanpa perlu memuat ulang halaman.</p>
                </div>
            @else
                <div class="kitchen-board">
                    @foreach (['confirmed' => 'Dikonfirmasi', 'preparing' => 'Diproses'] as $status => $groupLabel)
                        @php
                            $groupOrders = $orders->where('status', $status);
                            $isPreparing = $status === 'preparing';
                        @endphp

                        <section class="kitchen-section">
                            <div class="kitchen-section__head">
                                <h2 class="kitchen-section__title {{ $isPreparing ? 'kitchen-section__title--info' : '' }}">
                                    <span class="kitchen-section__dot" aria-hidden="true"></span>
                                    {{ $groupLabel }}
                                    <span class="kitchen-section__count">{{ $groupOrders->count() }}</span>
                                </h2>
                                <p class="kitchen-section__hint">
                                    {{ $isPreparing ? 'Sedang disiapkan dapur' : 'Menunggu untuk dimulai' }}
                                </p>
                            </div>

                            @if ($groupOrders->isEmpty())
                                <div class="kitchen-placeholder">
                                    Tidak ada pesanan {{ strtolower($groupLabel) }}.
                                </div>
                            @else
                                <div class="kitchen-grid">
                                    @foreach ($groupOrders as $order)
                                        @php
                                            $totalItems = $order->items->count();
                                            $readyItems = $order->items->where('status', 'ready')->count();
                                            $allItemsReady = $totalItems > 0 && $readyItems === $totalItems;
                                            $progress = $totalItems > 0 ? (int) round($readyItems / $totalItems * 100) : 0;
                                            $elapsed = $order->confirmed_at
                                                ? (int) $order->confirmed_at->diffInMinutes(now())
                                                : null;
                                        @endphp

                                        <article class="order-card {{ $isPreparing ? 'order-card--preparing' : '' }}"
                                                 data-order-number="{{ $order->number }}">
                                            <div class="order-card__head">
                                                <div>
                                                    <div class="order-card__number">{{ $order->number }}</div>
                                                    <div class="order-card__time">
                                                        @if ($elapsed !== null)
                                                            {{ $isPreparing ? 'Diproses' : 'Menunggu' }} <strong>{{ $elapsed }} mnt</strong> &middot;
                                                        @endif
                                                        {{ $order->confirmed_at?->format('H:i') ?? $order->created_at?->format('H:i') }}
                                                    </div>
                                                </div>

                                                <div class="order-card__badges">
                                                    <span class="badge {{ $isPreparing ? 'badge--info' : 'badge--warn' }}">
                                                        {{ $groupLabel }}
                                                    </span>

                                                    @if ($elapsed !== null && $elapsed >= 15)
                                                        <span class="badge badge--danger">Terlambat</span>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="order-card__meta">
                                                <span><span class="meta-label">Meja</span> <strong>{{ $order->table?->number ?? '-' }}</strong></span>
                                                <span><span class="meta-label">Nama</span> <strong>{{ $order->customer_name ?: '-' }}</strong></span>
                                                <span><span class="meta-label">Item</span> <strong>{{ $totalItems }} item</strong></span>
                                            </div>

                                            <div class="order-card__body">
                                                <ul class="items">
                                                    @foreach ($order->items as $item)
                                                        @php
                                                            $isItemReady = $item->status === 'ready';
                                                        @endphp

                                                        <li class="item {{ $isItemReady ? 'is-ready' : '' }}">
                                                            <span class="item__check" aria-hidden="true">
                                                                @if ($isItemReady)
                                                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                                                        <path d="M20 6 9 17l-5-5"/>
                                                                    </svg>
                                                                @endif
                                                            </span>

                                                            <div class="item__main">
                                                                <div class="item__name">{{ $item->menu_name }}</div>
                                                                <div class="item__qty">
                                                                    {{ $item->quantity }} &times; Rp {{ number_format($item->unit_price, 0, ',', '.') }}
                                                                </div>
                                                                @if ($item->notes)
                                                                    <div class="item__notes">{{ $item->notes }}</div>
                                                                @endif
                                                            </div>

                                                            @if (! $isItemReady && $isPreparing)
                                                                <div class="item__action">
                                                                    <form method="POST" action="{{ route('kitchen.order.item-ready', [$order, $item]) }}">
                                                                        @csrf
                                                                        <button type="submit" class="btn btn--ready">Tandai Siap</button>
                                                                    </form>
                                                                </div>
                                                            @endif
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </div>

                                            <div class="order-card__footer">
                                                @if ($status === 'confirmed')
                                                    <form method="POST" action="{{ route('kitchen.order.start', $order) }}">
                                                        @csrf
                                                        <button type="submit" class="btn btn--start">
                                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                                <path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11-6.86a1 1 0 0 0 0-1.72l-11-6.86A1 1 0 0 0 8 5.14Z"/>
                                                            </svg>
                                                            Mulai Pesanan
                                                        </button>
                                                    </form>
                                                @elseif ($allItemsReady)
                                                    <form method="POST" action="{{ route('kitchen.order.ready', $order) }}">
                                                        @csrf
                                                        <button type="submit" class="btn btn--done">Tandai Pesanan Siap</button>
                                                    </form>
                                                @else
                                                    <div class="progress">
                                                        <div class="progress__label">
                                                            <span>Progres item</span>
                                                            <span>{{ $readyItems }}/{{ $totalItems }} siap</span>
                                                        </div>
                                                        <div class="progress__bar"
                                                             role="progressbar"
                                                             aria-valuemin="0"
                                                             aria-valuemax="100"
                                                             aria-valuenow="{{ $progress }}">
                                                            <div class="progress__fill" style="width: {{ $progress }}%"></div>
                                                        </div>
                                                    </div>
                                                    <p class="kitchen-hint">Tandai semua item siap untuk menyelesaikan pesanan.</p>
                                                @endif
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            @endif
                        </section>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var list = document.getElementById('kitchen-order-list');

            if (!list) {
                return;
            }

            var liveBadge = document.querySelector('[data-kitchen-live]');
            var liveLabel = document.querySelector('[data-kitchen-live-label]');
            var clock = document.querySelector('[data-kitchen-clock]');
            var knownOrders = new Set();
            var isRefreshing = false;
            var isSubmitting = false;

            list.querySelectorAll('[data-order-number]').forEach(function (card) {
                knownOrders.add(card.dataset.orderNumber);
            });

            var renderClock = function () {
                if (!clock) {
                    return;
                }

                clock.textContent = new Intl.DateTimeFormat('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                }).format(new Date());
            };

            var setConnectionState = function (online) {
                if (!liveBadge) {
                    return;
                }

                liveBadge.classList.toggle('is-stale', !online);

                if (liveLabel) {
                    liveLabel.textContent = online ? 'Live 5 detik' : 'Menyambung ulang...';
                }
            };

            var highlightNewOrders = function () {
                var newest = null;

                list.querySelectorAll('[data-order-number]').forEach(function (card) {
                    var number = card.dataset.orderNumber;

                    if (knownOrders.has(number)) {
                        return;
                    }

                    knownOrders.add(number);
                    card.classList.add('is-new');
                    newest = card;

                    window.setTimeout(function () {
                        card.classList.remove('is-new');
                    }, 3600);
                });

                if (newest) {
                    newest.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            };

            var syncStats = function (doc) {
                doc.querySelectorAll('[data-kitchen-stat]').forEach(function (fresh) {
                    var current = document.querySelector('[data-kitchen-stat="' + fresh.dataset.kitchenStat + '"]');

                    if (current) {
                        current.textContent = fresh.textContent;
                    }
                });
            };

            var refresh = function () {
                if (document.hidden || isRefreshing || isSubmitting) {
                    return;
                }

                // Jangan ganti kartu saat fokus sedang berada di dalam antrean.
                if (list.contains(document.activeElement)) {
                    return;
                }

                isRefreshing = true;

                fetch(window.location.href, {
                    headers: {
                        'Accept': 'text/html',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    cache: 'no-store',
                })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('Refresh failed');
                        }

                        return response.text();
                    })
                    .then(function (html) {
                        var parser = new DOMParser();
                        var doc = parser.parseFromString(html, 'text/html');
                        var freshList = doc.getElementById('kitchen-order-list');

                        if (isSubmitting) {
                            return;
                        }

                        if (!freshList) {
                            setConnectionState(false);

                            return;
                        }

                        list.innerHTML = freshList.innerHTML;
                        syncStats(doc);
                        highlightNewOrders();
                        setConnectionState(true);
                    })
                    .catch(function () {
                        setConnectionState(false);
                    })
                    .finally(function () {
                        isRefreshing = false;
                    });
            };

            list.addEventListener('submit', function () {
                isSubmitting = true;
            });

            window.addEventListener('pageshow', function () {
                isRefreshing = false;
                isSubmitting = false;
            });

            renderClock();
            window.setInterval(renderClock, 30000);
            window.setInterval(refresh, 5000);

            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) {
                    refresh();
                }
            });
        })();
    </script>
@endpush
