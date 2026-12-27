@extends('layouts.base')

@section('title', 'Status Pesanan '.$order->number)

@php
    $statusLabel = [
        'pending' => 'Menunggu',
        'confirmed' => 'Dikonfirmasi',
        'preparing' => 'Diproses',
        'ready' => 'Siap',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ][$order->status] ?? ucfirst($order->status);

    $statusClass = match ($order->status) {
        'pending' => 'badge--warn',
        'confirmed', 'preparing' => 'badge--info',
        'ready', 'completed' => 'badge--success',
        'cancelled' => 'badge--danger',
        default => 'badge--info',
    };

    $paymentLabel = match ($order->payment_status) {
        'paid' => 'Lunas',
        'refunded' => 'Dikembalikan',
        default => 'Belum Dibayar',
    };

    $paymentClass = $order->payment_status === 'paid' ? 'badge--success' : 'badge--warn';

    $timelineSteps = [
        'pending' => 'Diterima',
        'confirmed' => 'Dikonfirmasi',
        'preparing' => 'Dimasak',
        'ready' => 'Siap',
        'completed' => 'Selesai',
    ];

    $statusSequence = array_keys($timelineSteps);
    $currentStepIndex = array_search($order->status, $statusSequence, true);
    $currentStepIndex = $currentStepIndex === false ? -1 : $currentStepIndex;
@endphp

