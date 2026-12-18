@extends('layouts.admin')

@section('title', 'Panel Dapur')

@section('body-class', 'body--kitchen')

@push('head')
    <style>
        .kitchen-page{display:flex;flex-direction:column;gap:1.25rem}
        .kitchen-head{display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:1rem}
        .kitchen-head h1{margin:0;font-size:1.6rem;font-weight:800;letter-spacing:-.02em}
        .kitchen-head .page-sub{margin:.35rem 0 0;color:var(--muted);font-size:.88rem}
        .kitchen-head__side{display:flex;align-items:center;justify-content:flex-end;flex-wrap:wrap;gap:.5rem}
        .kitchen-kpis{display:flex;flex-wrap:wrap;gap:.4rem}
        .kpi{display:inline-flex;align-items:baseline;gap:.35rem;padding:.42rem .75rem;border:1px solid var(--line);border-radius:999px;background:#FFFFFF;color:var(--muted);font-size:.72rem;font-weight:800;white-space:nowrap}
        .kpi strong{font-size:.95rem;font-weight:800;color:var(--ink)}
        .kpi--warn{border-color:#FDE68A;background:#FFFBEB;color:#92400E}
        .kpi--warn strong{color:#92400E}
        .kpi--info{border-color:#BFDBFE;background:#EFF6FF;color:#1E40AF}
        .kpi--info strong{color:#1E40AF}
        .kpi--muted{border-color:var(--line);background:var(--surface-muted);color:#57534E}
        .kpi--muted strong{color:#57534E}
        .live{display:inline-flex;align-items:center;gap:.45rem;padding:.42rem .75rem;border:1px solid #BBF7D0;border-radius:999px;background:#DCFCE7;color:#166534;font-size:.72rem;font-weight:800;white-space:nowrap}
        .live__dot{width:7px;height:7px;border-radius:50%;background:var(--basil);box-shadow:0 0 0 3px rgba(21,128,61,.16);animation:kitchenPulse 1.8s ease-in-out infinite}
        .live.is-stale{border-color:#FECACA;background:#FEF2F2;color:#991B1B}
        .live.is-stale .live__dot{background:#DC2626;box-shadow:0 0 0 3px rgba(220,38,38,.16);animation:none}
        .kitchen-clock{display:inline-flex;align-items:center;padding:.42rem .8rem;border-radius:999px;background:var(--ink);color:var(--canvas);font-size:.85rem;font-weight:800;font-variant-numeric:tabular-nums;white-space:nowrap}
        .kitchen-board{display:flex;flex-direction:column;gap:1.75rem}
        .kitchen-section__head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem;margin-bottom:.85rem;padding-bottom:.6rem;border-bottom:1px solid var(--line)}
        .kitchen-section__title{display:flex;align-items:center;gap:.55rem;margin:0;font-size:1.02rem;font-weight:800;letter-spacing:-.01em}
        .kitchen-section__dot{width:9px;height:9px;border-radius:50%;background:var(--gold)}
        .kitchen-section__title--info .kitchen-section__dot{background:#2563EB}
        .kitchen-section__count{padding:.08rem .55rem;border:1px solid var(--line);border-radius:999px;background:#FFFFFF;color:var(--muted);font-size:.72rem;font-weight:800}
        .kitchen-section__hint{margin:0;color:var(--muted);font-size:.74rem;font-weight:600}
        .kitchen-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(350px,1fr));gap:1rem}
        .order-card{position:relative;display:flex;flex-direction:column;overflow:hidden;border:1px solid var(--line);border-top:3px solid var(--gold);border-radius:16px;background:#FFFFFF;box-shadow:0 10px 24px rgba(28,25,23,.05);transition:border-color .15s ease,box-shadow .15s ease,transform .15s ease}
        .order-card--preparing{border-top-color:#2563EB}
        .order-card:hover{transform:translateY(-2px);box-shadow:0 16px 34px rgba(28,25,23,.08)}
        .order-card.is-new{animation:kitchenNew 2.2s ease-out}
        .order-card__head{display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem;padding:1rem 1.1rem .6rem}
        .order-card__number{font-size:1.55rem;font-weight:900;line-height:1;letter-spacing:-.02em;overflow-wrap:anywhere}
        .order-card__time{margin-top:.35rem;color:var(--muted);font-size:.73rem;font-weight:600;font-variant-numeric:tabular-nums}
        .order-card__time strong{color:var(--ink);font-weight:800}
        .order-card__badges{display:flex;flex-direction:column;align-items:flex-end;gap:.35rem}
        .badge{display:inline-flex;align-items:center;gap:.35rem;padding:.24rem .55rem;border:1px solid transparent;border-radius:999px;font-size:.68rem;font-weight:800;white-space:nowrap}
        .badge::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor;opacity:.9}
        .badge--warn{border-color:#FDE68A;background:#FEF3C7;color:#92400E}
        .badge--info{border-color:#BFDBFE;background:#DBEAFE;color:#1E40AF}
        .badge--success{border-color:#BBF7D0;background:#DCFCE7;color:#15803D}
        .badge--danger{border-color:#FECACA;background:#FEE2E2;color:#991B1B}
        .badge--muted{border-color:var(--line);background:#F5F5F4;color:#57534E}
        .order-card__meta{display:flex;flex-wrap:wrap;gap:.3rem .95rem;padding:0 1.1rem .85rem;border-bottom:1px solid var(--line);color:var(--muted);font-size:.8rem}
        .order-card__meta strong{color:var(--ink);font-weight:700}
        .meta-label{color:var(--muted);font-size:.68rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase}
        .order-card__body{flex:1;padding:.85rem 1.1rem}
        .items{display:flex;flex-direction:column;gap:.5rem;margin:0;padding:0;list-style:none}
        .item{display:flex;align-items:flex-start;gap:.6rem;padding:.55rem .6rem;border:1px solid var(--line);border-radius:10px;background:#FDFBF8}
        .item.is-ready{border-color:#BBF7D0;background:#F0FDF4}
        .item__check{display:inline-flex;flex:0 0 auto;align-items:center;justify-content:center;width:22px;height:22px;margin-top:.05rem;border:2px solid #D6D3D1;border-radius:6px;background:#FFFFFF;color:#FFFFFF}
        .item.is-ready .item__check{border-color:var(--basil);background:var(--basil)}
        .item__main{flex:1;min-width:0}
        .item__name{font-size:.9rem;font-weight:700;overflow-wrap:anywhere}
        .item__qty{margin-top:.1rem;color:var(--muted);font-size:.74rem;font-variant-numeric:tabular-nums}
        .item__notes{display:inline-block;margin-top:.3rem;padding:.15rem .4rem;border-radius:6px;background:#FFFBEB;color:#B45309;font-size:.73rem;font-style:italic}
        .item__action{flex:0 0 auto;align-self:center}
        .item__action form{margin:0}
        .btn{display:inline-flex;align-items:center;justify-content:center;gap:.35rem;border:1px solid transparent;font:inherit;font-weight:800;line-height:1.2;cursor:pointer;transition:background-color .15s ease,border-color .15s ease,color .15s ease,transform .15s ease}
        .btn:active{transform:translateY(1px)}
        .btn--ready{padding:.35rem .6rem;border-color:#BBF7D0;border-radius:999px;background:#F0FDF4;color:#15803D;font-size:.7rem;white-space:nowrap}
        .btn--ready:hover{background:#DCFCE7}
        .btn--start{width:100%;padding:.75rem 1rem;border-radius:10px;background:var(--brand);color:#FFFFFF;font-size:.93rem;box-shadow:0 10px 22px rgba(194,65,12,.26)}
        .btn--start:hover{background:var(--brand-strong)}
        .btn--done{width:100%;padding:.75rem 1rem;border-radius:10px;background:var(--basil);color:#FFFFFF;font-size:.88rem;box-shadow:0 10px 22px rgba(21,128,61,.24)}
        .btn--done:hover{background:#166534}
        .btn:focus-visible{outline:2px solid var(--brand);outline-offset:2px}
        .order-card__footer{display:flex;flex-direction:column;gap:.5rem;padding:0 1.1rem 1.1rem}
        .order-card__footer form{margin:0}
        .progress{display:flex;flex-direction:column;gap:.35rem}
        .progress__label{display:flex;align-items:center;justify-content:space-between;gap:.5rem;color:var(--muted);font-size:.72rem;font-weight:700}
        .progress__bar{height:7px;border-radius:999px;background:#EFEBE4;overflow:hidden}
        .progress__fill{height:100%;border-radius:999px;background:var(--basil);transition:width .3s ease}
        .kitchen-hint{margin:0;color:var(--muted);font-size:.72rem;text-align:center}
        .kitchen-empty{display:flex;flex-direction:column;align-items:center;gap:.4rem;padding:4rem 1.5rem;border:1px dashed var(--line-strong);border-radius:16px;background:var(--surface-muted);text-align:center;color:var(--muted)}
        .kitchen-empty__icon{display:flex;align-items:center;justify-content:center;width:64px;height:64px;margin-bottom:.4rem;border-radius:50%;background:var(--brand-soft);color:var(--brand)}
        .kitchen-empty strong{color:var(--ink);font-size:1.1rem}
        .kitchen-empty p{margin:0;max-width:42ch;font-size:.86rem}
        .kitchen-placeholder{padding:1.35rem;border:1px dashed var(--line-strong);border-radius:12px;background:var(--surface-muted);color:var(--muted);font-size:.82rem;text-align:center}
        @keyframes kitchenNew{0%{border-color:var(--brand);box-shadow:0 0 0 0 rgba(194,65,12,.38);transform:scale(1.012)}70%{box-shadow:0 0 0 16px rgba(194,65,12,0)}100%{box-shadow:0 10px 24px rgba(28,25,23,.05);transform:scale(1)}}
        @keyframes kitchenPulse{0%,100%{opacity:1}50%{opacity:.35}}
        @media (max-width:900px){.kitchen-grid{grid-template-columns:repeat(auto-fill,minmax(310px,1fr))}.kitchen-head__side{justify-content:flex-start}}
        @media (max-width:640px){.kitchen-grid{grid-template-columns:1fr}.kitchen-head h1{font-size:1.4rem}.order-card__number{font-size:1.4rem}}
        @media print{.kitchen-head__side{display:none}.order-card{break-inside:avoid;box-shadow:none;transform:none}.kitchen-grid{grid-template-columns:repeat(2,1fr)}}
    </style>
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
