@extends('layouts.admin')

@section('title', 'Panel Dapur')

@push('head')
    <style>
        .kitchen-page{--canvas:#FAF7F2;--brand:#C2410C;--ink:#1C1917;--muted:#78716C;--line:#E7E5E4;background:var(--canvas);color:var(--ink);min-height:100%;padding:1.5rem}
        .kitchen-header{display:flex;align-items:flex-end;justify-content:space-between;gap:1rem;margin-bottom:1.25rem}
        .kitchen-header h1{font-size:1.5rem;margin:0 0 .25rem}
        .kitchen-header p{color:var(--muted);margin:0}
        .kitchen-live{display:inline-flex;align-items:center;gap:.4rem;font-size:.75rem;font-weight:700;color:#166534;background:#DCFCE7;border-radius:999px;padding:.35rem .65rem;white-space:nowrap}
        .kitchen-live::before{content:"";width:7px;height:7px;border-radius:50%;background:#16A34A;box-shadow:0 0 0 3px rgba(22,163,74,.15)}
        .kitchen-board{display:flex;flex-direction:column;gap:1.5rem}
        .kitchen-section-title{display:flex;align-items:center;gap:.5rem;font-size:1.05rem;margin:0 0 .75rem}
        .kitchen-section-title span{display:inline-flex;align-items:center;justify-content:center;min-width:1.5rem;height:1.5rem;border-radius:999px;background:#F5F1EA;color:var(--muted);font-size:.75rem}
        .kitchen-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:1rem}
        .kitchen-card{display:flex;flex-direction:column;background:#fff;border:1px solid rgba(28,25,23,.08);border-radius:1rem;box-shadow:0 10px 30px rgba(28,25,23,.05);overflow:hidden}
        .kitchen-card.is-new{animation:kitchenNew 1.8s ease-out}
        @keyframes kitchenNew{0%{border-color:var(--brand);box-shadow:0 0 0 0 rgba(194,65,12,.35)}65%{box-shadow:0 0 0 12px rgba(194,65,12,0)}100%{border-color:rgba(28,25,23,.08);box-shadow:0 10px 30px rgba(28,25,23,.05)}}
        .kitchen-card__head{padding:1rem 1rem .8rem;border-bottom:1px solid var(--line)}
        .kitchen-card__top{display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem}
        .kitchen-card__number{font-size:1.05rem;font-weight:800;line-height:1.2}
        .kitchen-card__meta{display:flex;flex-wrap:wrap;gap:.25rem 1rem;margin-top:.4rem;color:var(--muted);font-size:.8rem}
        .kitchen-card__meta strong{color:var(--ink)}
        .kitchen-card__body{padding:1rem;flex:1}
        .kitchen-items{display:flex;flex-direction:column;gap:.65rem;margin:0;padding:0;list-style:none}
        .kitchen-item{display:flex;justify-content:space-between;gap:.75rem;padding-bottom:.65rem;border-bottom:1px dashed var(--line)}
        .kitchen-item:last-child{border-bottom:0;padding-bottom:0}
        .kitchen-item__name{font-weight:700}
        .kitchen-item__qty{color:var(--muted);font-size:.8rem;margin-top:.1rem}
        .kitchen-item__notes{color:var(--muted);font-size:.78rem;margin-top:.2rem;font-style:italic}
        .kitchen-item__actions{display:flex;align-items:center;justify-content:flex-end;gap:.4rem;flex-wrap:wrap}
        .kitchen-card__actions{padding:0 1rem 1rem;display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
        .kitchen-badge{display:inline-block;padding:.25rem .6rem;border-radius:999px;font-size:.72rem;font-weight:700;white-space:nowrap}
        .kitchen-badge--warn{background:#FEF3C7;color:#92400E}
        .kitchen-badge--info{background:#DBEAFE;color:#1E40AF}
        .kitchen-badge--success{background:#DCFCE7;color:#166534}
        .kitchen-badge--muted{background:#F5F5F4;color:#57534E}
        .kitchen-btn{display:inline-flex;align-items:center;justify-content:center;border:1px solid transparent;border-radius:.5rem;padding:.45rem .75rem;font-size:.78rem;font-weight:700;line-height:1.2;cursor:pointer;background:#fff;color:var(--ink)}
        .kitchen-btn--small{padding:.3rem .55rem;font-size:.72rem}
        .kitchen-btn--brand{background:var(--brand);color:#fff}
        .kitchen-btn--brand:hover{background:#9A3412;color:#fff}
        .kitchen-btn--success{background:#166534;color:#fff}
        .kitchen-btn--success:hover{background:#14532D;color:#fff}
        .kitchen-btn--outline{border-color:var(--line);color:var(--ink)}
        .kitchen-btn--outline:hover{background:#F5F1EA}
        .kitchen-hint{font-size:.75rem;color:var(--muted)}
        .kitchen-empty{padding:3rem 1rem;text-align:center;color:var(--muted);background:#fff;border:1px solid rgba(28,25,23,.08);border-radius:1rem}
        .kitchen-empty strong{display:block;color:var(--ink);margin-bottom:.25rem;font-size:1.05rem}
        @media (max-width:767.98px){.kitchen-page{padding:1rem}.kitchen-header{align-items:flex-start;flex-direction:column}.kitchen-grid{grid-template-columns:1fr}.kitchen-card__meta{gap:.25rem .75rem}}
    </style>
@endpush

@section('content')
    <div class="kitchen-page">
        <div class="kitchen-header">
            <div>
                <h1>Panel Dapur</h1>
                <p>Antrean pesanan yang perlu disiapkan.</p>
            </div>
            <span class="kitchen-live">Auto-refresh 5 detik</span>
        </div>

        <div id="kitchen-order-list">
            @if ($orders->isEmpty())
                <div class="kitchen-empty">
                    <strong>Belum ada pesanan antrean</strong>
                    Pesanan terkonfirmasi akan muncul di sini.
                </div>
            @else
                <div class="kitchen-board">
                    @foreach (['confirmed' => 'Dikonfirmasi', 'preparing' => 'Diproses'] as $status => $groupLabel)
                        @php
                            $groupOrders = $orders->where('status', $status);
                        @endphp

                        @if ($groupOrders->isNotEmpty())
                            <section class="kitchen-section">
                                <h2 class="kitchen-section-title">
                                    {{ $groupLabel }}
                                    <span>{{ $groupOrders->count() }}</span>
                                </h2>

                                <div class="kitchen-grid">
                                    @foreach ($groupOrders as $order)
                                        <article class="kitchen-card" data-order-number="{{ $order->number }}">
                                            <div class="kitchen-card__head">
                                                <div class="kitchen-card__top">
                                                    <div>
                                                        <div class="kitchen-card__number">{{ $order->number }}</div>
                                                        <div class="kitchen-card__meta">
                                                            <span>Meja <strong>{{ $order->table?->number ?? '-' }}</strong></span>
                                                            <span>Nama <strong>{{ $order->customer_name ?: '-' }}</strong></span>
                                                            <span>Total <strong>Rp {{ number_format($order->total, 0, ',', '.') }}</strong></span>
                                                        </div>
                                                    </div>
                                                    <span class="kitchen-badge {{ $order->status === 'preparing' ? 'kitchen-badge--info' : 'kitchen-badge--warn' }}">
                                                        {{ $order->status === 'preparing' ? 'Diproses' : 'Dikonfirmasi' }}
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="kitchen-card__body">
                                                <ul class="kitchen-items">
                                                    @foreach ($order->items as $item)
                                                        <li class="kitchen-item">
                                                            <div>
                                                                <div class="kitchen-item__name">{{ $item->menu_name }}</div>
                                                                <div class="kitchen-item__qty">
                                                                    {{ $item->quantity }} &times; Rp {{ number_format($item->unit_price, 0, ',', '.') }}
                                                                </div>
                                                                @if ($item->notes)
                                                                    <div class="kitchen-item__notes">{{ $item->notes }}</div>
                                                                @endif
                                                            </div>
                                                            <div class="kitchen-item__actions">
                                                                @if ($item->status === 'ready')
                                                                    <span class="kitchen-badge kitchen-badge--success">Siap</span>
                                                                @else
                                                                    <span class="kitchen-badge kitchen-badge--warn">Menunggu</span>
                                                                    @if ($order->status === 'preparing')
                                                                        <form method="POST" action="{{ route('kitchen.order.item-ready', [$order, $item]) }}">
                                                                            @csrf
                                                                            <button type="submit" class="kitchen-btn kitchen-btn--small kitchen-btn--outline">Tandai Siap</button>
                                                                        </form>
                                                                    @endif
                                                                @endif
                                                            </div>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </div>

                                            <div class="kitchen-card__actions">
                                                @if ($order->status === 'confirmed')
                                                    <form method="POST" action="{{ route('kitchen.order.start', $order) }}">
                                                        @csrf
                                                        <button type="submit" class="kitchen-btn kitchen-btn--brand">Mulai</button>
                                                    </form>
                                                @elseif ($order->status === 'preparing')
                                                    @php
                                                        $allItemsReady = $order->items->isNotEmpty()
                                                            && $order->items->every(fn ($item) => $item->status === 'ready');
                                                    @endphp

                                                    @if ($allItemsReady)
                                                        <form method="POST" action="{{ route('kitchen.order.ready', $order) }}">
                                                            @csrf
                                                            <button type="submit" class="kitchen-btn kitchen-btn--success">Tandai Pesanan Siap</button>
                                                        </form>
                                                    @else
                                                        <span class="kitchen-hint">Selesaikan semua item untuk menandai pesanan siap.</span>
                                                    @endif
                                                @endif
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            </section>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <script>
        (function () {
            var list = document.getElementById('kitchen-order-list');

            if (!list) {
                return;
            }

            var knownOrders = new Set();

            list.querySelectorAll('[data-order-number]').forEach(function (card) {
                knownOrders.add(card.dataset.orderNumber);
            });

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
                    }, 3500);
                });

                if (newest) {
                    newest.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            };

            var refresh = function () {
                if (document.hidden) {
                    return;
                }

                fetch(window.location.href, {
                    headers: {
                        'Accept': 'text/html',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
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
                        var newList = doc.getElementById('kitchen-order-list');

                        if (!newList) {
                            return;
                        }

                        list.innerHTML = newList.innerHTML;
                        highlightNewOrders();
                    })
                    .catch(function () {
                        // Keep polling through transient errors.
                    });
            };

            window.setInterval(refresh, 5000);
        })();
    </script>
@endsection