@push('head')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        .order-panel{background:#fff;border:1px solid rgba(28,25,23,.08);border-radius:.9rem;padding:1.25rem}
        .order-panel h2{font-size:1.05rem;margin:0 0 1rem}
        .order-meta{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1rem;margin-bottom:1.5rem}
        .order-meta dt{font-size:.75rem;text-transform:uppercase;letter-spacing:.06em;color:#78716C;margin-bottom:.2rem}
        .order-meta dd{margin:0;font-weight:600}
        .badge{display:inline-block;padding:.25rem .6rem;border-radius:999px;font-size:.75rem;font-weight:700}
        .badge--warn{background:#FEF3C7;color:#92400E}
        .badge--info{background:#DBEAFE;color:#1E40AF}
        .badge--success{background:#DCFCE7;color:#166534}
        .badge--danger{background:#FEE2E2;color:#991B1B}
        .order-items{display:flex;flex-direction:column;gap:.75rem;margin-bottom:1rem}
        .order-item{display:flex;justify-content:space-between;gap:1rem;padding-bottom:.75rem;border-bottom:1px dashed #E7E5E4;font-size:.9rem}
        .order-item:last-child{border-bottom:0;padding-bottom:0}
        .order-item strong{display:block}
        .order-item small{color:#78716C}
        .summary-row{display:flex;justify-content:space-between;gap:1rem;padding:.35rem 0;font-size:.92rem;border-bottom:1px dashed #E7E5E4}
        .summary-row:last-child{border-bottom:0;padding-top:.6rem;font-size:1.05rem;font-weight:700}
        .order-actions{display:flex;flex-wrap:wrap;gap:.6rem;margin-top:1.5rem}
        .order-timeline-wrap{overflow-x:auto;padding-bottom:.25rem}
        .order-timeline{display:flex;list-style:none;padding:0;margin:0;min-width:520px}
        .timeline-step{position:relative;flex:1;text-align:center;font-size:.8rem;color:#78716C}
        .timeline-step::before{content:"";position:absolute;top:14px;left:50%;width:100%;height:2px;background:#E7E5E4;z-index:0}
        .timeline-step:last-child::before{display:none}
        .timeline-step.is-completed::before{background:var(--brand, #C2410C)}
        .timeline-marker{position:relative;z-index:1;display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;margin-bottom:.35rem;border:2px solid #D6D3D1;border-radius:50%;background:#fff;color:#78716C;font-size:.8rem}
        .timeline-step.is-completed .timeline-marker{background:var(--brand, #C2410C);border-color:var(--brand, #C2410C);color:#fff}
        .timeline-step.is-current .timeline-marker{border-color:var(--brand, #C2410C);color:var(--brand, #C2410C);box-shadow:0 0 0 4px rgba(194,65,12,.15)}
        .timeline-dot{display:block;width:8px;height:8px;border-radius:50%;background:#D6D3D1}
        .timeline-step.is-current .timeline-dot{background:var(--brand, #C2410C)}
        .timeline-label{display:block;font-weight:600}
        .timeline-step.is-completed .timeline-label,.timeline-step.is-current .timeline-label{color:var(--ink, #1C1917)}
        .order-modal{position:fixed;inset:0;z-index:1090;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(28,25,23,.45)}
        .order-modal[hidden]{display:none}
        .order-modal__card{width:min(100%,24rem);padding:1.25rem;border:1px solid var(--line);border-radius:.9rem;background:var(--surface);color:var(--ink);text-align:center}
        .order-modal__card h2{margin:0 0 .5rem;font-size:1.1rem;color:var(--ink)}
        .order-modal__card p{margin:0 0 1rem;color:var(--ink)}
        .order-modal__actions{display:flex;flex-wrap:wrap;justify-content:center;gap:.6rem}
        .order-modal__close{min-width:6rem;background:var(--brand);border-color:var(--brand);color:var(--surface)}
        .order-modal__close:hover,.order-modal__close:active{background:var(--brand-hover);border-color:var(--brand-hover)}
    </style>
@endpush

@push('scripts')
    <script>
        (function () {
            var statusBadge = document.getElementById('order-status-badge');
            var paymentBadge = document.getElementById('order-payment-badge');
            var timeline = document.getElementById('order-timeline');
            var orderModal = document.getElementById('order-modal');
            var orderModalText = document.getElementById('order-modal-text');
            var orderModalClose = document.getElementById('order-modal-close');
            var orderClosedModal = document.getElementById('order-closed-modal');
            var orderClosedModalClose = document.getElementById('order-closed-modal-close');

            if (!statusBadge || !paymentBadge) {
                return;
            }

            var statusUrl = @json(route('order.status', ['number' => $order->number]));
            var orderNumber = @json($order->number);
            var sequence = ['pending', 'confirmed', 'preparing', 'ready', 'completed'];

            var statusLabels = {
                pending: 'Menunggu',
                confirmed: 'Dikonfirmasi',
                preparing: 'Diproses',
                ready: 'Siap',
                completed: 'Selesai',
                cancelled: 'Dibatalkan',
            };

            var statusClasses = {
                pending: 'badge--warn',
                confirmed: 'badge--info',
                preparing: 'badge--info',
                ready: 'badge--success',
                completed: 'badge--success',
                cancelled: 'badge--danger',
            };

            var paymentLabels = {
                unpaid: 'Belum Dibayar',
                paid: 'Lunas',
                refunded: 'Dikembalikan',
            };

            var paymentClasses = {
                unpaid: 'badge--warn',
                paid: 'badge--success',
                refunded: 'badge--info',
            };

            var badgeClasses = ['badge--warn', 'badge--info', 'badge--success', 'badge--danger'];

            var applyBadge = function (element, label, className) {
                element.textContent = label;

                badgeClasses.forEach(function (name) {
                    element.classList.remove(name);
                });

                if (className) {
                    element.classList.add(className);
                }
            };

            var renderTimeline = function (status) {
                if (!timeline) {
                    return;
                }

                var currentIndex = sequence.indexOf(status);

                timeline.querySelectorAll('.timeline-step').forEach(function (step, index) {
                    var isCompleted = currentIndex !== -1
                        && (index < currentIndex || (status === 'completed' && index === currentIndex));
                    var isCurrent = currentIndex !== -1 && index === currentIndex;

                    step.classList.toggle('is-completed', isCompleted);
                    step.classList.toggle('is-current', isCurrent);

                    var marker = step.querySelector('.timeline-marker');

                    if (!marker) {
                        return;
                    }

                    marker.innerHTML = isCompleted
                        ? '<i class="bi bi-check-lg" aria-hidden="true"></i>'
                        : '<span class="timeline-dot"></span>';
                });
            };

            var modalTriggerElement = null;

            var openOrderModal = function (message) {
                if (!orderModal || !orderModalText || !orderModalClose) {
                    return;
                }

                if (!orderModal.hidden) {
                    orderModalText.textContent = message;
                    orderModalClose.focus();

                    return;
                }

                modalTriggerElement = document.activeElement;
                orderModalText.textContent = message;
                orderModal.hidden = false;
                orderModalClose.focus();
            };

            var closeOrderModal = function () {
                if (!orderModal || orderModal.hidden) {
                    return;
                }

                orderModal.hidden = true;

                if (modalTriggerElement && typeof modalTriggerElement.focus === 'function') {
                    modalTriggerElement.focus();
                }

                modalTriggerElement = null;
            };

            if (orderModal) {
                orderModal.addEventListener('click', function (event) {
                    if (event.target === orderModal) {
                        closeOrderModal();
                    }
                });
            }

            if (orderModalClose) {
                orderModalClose.addEventListener('click', closeOrderModal);
            }

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && orderModal && !orderModal.hidden) {
                    closeOrderModal();
                }
            });

            var orderClosedModalTriggerElement = null;

            var openOrderClosedModal = function () {
                if (!orderClosedModal || !orderClosedModalClose) {
                    return;
                }

                if (!orderClosedModal.hidden) {
                    orderClosedModalClose.focus();

                    return;
                }

                orderClosedModalTriggerElement = document.activeElement;
                orderClosedModal.hidden = false;
                orderClosedModalClose.focus();
            };

            var closeOrderClosedModal = function () {
                if (!orderClosedModal || orderClosedModal.hidden) {
                    return;
                }

                orderClosedModal.hidden = true;

                if (orderClosedModalTriggerElement && typeof orderClosedModalTriggerElement.focus === 'function') {
                    orderClosedModalTriggerElement.focus();
                }

                orderClosedModalTriggerElement = null;
            };

            if (orderClosedModal) {
                orderClosedModal.addEventListener('click', function (event) {
                    if (event.target === orderClosedModal) {
                        closeOrderClosedModal();
                    }
                });
            }

            if (orderClosedModalClose) {
                orderClosedModalClose.addEventListener('click', closeOrderClosedModal);
            }

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && orderClosedModal && !orderClosedModal.hidden) {
                    closeOrderClosedModal();
                }
            });

            var applyStatus = function (data) {
                var prevStatus = statusBadge.dataset.status;
                var prevPayment = paymentBadge.dataset.paymentStatus;
                var orderActions = document.getElementById('order-actions');
                var prevSession = orderActions ? orderActions.dataset.sessionStatus : '';
                var status = data.status;
                var paymentStatus = data.payment_status;
                var sessionStatus = data.session_status || '';

                applyBadge(statusBadge, statusLabels[status] || status, statusClasses[status] || 'badge--info');
                applyBadge(paymentBadge, paymentLabels[paymentStatus] || paymentStatus, paymentClasses[paymentStatus] || 'badge--warn');

                statusBadge.dataset.status = status;
                paymentBadge.dataset.paymentStatus = paymentStatus;

                var modalKind = null;
                var modalMessage = '';

                if (paymentStatus === 'paid' && prevPayment !== 'paid') {
                    modalKind = 'paid';
                    modalMessage = 'Pembayaran diterima, terima kasih.';
                } else if (status === 'ready' && prevStatus !== 'ready') {
                    modalKind = 'ready';
                    modalMessage = 'Pesanan Anda sudah siap.';
                }

                if (modalKind) {
                    var modalKey = 'order-modal-shown:' + orderNumber + ':' + modalKind;
                    var modalAlreadyShown = false;

                    try {
                        modalAlreadyShown = window.sessionStorage.getItem(modalKey) !== null;
                    } catch (error) {
                        modalAlreadyShown = false;
                    }

                    if (!modalAlreadyShown) {
                        openOrderModal(modalMessage);

                        try {
                            window.sessionStorage.setItem(modalKey, '1');
                        } catch (error) {
                            // Storage unavailable; the modal is still displayed.
                        }
                    }
                }

                if (prevSession === 'open' && sessionStatus === 'closed') {
                    var closedModalKey = 'order-closed-modal-shown:' + orderNumber;
                    var closedModalAlreadyShown = false;

                    try {
                        closedModalAlreadyShown = window.sessionStorage.getItem(closedModalKey) !== null;
                    } catch (error) {
                        closedModalAlreadyShown = false;
                    }

                    if (!closedModalAlreadyShown) {
                        openOrderClosedModal();

                        try {
                            window.sessionStorage.setItem(closedModalKey, '1');
                        } catch (error) {
                            // Storage unavailable; the modal is still displayed.
                        }
                    }
                }

                if (orderActions) {
                    orderActions.dataset.sessionStatus = sessionStatus;
                }

                var paymentNote = document.getElementById('order-payment-note');

                if (paymentNote) {
                    paymentNote.hidden = paymentStatus === 'paid' || status === 'cancelled';
                }

                renderTimeline(status);

                if (orderActions) {
                    while (orderActions.firstChild) {
                        orderActions.removeChild(orderActions.firstChild);
                    }

                    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
                    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

                    if (data.bill_url) {
                        var billLink = document.createElement('a');
                        billLink.className = 'btn btn-brand';
                        billLink.href = data.bill_url;
                        billLink.textContent = 'Lihat Tagihan';
                        orderActions.appendChild(billLink);
                    } else if (data.can_request_bill) {
                        var billForm = document.createElement('form');
                        billForm.method = 'POST';
                        billForm.action = @json(route('order.bill', ['number' => $order->number]));
                        billForm.onsubmit = function () {
                            return window.confirm('Minta tagihan meja? Setelah ini pesanan baru tidak dapat ditambahkan.');
                        };

                        var csrfInput = document.createElement('input');
                        csrfInput.type = 'hidden';
                        csrfInput.name = '_token';
                        csrfInput.value = csrfToken;
                        billForm.appendChild(csrfInput);

                        var billButton = document.createElement('button');
                        billButton.type = 'submit';
                        billButton.className = 'btn btn-brand';
                        billButton.textContent = 'Minta Tagihan';
                        billForm.appendChild(billButton);

                        orderActions.appendChild(billForm);
                    }

                    var menuLink = document.createElement('a');
                    menuLink.className = 'btn btn-brand';
                    menuLink.href = @json(route('menu'));
                    menuLink.textContent = 'Kembali ke Menu';
                    orderActions.appendChild(menuLink);
                }

                return status === 'completed' || status === 'cancelled';
            };

            var stopped = false;

            var poll = function () {
                if (stopped) {
                    return;
                }

                fetch(statusUrl, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('Status request failed');
                        }

                        return response.json();
                    })
                    .then(function (data) {
                        stopped = applyStatus(data);
                    })
                    .catch(function () {
                        // Keep polling through transient network errors.
                    })
                    .finally(function () {
                        if (!stopped) {
                            window.setTimeout(poll, 5000);
                        }
                    });
            };

            window.setTimeout(poll, 5000);
        })();
    </script>
@endpush

@section('body')
    @include('partials.site-navbar')

    <main>
        <section class="section">
            <div class="container">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('menu') }}">Menu</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Status Pesanan</li>
                    </ol>
                </nav>

                <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
                    <div>
                        <p class="eyebrow mb-1">Terima kasih</p>
                        <h1 class="mb-1">Pesanan {{ $order->number }}</h1>
                        <p class="text-soft mb-0">Pantau status pesanan meja Anda di halaman ini.</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <span id="order-status-badge" class="badge {{ $statusClass }}"
                            data-status="{{ $order->status }}">{{ $statusLabel }}</span>
                        <span id="order-payment-badge" class="badge {{ $paymentClass }}"
                            data-payment-status="{{ $order->payment_status }}">{{ $paymentLabel }}</span>
                    </div>
                </div>

                <div class="order-panel mb-4">
                    <h2>Progres Pesanan</h2>

                    <div class="order-timeline-wrap">
                        <ol class="order-timeline" id="order-timeline">
                            @foreach ($timelineSteps as $stepStatus => $stepName)
                                @php
                                    $stepIndex = $loop->index;
                                    $isCompleted = $currentStepIndex >= 0
                                        && ($stepIndex < $currentStepIndex
                                            || ($order->status === 'completed' && $stepIndex === $currentStepIndex));
                                    $isCurrent = $currentStepIndex >= 0 && $stepIndex === $currentStepIndex;
                                @endphp

                                <li class="timeline-step {{ $isCompleted ? 'is-completed' : '' }} {{ $isCurrent ? 'is-current' : '' }}"
                                    data-step="{{ $stepStatus }}">
                                    <span class="timeline-marker">
                                        @if ($isCompleted)
                                            <i class="bi bi-check-lg" aria-hidden="true"></i>
                                        @else
                                            <span class="timeline-dot"></span>
                                        @endif
                                    </span>
                                    <span class="timeline-label">{{ $stepName }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="order-panel">
                            <h2>Detail Pesanan</h2>

                            <div class="order-items">
                                @forelse ($items as $item)
                                    <div class="order-item">
                                        <div>
                                            <strong>{{ $item->menu_name }}</strong>
                                            <small>{{ $item->quantity }} &times; Rp {{ number_format($item->unit_price, 0, ',', '.') }}</small>
                                            @if ($item->notes)
                                                <small class="d-block">{{ $item->notes }}</small>
                                            @endif
                                        </div>
                                        <span>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                                    </div>
                                @empty
                                    <p class="text-soft mb-0">Tidak ada item pada pesanan ini.</p>
                                @endforelse
                            </div>

                            <div class="summary-row">
                                <span>Subtotal</span>
                                <span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                            </div>
                            <div class="summary-row">
                                <span>Pajak 10%</span>
                                <span>Rp {{ number_format($order->tax, 0, ',', '.') }}</span>
                            </div>
                            <div class="summary-row">
                                <span>Service 5%</span>
                                <span>Rp {{ number_format($order->service, 0, ',', '.') }}</span>
                            </div>
                            <div class="summary-row">
                                <strong>Total</strong>
                                <strong>Rp {{ number_format($order->total, 0, ',', '.') }}</strong>
                            </div>

                            @if ($order->payment_status !== 'paid' && $order->status !== 'cancelled')
                                <p class="text-soft small mt-3 mb-0" id="order-payment-note">
                                    <i class="bi bi-info-circle me-1"></i>
                                    Pembayaran dilakukan di kasir. Status akan berubah menjadi
                                    <strong>Lunas</strong> setelah kasir mencatat pembayaran.
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="order-panel">
                            <h2>Informasi Meja</h2>

                            <dl class="order-meta mb-0">
                                <div>
                                    <dt>Nomor Pesanan</dt>
                                    <dd>{{ $order->number }}</dd>
                                </div>
                                <div>
                                    <dt>Meja</dt>
                                    <dd>{{ $table?->number ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt>Nama</dt>
                                    <dd>{{ $order->customer_name ?: '-' }}</dd>
                                </div>
                                <div>
                                    <dt>Waktu</dt>
                                    <dd>{{ $order->created_at?->format('d M Y H:i') }}</dd>
                                </div>
                            </dl>

                            @if (session('error'))
                                <div class="alert alert-danger" role="alert">
                                    {{ session('error') }}
                                </div>
                            @endif

                            <div class="order-actions" id="order-actions" data-session-status="{{ $tableSession?->status }}">
                                @if ($bill)
                                    <a class="btn btn-brand" href="{{ route('bill.show', ['token' => $bill->access_token]) }}">
                                        Lihat Tagihan
                                    </a>
                                @elseif ($canRequestBill)
                                    <form method="POST" action="{{ route('order.bill', ['number' => $order->number]) }}"
                                          onsubmit="return confirm('Minta tagihan meja? Setelah ini pesanan baru tidak dapat ditambahkan.');">
                                        @csrf
                                        <button type="submit" class="btn btn-brand">Minta Tagihan</button>
                                    </form>
                                @endif

                                <a class="btn btn-brand" href="{{ route('menu') }}">Kembali ke Menu</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <div id="order-modal" class="order-modal" hidden role="dialog" aria-modal="true" aria-labelledby="order-modal-title" aria-describedby="order-modal-text">
        <div class="order-modal__card">
            <h2 id="order-modal-title">Notifikasi Pesanan</h2>
            <p id="order-modal-text"></p>
            <button type="button" id="order-modal-close" class="btn btn-brand order-modal__close">Oke</button>
        </div>
    </div>

    <div id="order-closed-modal" class="order-modal" hidden role="dialog" aria-modal="true" aria-labelledby="order-closed-modal-title" aria-describedby="order-closed-modal-text">
        <div class="order-modal__card">
            <h2 id="order-closed-modal-title">Terima kasih sudah berkunjung</h2>
            <p id="order-closed-modal-text">Meja Anda sudah ditutup.</p>
            <div class="order-modal__actions">
                <a class="btn btn-brand" href="{{ route('menu') }}">Pesan Lagi</a>
                <button type="button" id="order-closed-modal-close" class="btn btn-brand order-modal__close">Tutup</button>
            </div>
        </div>
    </div>

    @include('partials.site-footer')
@endsection
