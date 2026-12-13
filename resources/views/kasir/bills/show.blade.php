@extends('layouts.admin')

@section('title', 'Detail Tagihan Meja')

@php
    $statusLabels = [
        'requested' => 'Menunggu Pembayaran',
        'paid' => 'Lunas',
        'void' => 'Dibatalkan',
    ];

    $statusClasses = [
        'requested' => 'bill-status--warn',
        'paid' => 'bill-status--success',
        'void' => 'bill-status--danger',
    ];

    $orderStatusLabels = [
        'pending' => 'Pending',
        'confirmed' => 'Dikonfirmasi',
        'preparing' => 'Diproses',
        'ready' => 'Siap',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    $orderStatusClasses = [
        'pending' => 'bill-order__status--warn',
        'confirmed' => 'bill-order__status--info',
        'preparing' => 'bill-order__status--info',
        'ready' => 'bill-order__status--success',
        'completed' => 'bill-order__status--muted',
        'cancelled' => 'bill-order__status--danger',
    ];

    $methodLabels = [
        'cash' => 'Tunai',
        'card' => 'Kartu',
        'qris' => 'QRIS',
        'gateway' => 'Gateway',
    ];
@endphp

@push('head')
    <style>
        .bill-detail{display:flex;flex-direction:column;gap:1.2rem}
        .bill-detail__head{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:1rem}
        .bill-breadcrumb{margin:0 0 .35rem;color:var(--muted);font-size:.74rem;font-weight:700;letter-spacing:.03em}
        .bill-breadcrumb a{color:var(--muted);text-decoration:none}
        .bill-breadcrumb a:hover{color:var(--brand)}
        .bill-breadcrumb span{margin:0 .35rem;opacity:.65}
        .bill-detail__head h1{margin:0;font-size:1.55rem;font-weight:800;letter-spacing:-.02em}
        .bill-detail__meta{margin:.35rem 0 0;color:var(--muted);font-size:.84rem;line-height:1.5}
        .bill-detail__actions{display:flex;align-items:center;gap:.55rem;flex-wrap:wrap}
        .bill-detail__grid{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(330px,.65fr);gap:1rem;align-items:start}
        .bill-panel{border:1px solid var(--line);border-radius:16px;background:var(--surface);overflow:hidden}
        .bill-panel__head{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:1rem 1.1rem;border-bottom:1px solid var(--line)}
        .bill-panel__head h2{margin:0;font-size:1rem;font-weight:800}
        .bill-panel__count{padding:.18rem .52rem;border:1px solid var(--line);border-radius:999px;background:var(--surface-muted);color:var(--muted);font-size:.7rem;font-weight:800;white-space:nowrap}
        .bill-panel__body{padding:1rem 1.1rem}
        .bill-status{display:inline-flex;align-items:center;gap:.34rem;padding:.28rem .66rem;border:1px solid transparent;border-radius:999px;font-size:.72rem;font-weight:800;white-space:nowrap}
        .bill-status::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor;opacity:.9}
        .bill-status--warn{border-color:#FDE68A;background:#FEF3C7;color:#92400E}
        .bill-status--success{border-color:#BBF7D0;background:#DCFCE7;color:#15803D}
        .bill-status--danger{border-color:#FECACA;background:#FEE2E2;color:#991B1B}
        .bill-status--muted{border-color:var(--line);background:#F5F5F4;color:#57534E}
        .bill-orders{display:flex;flex-direction:column;gap:.8rem}
        .bill-order{border:1px solid var(--line);border-radius:12px;padding:.8rem .9rem;background:#FDFBF8}
        .bill-order__head{display:flex;justify-content:space-between;gap:1rem;margin-bottom:.55rem}
        .bill-order__head strong{font-size:.9rem}
        .bill-order__amount{white-space:nowrap}
        .bill-order__meta{display:flex;align-items:center;flex-wrap:wrap;gap:.4rem;margin-top:.28rem;color:var(--muted);font-size:.74rem}
        .bill-order__status{display:inline-flex;align-items:center;padding:.16rem .45rem;border:1px solid transparent;border-radius:999px;font-size:.66rem;font-weight:800}
        .bill-order__status--warn{border-color:#FDE68A;background:#FEF3C7;color:#92400E}
        .bill-order__status--info{border-color:#BFDBFE;background:#DBEAFE;color:#1E40AF}
        .bill-order__status--success{border-color:#BBF7D0;background:#DCFCE7;color:#15803D}
        .bill-order__status--muted{border-color:var(--line);background:#F5F5F4;color:#57534E}
        .bill-order__status--danger{border-color:#FECACA;background:#FEE2E2;color:#991B1B}
        .bill-items{margin:0;padding:0;list-style:none;display:flex;flex-direction:column;gap:.3rem}
        .bill-items li{display:flex;justify-content:space-between;gap:1rem;padding-top:.3rem;border-top:1px dashed #EDE8E1;font-size:.84rem;color:var(--ink)}
        .bill-items li:first-child{border-top:0;padding-top:0}
        .bill-item__qty{color:var(--muted);font-weight:700}
        .bill-item__note{display:block;margin-top:.08rem;color:var(--muted);font-size:.72rem}
        .bill-summary{display:flex;flex-direction:column;gap:.35rem}
        .bill-summary__row{display:flex;justify-content:space-between;gap:1rem;padding:.35rem 0;border-bottom:1px dashed var(--line);font-size:.9rem}
        .bill-summary__row--total{border-bottom:0;border-top:1px solid var(--line);margin-top:.2rem;padding-top:.65rem;font-size:1.08rem;font-weight:800}
        .bill-divider{height:1px;margin:1rem 0;background:var(--line)}
        .bill-subhead{margin:0 0 .25rem;font-size:.88rem;font-weight:800}
        .bill-muted{margin:0;color:var(--muted);font-size:.78rem;line-height:1.5}
        .bill-payments{display:flex;flex-direction:column;gap:.55rem;margin:0;padding:0;list-style:none}
        .bill-payment{display:flex;justify-content:space-between;gap:1rem;padding:.6rem 0;border-bottom:1px dashed var(--line);font-size:.84rem}
        .bill-payment:last-child{border-bottom:0}
        .bill-payment strong{font-size:.84rem}
        .bill-payment__sub{display:block;margin-top:.16rem;color:var(--muted);font-size:.72rem}
        .bill-payment__amount{text-align:right;white-space:nowrap;font-weight:700}
        .bill-payment--empty{color:var(--muted)}
        .pay-head,.pay-row{display:grid;grid-template-columns:128px minmax(0,1fr) minmax(0,1fr) 112px 36px;gap:.45rem;align-items:center}
        .pay-head{margin-bottom:.35rem;color:var(--muted);font-size:.66rem;font-weight:800;letter-spacing:.04em;text-transform:uppercase}
        .pay-row{margin-bottom:.55rem}
        .pay-row input,.pay-row select{width:100%;min-height:38px;padding:.4rem .55rem;border:1px solid var(--line);border-radius:8px;background:var(--surface);color:var(--ink);font:inherit;font-size:.84rem}
        .pay-row input:focus,.pay-row select:focus{outline:2px solid var(--brand-soft);outline-offset:1px;border-color:var(--brand)}
        .pay-row input:disabled{background:var(--surface-muted);opacity:.55}
        .pay-row__change{font-size:.76rem;color:var(--muted);text-align:right;white-space:nowrap}
        .pay-row__remove{display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border:1px solid var(--line);border-radius:8px;background:var(--surface);color:var(--muted);cursor:pointer;font-size:1.1rem;line-height:1}
        .pay-row__remove:hover{border-color:#FCA5A5;color:#B91C1C;background:#FEF2F2}
        .pay-total{display:flex;justify-content:space-between;gap:1rem;margin-top:.65rem;padding-top:.65rem;border-top:1px solid var(--line);font-size:.86rem}
        .pay-total strong{font-weight:800}
        .bill-note.pay-difference{margin-top:.65rem;margin-bottom:0}
        .bill-actions{display:flex;flex-wrap:wrap;gap:.55rem;margin-top:1rem}
        .bill-note{display:flex;align-items:flex-start;gap:.5rem;padding:.7rem .85rem;border:1px solid transparent;border-radius:9px;font-size:.82rem;line-height:1.5;margin-bottom:.85rem}
        .bill-note__icon{flex:0 0 auto;margin-top:1px}
        .bill-note--warn{border-color:#FDE68A;background:#FFFBEB;color:#92400E}
        .bill-note--success{border-color:#BBF7D0;background:#F0FDF4;color:#166534}
        .bill-note--danger{border-color:#FECACA;background:#FEF2F2;color:#991B1B}
        .bill-note--info{border-color:#BFDBFE;background:#EFF6FF;color:#1E40AF}
        .bill-note strong{font-weight:800}
        .bill-error-list{margin:.35rem 0 0;padding-left:1.1rem}
        .bill-detail .btn{display:inline-flex;align-items:center;justify-content:center;gap:.3rem;padding:.42rem .8rem;border:1px solid transparent;border-radius:999px;font:inherit;font-size:.76rem;font-weight:800;line-height:1.2;white-space:nowrap;text-decoration:none;cursor:pointer;transition:background-color .15s ease,border-color .15s ease,color .15s ease,transform .15s ease}
        .bill-detail .btn:active{transform:translateY(1px)}
        .bill-detail .btn--brand{background:var(--brand);color:#FFFFFF;box-shadow:0 6px 14px rgba(194,65,12,.22)}
        .bill-detail .btn--brand:hover{background:var(--brand-strong)}
        .bill-detail .btn--success{background:var(--basil);color:#FFFFFF;box-shadow:0 6px 14px rgba(21,128,61,.2)}
        .bill-detail .btn--success:hover{background:#166534}
        .bill-detail .btn--ghost{border-color:var(--line-strong);background:#FFFFFF;color:var(--ink)}
        .bill-detail .btn--ghost:hover{background:var(--surface-muted)}
        .bill-detail .btn--danger{border-color:#FCA5A5;background:#FEF2F2;color:#991B1B}
        .bill-detail .btn--danger:hover{background:#FEE2E2}
        .bill-detail .btn--sm{padding:.34rem .64rem;font-size:.72rem}
        .bill-detail .btn--block{width:100%}
        .bill-detail .btn:focus-visible{outline:2px solid var(--brand);outline-offset:2px}
        @media (max-width:1000px){.bill-detail__grid{grid-template-columns:1fr}}
        @media (max-width:620px){
            .bill-detail__head{align-items:flex-start;flex-direction:column}
            .pay-head{display:none}
            .pay-row{grid-template-columns:1fr 1fr}
            .pay-row select{grid-column:1 / -1}
            .pay-row__change{grid-column:1 / -1;text-align:left}
            .pay-row__remove{width:100%}
        }
    </style>
@endpush

@push('scripts')
    <script>
        (function () {
            var rows = document.getElementById('payment-rows');
            var addButton = document.getElementById('add-payment-row');

            if (!rows || !addButton) {
                return;
            }

            var total = Number(rows.dataset.total || 0);
            var allocatedEl = document.getElementById('payment-allocated');
            var differenceEl = document.getElementById('payment-difference');
            var nextIndex = 1;

            var formatRupiah = function (value) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(value) || 0);
            };

            var updateSummary = function () {
                var sum = 0;

                rows.querySelectorAll('[data-row]').forEach(function (row) {
                    sum += Number(row.querySelector('[data-amount]').value || 0);
                });

                var difference = total - sum;

                if (allocatedEl) {
                    allocatedEl.textContent = formatRupiah(sum);
                }

                if (differenceEl) {
                    if (difference === 0) {
                        differenceEl.textContent = 'Pembayaran pas.';
                        differenceEl.className = 'bill-note pay-difference bill-note--success';
                    } else if (difference > 0) {
                        differenceEl.textContent = 'Kurang ' + formatRupiah(difference);
                        differenceEl.className = 'bill-note pay-difference bill-note--warn';
                    } else {
                        differenceEl.textContent = 'Lebih ' + formatRupiah(Math.abs(difference));
                        differenceEl.className = 'bill-note pay-difference bill-note--danger';
                    }
                }
            };

            var updateRow = function (row) {
                var method = row.querySelector('[data-method]').value;
                var amountInput = row.querySelector('[data-amount]');
                var tenderedInput = row.querySelector('[data-tendered]');
                var changeEl = row.querySelector('[data-change]');
                var amount = Number(amountInput.value || 0);

                if (method === 'cash') {
                    tenderedInput.disabled = false;

                    if (tenderedInput.value === '') {
                        tenderedInput.value = amount;
                    }

                    var tendered = Number(tenderedInput.value || 0);
                    var change = tendered - amount;

                    changeEl.textContent = change >= 0
                        ? 'Kembali ' + formatRupiah(change)
                        : 'Kurang ' + formatRupiah(Math.abs(change));
                    changeEl.style.color = change >= 0 ? 'var(--muted)' : '#B91C1C';
                } else {
                    tenderedInput.disabled = true;
                    tenderedInput.value = '';
                    changeEl.textContent = '';
                }

                updateSummary();
            };

            var bindRow = function (row) {
                row.querySelectorAll('input, select').forEach(function (input) {
                    input.addEventListener('input', function () {
                        updateRow(row);
                    });
                    input.addEventListener('change', function () {
                        updateRow(row);
                    });
                });
            };

            var addRow = function () {
                var row = document.createElement('div');
                row.className = 'pay-row';
                row.setAttribute('data-row', '');
                row.innerHTML = ''
                    + '<select name="payments[' + nextIndex + '][method]" data-method aria-label="Metode pembayaran">'
                    + '  <option value="cash">Tunai</option>'
                    + '  <option value="card">Kartu</option>'
                    + '  <option value="qris">QRIS</option>'
                    + '</select>'
                    + '<input type="number" name="payments[' + nextIndex + '][amount]" data-amount min="1" step="1" inputmode="numeric" placeholder="Nominal" value="0" aria-label="Nominal pembayaran">'
                    + '<input type="number" name="payments[' + nextIndex + '][tendered_amount]" data-tendered min="0" step="1" inputmode="numeric" placeholder="Uang diterima" value="" aria-label="Uang tunai diterima">'
                    + '<span class="pay-row__change" data-change></span>'
                    + '<button type="button" class="pay-row__remove" data-remove title="Hapus metode">&times;</button>';

                rows.appendChild(row);
                bindRow(row);
                updateRow(row);
                nextIndex++;
            };

            rows.querySelectorAll('[data-row]').forEach(function (row) {
                bindRow(row);
                updateRow(row);
            });

            addButton.addEventListener('click', addRow);

            rows.addEventListener('click', function (event) {
                var removeButton = event.target.closest('[data-remove]');

                if (!removeButton) {
                    return;
                }

                if (rows.querySelectorAll('[data-row]').length <= 1) {
                    return;
                }

                removeButton.closest('[data-row]').remove();
                updateSummary();
            });
        })();
    </script>
@endpush

@section('body')
    <div class="bill-detail">
        <header class="bill-detail__head">
            <div>
                <p class="bill-breadcrumb">
                    <a href="{{ route('kasir.bills.index') }}">Tagihan Meja</a>
                    <span>/</span>
                    <span>Detail</span>
                </p>
                <h1>Meja {{ $session?->table?->number ?? '-' }}</h1>
                <p class="bill-detail__meta">
                    Sesi dibuka {{ $session?->opened_at?->format('d M Y H:i') ?? '-' }}
                    @if ($session?->closed_at)
                        &middot; ditutup {{ $session->closed_at->format('d M Y H:i') }}
                    @endif
                </p>
            </div>

            <div class="bill-detail__actions">
                <span class="bill-status {{ $statusClasses[$bill->status] ?? 'bill-status--muted' }}">
                    {{ $statusLabels[$bill->status] ?? $bill->status }}
                </span>
                <a href="{{ route('kasir.bills.index') }}" class="btn btn--ghost">Kembali</a>
            </div>
        </header>

        @if ($errors->any())
            <div class="bill-note bill-note--danger">
                <svg class="bill-note__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 8v5M12 16h.01"/>
                </svg>
                <div>
                    <strong>Periksa pembayaran.</strong>
                    <ul class="bill-error-list">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <div class="bill-detail__grid">
            <section class="bill-panel" aria-label="Pesanan dalam tagihan">
                <div class="bill-panel__head">
                    <h2>Pesanan dalam Tagihan</h2>
                    <span class="bill-panel__count">{{ $bill->orders->count() }} pesanan</span>
                </div>
                <div class="bill-panel__body">
                    <div class="bill-orders">
                        @forelse ($bill->orders as $order)
                            <article class="bill-order">
                                <div class="bill-order__head">
                                    <div>
                                        <strong>{{ $order->number }}</strong>
                                        <div class="bill-order__meta">
                                            <span class="bill-order__status {{ $orderStatusClasses[$order->status] ?? 'bill-order__status--muted' }}">
                                                {{ $orderStatusLabels[$order->status] ?? $order->status }}
                                            </span>
                                            <span>{{ $order->customer_name ?: 'Tamu' }}</span>
                                            <span>{{ $order->created_at?->format('H:i') }}</span>
                                        </div>
                                    </div>
                                    <strong class="bill-order__amount">
                                        Rp {{ number_format((int) $order->pivot->subtotal, 0, ',', '.') }}
                                    </strong>
                                </div>

                                <ul class="bill-items">
                                    @foreach ($order->items as $item)
                                        <li>
                                            <span>
                                                {{ $item->menu_name }}
                                                <span class="bill-item__qty">&times; {{ $item->quantity }}</span>
                                                @if ($item->notes)
                                                    <small class="bill-item__note">{{ $item->notes }}</small>
                                                @endif
                                            </span>
                                            <span>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </article>
                        @empty
                            <p class="bill-muted">Tidak ada pesanan pada tagihan ini.</p>
                        @endforelse
                    </div>
                </div>
            </section>

            <section class="bill-panel" aria-label="Ringkasan dan pembayaran">
                <div class="bill-panel__head">
                    <h2>Ringkasan &amp; Pembayaran</h2>
                </div>
                <div class="bill-panel__body">
                    <div class="bill-summary">
                        <div class="bill-summary__row">
                            <span>Subtotal</span>
                            <span>Rp {{ number_format($bill->subtotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="bill-summary__row">
                            <span>Pajak {{ rtrim(rtrim(number_format($bill->tax_rate * 100, 2, ',', '.'), '0'), ',') }}%</span>
                            <span>Rp {{ number_format($bill->tax, 0, ',', '.') }}</span>
                        </div>
                        <div class="bill-summary__row">
                            <span>Service {{ rtrim(rtrim(number_format($bill->service_rate * 100, 2, ',', '.'), '0'), ',') }}%</span>
                            <span>Rp {{ number_format($bill->service, 0, ',', '.') }}</span>
                        </div>
                        <div class="bill-summary__row bill-summary__row--total">
                            <span>Total</span>
                            <span>Rp {{ number_format($bill->total, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    @if ($bill->isRequested())
                        <div class="bill-divider"></div>

                        @if ($hasUnreadyOrders)
                            <div class="bill-note bill-note--warn">
                                <svg class="bill-note__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>
                                    <path d="M12 9v4M12 17h.01"/>
                                </svg>
                                <span>Pembayaran bisa dicatat sekarang, tetapi meja baru dapat ditutup setelah semua pesanan siap.</span>
                            </div>
                        @endif

                        <h3 class="bill-subhead">Catat Pembayaran</h3>
                        <p class="bill-muted">
                            Pembayaran bisa dipecah ke beberapa metode. Total alokasi harus sama dengan total tagihan.
                            Untuk tunai, isi uang diterima agar kembalian dihitung otomatis.
                        </p>

                        <form method="POST" action="{{ route('kasir.bills.pay', $bill) }}" id="bill-payment-form">
                            @csrf

                            <div class="pay-head" aria-hidden="true">
                                <span>Metode</span>
                                <span>Nominal</span>
                                <span>Uang diterima</span>
                                <span>Kembalian</span>
                                <span></span>
                            </div>

                            <div id="payment-rows" data-total="{{ $bill->total }}">
                                <div class="pay-row" data-row>
                                    <select name="payments[0][method]" data-method aria-label="Metode pembayaran">
                                        <option value="cash">Tunai</option>
                                        <option value="card">Kartu</option>
                                        <option value="qris">QRIS</option>
                                    </select>
                                    <input type="number" name="payments[0][amount]" data-amount min="1" step="1" inputmode="numeric"
                                           value="{{ $bill->total }}" placeholder="Nominal" aria-label="Nominal pembayaran">
                                    <input type="number" name="payments[0][tendered_amount]" data-tendered min="0" step="1" inputmode="numeric"
                                           value="{{ $bill->total }}" placeholder="Uang diterima" aria-label="Uang tunai diterima">
                                    <span class="pay-row__change" data-change></span>
                                    <button type="button" class="pay-row__remove" data-remove title="Hapus metode">&times;</button>
                                </div>
                            </div>

                            <button type="button" class="btn btn--ghost btn--sm" id="add-payment-row">
                                + Tambah metode
                            </button>

                            <div class="pay-total">
                                <span>Dialokasikan</span>
                                <strong id="payment-allocated">Rp 0</strong>
                            </div>
                            <div class="pay-total">
                                <span>Total tagihan</span>
                                <strong>Rp {{ number_format($bill->total, 0, ',', '.') }}</strong>
                            </div>

                            <div id="payment-difference" class="bill-note pay-difference bill-note--success">
                                Pembayaran pas.
                            </div>

                            <div class="bill-actions">
                                <button type="submit" class="btn btn--success btn--block">
                                    Catat Pembayaran
                                </button>
                            </div>
                        </form>
                    @elseif ($bill->isPaid())
                        <div class="bill-divider"></div>

                        <h3 class="bill-subhead">Pembayaran Diterima</h3>
                        <ul class="bill-payments">
                            @forelse ($bill->payments as $payment)
                                <li class="bill-payment">
                                    <span>
                                        <strong>{{ $methodLabels[$payment->method] ?? ucfirst((string) $payment->method) }}</strong>
                                        <span class="bill-payment__sub">
                                            {{ $payment->paid_at?->format('d M Y H:i') ?? '-' }}
                                            @if ($payment->receivedBy)
                                                &middot; {{ $payment->receivedBy->name }}
                                            @endif
                                        </span>
                                    </span>
                                    <span class="bill-payment__amount">
                                        Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                        @if ($payment->tendered_amount !== null)
                                            <span class="bill-payment__sub">
                                                Diterima Rp {{ number_format($payment->tendered_amount, 0, ',', '.') }}
                                            </span>
                                        @endif
                                        @if ($payment->change_amount !== null)
                                            <span class="bill-payment__sub">
                                                Kembali Rp {{ number_format($payment->change_amount, 0, ',', '.') }}
                                            </span>
                                        @endif
                                    </span>
                                </li>
                            @empty
                                <li class="bill-payment bill-payment--empty">
                                    Belum ada baris pembayaran.
                                </li>
                            @endforelse
                        </ul>

                        <div class="bill-divider"></div>

                        @if ($session?->isClosed())
                            <div class="bill-note bill-note--success">
                                <svg class="bill-note__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="m8 12 3 3 5-6"/>
                                </svg>
                                <span>Meja sudah ditutup.</span>
                            </div>
                        @elseif ($hasUnreadyOrders)
                            <div class="bill-note bill-note--warn">
                                <svg class="bill-note__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M6 2h12M6 22h12M6 2c0 5 6 6 6 10s-6 5-6 10M18 2c0 5-6 6-6 10s6 5 6 10"/>
                                </svg>
                                <span>Masih ada pesanan yang diproses dapur. Tutup meja setelah semua pesanan siap.</span>
                            </div>
                        @else
                            <form method="POST" action="{{ route('kasir.bills.close', $bill) }}"
                                  onsubmit="return confirm('Tutup meja ini? Semua pesanan siap akan ditandai selesai.');">
                                @csrf
                                <button type="submit" class="btn btn--success btn--block">
                                    Tutup Meja
                                </button>
                            </form>
                        @endif
                    @else
                        <div class="bill-divider"></div>
                        <div class="bill-note bill-note--danger">
                            <svg class="bill-note__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="9"/>
                                <path d="M8 12h8"/>
                            </svg>
                            <span>
                                Tagihan dibatalkan.
                                @if ($bill->void_reason)
                                    <br>Alasan: {{ $bill->void_reason }}
                                @endif
                            </span>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection
