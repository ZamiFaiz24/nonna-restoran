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
    @vite('resources/css/kasir-bills-show.css')
@endpush

@push('scripts')
    <script>
        (function () {
            'use strict';

            var form = document.getElementById('bill-payment-form');
            var rows = document.getElementById('payment-rows');
            var addButton = document.getElementById('add-payment-row');
            var submitButton = document.getElementById('payment-submit');
            var allocatedEl = document.getElementById('payment-allocated');
            var differenceEl = document.getElementById('payment-difference');

            if (!form || !rows || !addButton || !submitButton || !allocatedEl || !differenceEl) {
                return;
            }

            var total = parseInt(rows.dataset.total || '0', 10) || 0;
            var nextIndex = rows.querySelectorAll('[data-row]').length;

            var formatRupiah = function (value) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.max(0, Math.trunc(Number(value) || 0)));
            };

            var formatThousands = function (digits) {
                return String(digits).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            };

            var normalizeMoneyInput = function (input) {
                var digits = input.value.replace(/\D/g, '');
                var raw = digits === '' ? '' : String(parseInt(digits, 10));

                input.dataset.raw = raw;
                input.value = raw === '' ? '' : formatThousands(raw);
                input.setCustomValidity('');

                if (document.activeElement === input) {
                    input.setSelectionRange(input.value.length, input.value.length);
                }
            };

            var rawInt = function (input) {
                var value = Number(input.dataset.raw);

                return Number.isFinite(value) ? Math.trunc(value) : 0;
            };

            var updateSummary = function () {
                var allocated = 0;

                rows.querySelectorAll('[data-row]').forEach(function (row) {
                    allocated += rawInt(row.querySelector('[data-amount]'));
                });

                allocatedEl.textContent = formatRupiah(allocated);

                var difference = allocated - total;

                if (difference === 0) {
                    differenceEl.textContent = '';
                    differenceEl.className = 'pay-difference pay-difference--success';
                    differenceEl.setAttribute('aria-label', 'Pembayaran pas');
                    submitButton.disabled = false;
                } else {
                    differenceEl.textContent = (difference > 0 ? 'Lebih ' : 'Kurang ') + formatRupiah(Math.abs(difference));
                    differenceEl.className = 'pay-difference pay-difference--danger';
                    differenceEl.setAttribute('aria-label', differenceEl.textContent);
                    submitButton.disabled = true;
                }
            };

            var updateRow = function (row) {
                var method = row.querySelector('[data-method]').value;
                var amountInput = row.querySelector('[data-amount]');
                var tenderedInput = row.querySelector('[data-tendered]');
                var referenceWrap = row.querySelector('[data-reference-wrap]');
                var referenceInput = row.querySelector('[data-reference]');
                var changeEl = row.querySelector('[data-change]');
                var errorEl = row.querySelector('[data-change-error]');
                var amount = rawInt(amountInput);

                if (method === 'cash') {
                    if (referenceWrap) {
                        referenceWrap.hidden = true;
                    }

                    if (referenceInput) {
                        referenceInput.required = false;
                        referenceInput.value = '';
                    }

                    tenderedInput.disabled = false;

                    if (amount <= 0) {
                        changeEl.textContent = '—';
                        changeEl.classList.remove('is-valid', 'is-invalid');
                        errorEl.hidden = true;
                        errorEl.textContent = '';
                    } else {
                        var tendered = rawInt(tenderedInput);
                        var shortfall = Math.max(0, amount - tendered);
                        var change = Math.max(0, tendered - amount);

                        changeEl.textContent = formatRupiah(change);
                        changeEl.classList.toggle('is-valid', shortfall === 0);
                        changeEl.classList.toggle('is-invalid', shortfall > 0);

                        if (shortfall > 0) {
                            errorEl.hidden = false;
                            errorEl.textContent = 'Uang diterima kurang ' + formatRupiah(shortfall) + '.';
                        } else {
                            errorEl.hidden = true;
                            errorEl.textContent = '';
                        }
                    }
                } else {
                    if (referenceWrap) {
                        referenceWrap.hidden = false;
                    }

                    if (referenceInput) {
                        referenceInput.required = true;
                    }

                    tenderedInput.disabled = true;
                    tenderedInput.value = '';
                    tenderedInput.dataset.raw = '';

                    changeEl.textContent = '—';
                    changeEl.classList.remove('is-valid', 'is-invalid');
                    errorEl.hidden = true;
                    errorEl.textContent = '';
                }

                updateSummary();
            };

            var bindRow = function (row) {
                row.querySelectorAll('input, select').forEach(function (input) {
                    if (input.matches('[data-amount], [data-tendered]')) {
                        normalizeMoneyInput(input);

                        input.addEventListener('input', function () {
                            normalizeMoneyInput(input);
                            updateRow(row);
                        });
                    } else {
                        input.addEventListener('input', function () {
                            updateRow(row);
                        });
                    }

                    input.addEventListener('change', function () {
                        if (input.matches('[data-amount], [data-tendered]')) {
                            normalizeMoneyInput(input);
                        }

                        updateRow(row);
                    });
                });
            };

            var addRow = function () {
                var row = document.createElement('div');
                row.className = 'pay-card';
                row.setAttribute('data-row', '');
                row.innerHTML = ''
                    + '<div class="pay-card__head">'
                    +   '<label class="pay-field pay-card__method">'
                    +     '<span class="pay-field__label">Metode</span>'
                    +     '<select name="payments[' + nextIndex + '][method]" data-method class="pay-input" aria-label="Metode pembayaran">'
                    +       '<option value="cash">Tunai</option>'
                    +       '<option value="card">Kartu</option>'
                    +       '<option value="qris">QRIS</option>'
                    +     '</select>'
                    +   '</label>'
                    +   '<button type="button" class="pay-card__remove" data-remove aria-label="Hapus pembayaran"><span aria-hidden="true">×</span> Hapus</button>'
                    + '</div>'
                    + '<div class="pay-card__fields">'
                    +   '<label class="pay-field">'
                    +     '<span class="pay-field__label">Nominal</span>'
                    +     '<input type="text" class="pay-input" name="payments[' + nextIndex + '][amount]" data-amount data-raw="" inputmode="numeric" autocomplete="off" placeholder="Nominal" value="" aria-label="Nominal pembayaran" required>'
                    +   '</label>'
                    +   '<label class="pay-field">'
                    +     '<span class="pay-field__label">Uang diterima</span>'
                    +     '<input type="text" class="pay-input" name="payments[' + nextIndex + '][tendered_amount]" data-tendered data-raw="" inputmode="numeric" autocomplete="off" placeholder="Uang diterima" value="" aria-label="Uang tunai diterima">'
                    +   '</label>'
                    + '</div>'
                    + '<label class="pay-field pay-reference" data-reference-wrap hidden>'
                    +   '<span class="pay-field__label">Referensi</span>'
                    +   '<input type="text" class="pay-input" name="payments[' + nextIndex + '][reference]" data-reference maxlength="64" autocomplete="off" placeholder="Nomor approval / ref QRIS" value="" aria-label="Referensi pembayaran">'
                    + '</label>'
                    + '<div class="pay-change">'
                    +   '<span class="pay-change__label">Kembalian</span>'
                    +   '<strong class="pay-change__value" data-change>—</strong>'
                    +   '<p class="pay-change__error" data-change-error hidden></p>'
                    + '</div>';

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

            form.addEventListener('submit', function (event) {
                var invalidAmount = null;

                rows.querySelectorAll('[data-amount]').forEach(function (input) {
                    input.setCustomValidity('');

                    if (rawInt(input) < 1) {
                        input.setCustomValidity('Nominal harus lebih dari 0.');
                        invalidAmount = invalidAmount || input;
                    }
                });

                if (invalidAmount) {
                    event.preventDefault();
                    invalidAmount.reportValidity();
                    return;
                }

                rows.querySelectorAll('[data-amount], [data-tendered]').forEach(function (input) {
                    input.value = input.dataset.raw || '';
                });
            });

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
                            <span class="bill-summary__total-value">Rp {{ number_format($bill->total, 0, ',', '.') }}</span>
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
                                <span>Pembayaran baru bisa dicatat setelah semua pesanan di tagihan ini siap. Meja juga baru dapat ditutup setelah semua pesanan siap.</span>
                            </div>
                        @endif

                        <h3 class="bill-subhead">Catat Pembayaran</h3>
                        <p class="bill-muted">
                            Pembayaran bisa dipecah ke beberapa metode. Total alokasi harus sama dengan total tagihan.
                            Untuk tunai, isi uang diterima agar kembalian dihitung otomatis.
                        </p>

                        @if (session('error'))
                            <div class="bill-note bill-note--danger" role="alert">
                                <svg class="bill-note__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="M12 8v5M12 16h.01"/>
                                </svg>
                                <span>{{ session('error') }}</span>
                            </div>
                        @endif

                        @error('payments')
                            <div class="bill-note bill-note--danger" role="alert">
                                <svg class="bill-note__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="M12 8v5M12 16h.01"/>
                                </svg>
                                <span>{{ $message }}</span>
                            </div>
                        @enderror

                        @php
                            $digitsOnly = static function ($value): string {
                                return is_scalar($value) ? (string) preg_replace('/\D/', '', (string) $value) : '';
                            };

                            $defaultPayments = [[
                                'method' => 'cash',
                                'amount' => (int) $bill->total,
                                'tendered_amount' => (int) $bill->total,
                            ]];
                            $paymentRows = old('payments', $defaultPayments);

                            if (! is_array($paymentRows) || $paymentRows === []) {
                                $paymentRows = $defaultPayments;
                            }

                            $paymentRows = array_values($paymentRows);
                            $initialAllocated = 0;

                            foreach ($paymentRows as $paymentRow) {
                                $initialAmount = is_array($paymentRow)
                                    ? $digitsOnly($paymentRow['amount'] ?? null)
                                    : '';
                                $initialAllocated += $initialAmount === '' ? 0 : (int) $initialAmount;
                            }

                            $initialDifference = $initialAllocated - (int) $bill->total;
                            $initialDifferenceLabel = $initialDifference === 0
                                ? ''
                                : ($initialDifference > 0 ? 'Lebih ' : 'Kurang ')
                                    .'Rp '.number_format(abs($initialDifference), 0, ',', '.');
                            $initialDifferenceClass = $initialDifference === 0
                                ? 'pay-difference pay-difference--success'
                                : 'pay-difference pay-difference--danger';
                            $initialDifferenceAria = $initialDifference === 0 ? 'Pembayaran pas' : $initialDifferenceLabel;
                        @endphp

                        <form method="POST" action="{{ route('kasir.bills.pay', $bill) }}" id="bill-payment-form" class="pay-form">
                            @csrf

                            <div id="payment-rows" data-total="{{ (int) $bill->total }}">
                                @foreach ($paymentRows as $index => $payment)
                                    @php
                                        $payment = is_array($payment) ? $payment : [];
                                        $rowMethod = is_string($payment['method'] ?? null) ? $payment['method'] : 'cash';

                                        if (! in_array($rowMethod, ['cash', 'card', 'qris'], true)) {
                                            $rowMethod = 'cash';
                                        }

                                        $rowAmountRaw = $digitsOnly($payment['amount'] ?? null);
                                        $rowTenderedRaw = $digitsOnly($payment['tendered_amount'] ?? null);
                                        $rowReference = is_scalar($payment['reference'] ?? null)
                                            ? trim((string) $payment['reference'])
                                            : '';

                                        if ($rowMethod !== 'cash') {
                                            $rowTenderedRaw = '';
                                        } else {
                                            $rowReference = '';
                                        }

                                        $rowAmountDisplay = $rowAmountRaw === ''
                                            ? ''
                                            : number_format((int) $rowAmountRaw, 0, ',', '.');
                                        $rowTenderedDisplay = $rowTenderedRaw === ''
                                            ? ''
                                            : number_format((int) $rowTenderedRaw, 0, ',', '.');
                                    @endphp

                                    <div class="pay-card" data-row>
                                        <div class="pay-card__head">
                                            <label class="pay-field pay-card__method">
                                                <span class="pay-field__label">Metode</span>
                                                <select name="payments[{{ $index }}][method]" data-method class="pay-input" aria-label="Metode pembayaran">
                                                    <option value="cash" @selected($rowMethod === 'cash')>Tunai</option>
                                                    <option value="card" @selected($rowMethod === 'card')>Kartu</option>
                                                    <option value="qris" @selected($rowMethod === 'qris')>QRIS</option>
                                                </select>
                                            </label>

                                            <button type="button" class="pay-card__remove" data-remove aria-label="Hapus pembayaran">
                                                <span aria-hidden="true">&times;</span> Hapus
                                            </button>
                                        </div>

                                        <div class="pay-card__fields">
                                            <label class="pay-field">
                                                <span class="pay-field__label">Nominal</span>
                                                <input type="text" class="pay-input" name="payments[{{ $index }}][amount]" data-amount data-raw="{{ $rowAmountRaw }}" inputmode="numeric" autocomplete="off"
                                                       value="{{ $rowAmountDisplay }}" placeholder="Nominal" aria-label="Nominal pembayaran" required>
                                            </label>

                                            <label class="pay-field">
                                                <span class="pay-field__label">Uang diterima</span>
                                                <input type="text" class="pay-input" name="payments[{{ $index }}][tendered_amount]" data-tendered data-raw="{{ $rowTenderedRaw }}" inputmode="numeric" autocomplete="off"
                                                       value="{{ $rowTenderedDisplay }}" placeholder="Uang diterima" aria-label="Uang tunai diterima" @disabled($rowMethod !== 'cash')>
                                            </label>
                                        </div>

                                        <label class="pay-field pay-reference" data-reference-wrap @if ($rowMethod === 'cash') hidden @endif>
                                            <span class="pay-field__label">Referensi</span>
                                            <input type="text" class="pay-input" name="payments[{{ $index }}][reference]" data-reference maxlength="64" autocomplete="off"
                                                   value="{{ $rowReference }}" placeholder="Nomor approval / ref QRIS" aria-label="Referensi pembayaran" @required($rowMethod !== 'cash')>
                                        </label>

                                        <div class="pay-change">
                                            <span class="pay-change__label">Kembalian</span>
                                            <strong class="pay-change__value" data-change>—</strong>
                                            <p class="pay-change__error" data-change-error hidden></p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <button type="button" class="btn btn--ghost btn--sm" id="add-payment-row">
                                + Tambah metode
                            </button>

                            <div class="pay-total">
                                <span>Dialokasikan</span>
                                <strong id="payment-allocated">Rp {{ number_format($initialAllocated, 0, ',', '.') }}</strong>
                            </div>
                            <div class="pay-total pay-total--grand">
                                <span>Total tagihan</span>
                                <strong>Rp {{ number_format($bill->total, 0, ',', '.') }}</strong>
                            </div>

                            <div id="payment-difference" class="{{ $initialDifferenceClass }}" aria-live="polite" aria-label="{{ $initialDifferenceAria }}">{{ $initialDifferenceLabel }}</div>

                            <div class="bill-actions">
                                <button type="submit" class="btn btn--success" id="payment-submit" @disabled($initialDifference !== 0)>
                                    Simpan Pembayaran
                                </button>
                                <a href="{{ route('kasir.bills.index') }}" class="btn btn--ghost">Batal</a>
                            </div>
                        </form>
                    @elseif ($bill->isPaid())
                        <div class="bill-divider"></div>

                        <h3 class="bill-subhead">Pembayaran Tersimpan</h3>
                        <div class="pay-history-wrap">
                            <table class="pay-history">
                                <thead>
                                    <tr>
                                        <th scope="col">Metode</th>
                                        <th scope="col">Referensi</th>
                                        <th scope="col" class="is-num">Nominal</th>
                                        <th scope="col" class="is-num">Uang diterima</th>
                                        <th scope="col" class="is-num">Kembalian</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($bill->payments as $payment)
                                        <tr>
                                            <td>
                                                <strong>{{ $methodLabels[$payment->method] ?? ucfirst((string) $payment->method) }}</strong>
                                                <span class="pay-history__meta">
                                                    {{ $payment->paid_at?->format('d M Y H:i') ?? '-' }}
                                                    @if ($payment->receivedBy)
                                                        &middot; {{ $payment->receivedBy->name }}
                                                    @endif
                                                </span>
                                            </td>
                                            <td class="pay-history__reference">{{ $payment->reference ?: '—' }}</td>
                                            <td class="is-num">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                                            <td class="is-num">
                                                {{ $payment->tendered_amount !== null ? 'Rp '.number_format($payment->tendered_amount, 0, ',', '.') : '—' }}
                                            </td>
                                            <td class="is-num">
                                                {{ $payment->change_amount !== null ? 'Rp '.number_format($payment->change_amount, 0, ',', '.') : '—' }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="bill-muted">Belum ada pembayaran tersimpan.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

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
