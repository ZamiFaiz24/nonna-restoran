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
        :root {
            --text: #44403C;
            --danger: #B91C1C;
            --danger-soft: #FEE2E2;
            --warning-soft: #FEF3C7;
            --info-soft: #DBEAFE;
            --basil-soft: #DCFCE7;
            --badge--success: #DCFCE7;
            --badge--danger: #FEE2E2;
            --badge--warn-text: #92400E;
            --badge--info-text: #1E40AF;
            --badge--success-text: #166534;
            --badge--danger-text: #991B1B;
            --line: #EADFD6;
        }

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
        .bill-status--warn{border-color:var(--warning-soft);background:#FEF3C7;color:var(--badge--warn-text)}
        .bill-status--success{border-color:var(--basil-soft);background:#DCFCE7;color:#15803D}
        .bill-status--danger{border-color:var(--danger-soft);background:#FEE2E2;color:var(--badge--danger-text)}
        .bill-status--muted{border-color:var(--line);background:var(--canvas);color:var(--text)}
        .bill-orders{display:flex;flex-direction:column;gap:.8rem}
        .bill-order{border:1px solid var(--line);border-radius:12px;padding:.8rem .9rem;background:var(--canvas)}
        .bill-order__head{display:flex;justify-content:space-between;gap:1rem;margin-bottom:.55rem}
        .bill-order__head strong{font-size:.9rem}
        .bill-order__amount{white-space:nowrap}
        .bill-order__meta{display:flex;align-items:center;flex-wrap:wrap;gap:.4rem;margin-top:.28rem;color:var(--muted);font-size:.74rem}
        .bill-order__status{display:inline-flex;align-items:center;padding:.16rem .45rem;border:1px solid transparent;border-radius:999px;font-size:.66rem;font-weight:800}
        .bill-order__status--warn{border-color:var(--warning-soft);background:#FEF3C7;color:var(--badge--warn-text)}
        .bill-order__status--info{border-color:var(--info-soft);background:#DBEAFE;color:var(--badge--info-text)}
        .bill-order__status--success{border-color:var(--basil-soft);background:#DCFCE7;color:#15803D}
        .bill-order__status--muted{border-color:var(--line);background:var(--canvas);color:var(--text)}
        .bill-order__status--danger{border-color:var(--danger-soft);background:#FEE2E2;color:var(--badge--danger-text)}
        .bill-items{margin:0;padding:0;list-style:none;display:flex;flex-direction:column;gap:.3rem}
        .bill-items li{display:flex;justify-content:space-between;gap:1rem;padding-top:.3rem;border-top:1px dashed var(--line);font-size:.84rem;color:var(--ink)}
        .bill-items li:first-child{border-top:0;padding-top:0}
        .bill-item__qty{color:var(--muted);font-weight:700}
        .bill-item__note{display:block;margin-top:.08rem;color:var(--muted);font-size:.72rem}
        .bill-summary{display:flex;flex-direction:column;gap:.35rem}
        .bill-summary__row{display:flex;justify-content:space-between;gap:1rem;padding:.35rem 0;border-bottom:1px dashed var(--line);font-size:.9rem}
        .bill-summary__row--total{border-bottom:0;border-top:1px solid var(--line);margin-top:.2rem;padding-top:.65rem;font-size:1rem;font-weight:800;align-items:baseline}
        .bill-summary__total-value{font-size:1.4rem;font-weight:800;letter-spacing:-.02em;line-height:1.1;color:var(--brand);white-space:nowrap}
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
        .pay-form{margin-top:.9rem}
        .pay-card{display:flex;flex-direction:column;gap:.75rem;padding:.85rem;margin-bottom:.75rem;border:1px solid var(--line);border-radius:12px;background:var(--surface)}
        .pay-card__head{display:flex;align-items:flex-end;gap:.65rem}
        .pay-card__method{flex:1 1 auto;min-width:0}
        .pay-card__remove{display:inline-flex;align-items:center;justify-content:center;gap:.3rem;min-height:38px;padding:.4rem .7rem;border:1px solid var(--line);border-radius:8px;background:var(--surface);color:var(--danger);font:inherit;font-size:.76rem;font-weight:800;white-space:nowrap;cursor:pointer}
        .pay-card__remove:hover{border-color:var(--danger);background:var(--danger-soft)}
        .pay-card__fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.65rem}
        .pay-field{display:flex;flex-direction:column;gap:.28rem;min-width:0}
        .pay-field[hidden]{display:none}
        .pay-field__label{color:var(--muted);font-size:.66rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;white-space:nowrap}
        .pay-input{width:100%;min-height:38px;padding:.45rem .6rem;border:1px solid var(--line);border-radius:8px;background:var(--surface);color:var(--ink);font:inherit;font-size:.86rem;font-variant-numeric:tabular-nums}
        .pay-input:focus{outline:2px solid var(--brand);outline-offset:1px;border-color:var(--brand)}
        .pay-input:disabled{background:var(--canvas);opacity:.55;cursor:not-allowed}
        .pay-input::-webkit-outer-spin-button,.pay-input::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}
        .pay-input{-moz-appearance:textfield;appearance:textfield}
        .pay-change{display:flex;flex-direction:column;gap:.12rem;padding:.55rem .65rem;border:1px solid var(--line);border-radius:9px;background:var(--canvas)}
        .pay-change__label{color:var(--muted);font-size:.66rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase}
        .pay-change__value{font-size:1.12rem;font-weight:800;line-height:1.2;color:var(--muted)}
        .pay-change__value.is-valid{color:var(--basil)}
        .pay-change__value.is-invalid{color:var(--danger)}
        .pay-change__error{margin:0;color:var(--danger);font-size:.72rem;font-weight:700}
        .pay-total{display:flex;justify-content:space-between;gap:1rem;margin-top:.45rem;padding-top:.45rem;border-top:1px solid var(--line);font-size:.86rem}
        .pay-total strong{font-weight:800}
        .pay-total--grand strong{color:var(--brand);font-size:1.15rem}
        .pay-difference{display:flex;align-items:center;gap:.4rem;margin-top:.75rem;padding:.7rem .85rem;border:1px solid transparent;border-radius:9px;font-size:.82rem;font-weight:800;line-height:1.4}
        .pay-difference--success{border-color:var(--badge--success);background:var(--badge--success);color:var(--basil)}
        .pay-difference--danger{border-color:var(--badge--danger);background:var(--badge--danger);color:var(--danger)}
        .pay-difference--success:empty::before{content:"✓";font-size:1rem;line-height:1}
        .pay-history-wrap{overflow-x:auto;margin-top:.35rem}
        .pay-history{width:100%;min-width:680px;border-collapse:collapse;font-size:.82rem}
        .pay-history th{white-space:nowrap;padding:.55rem .6rem;border-bottom:1px solid var(--line);color:var(--muted);font-size:.66rem;font-weight:800;letter-spacing:.05em;text-align:left;text-transform:uppercase}
        .pay-history td{padding:.6rem;border-bottom:1px dashed var(--line);vertical-align:top}
        .pay-history tr:last-child td{border-bottom:0}
        .pay-history .is-num{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
        .pay-history__meta{display:block;margin-top:.15rem;color:var(--muted);font-size:.7rem;white-space:nowrap}
        .pay-history__reference{max-width:200px;white-space:normal;word-break:break-word}
        .bill-actions{display:flex;flex-wrap:wrap;gap:.55rem;margin-top:1rem}
        .bill-actions .btn--success{flex:1 1 180px}
        .bill-note{display:flex;align-items:flex-start;gap:.5rem;padding:.7rem .85rem;border:1px solid transparent;border-radius:9px;font-size:.82rem;line-height:1.5;margin-bottom:.85rem}
        .bill-note__icon{flex:0 0 auto;margin-top:1px}
        .bill-note--warn{border-color:var(--warning-soft);background:var(--warning-soft);color:var(--badge--warn-text)}
        .bill-note--success{border-color:var(--basil-soft);background:var(--basil-soft);color:var(--badge--success-text)}
        .bill-note--danger{border-color:var(--danger-soft);background:var(--danger-soft);color:var(--badge--danger-text)}
        .bill-note--info{border-color:var(--info-soft);background:var(--info-soft);color:var(--badge--info-text)}
        .bill-note strong{font-weight:800}
        .bill-error-list{margin:.35rem 0 0;padding-left:1.1rem}
        .bill-detail .btn{display:inline-flex;align-items:center;justify-content:center;gap:.3rem;padding:.42rem .8rem;border:1px solid transparent;border-radius:999px;font:inherit;font-size:.76rem;font-weight:800;line-height:1.2;white-space:nowrap;text-decoration:none;cursor:pointer;transition:background-color .15s ease,border-color .15s ease,color .15s ease,transform .15s ease}
        .bill-detail .btn:active{transform:translateY(1px)}
        .bill-detail .btn:disabled{opacity:.55;cursor:not-allowed;box-shadow:none}
        .bill-detail .btn--brand{background:var(--brand);color:#FFFFFF;box-shadow:0 6px 14px rgba(194,65,12,.22)}
        .bill-detail .btn--brand:hover{background:var(--brand-strong)}
        .bill-detail .btn--success{background:var(--basil);color:#FFFFFF;box-shadow:0 6px 14px rgba(21,128,61,.2)}
        .bill-detail .btn--success:hover{background:var(--badge--success-text)}
        .bill-detail .btn--ghost{border-color:var(--line-strong);background:#FFFFFF;color:var(--ink)}
        .bill-detail .btn--ghost:hover{background:var(--surface-muted)}
        .bill-detail .btn--danger{border-color:var(--danger-soft);background:var(--danger-soft);color:var(--badge--danger-text)}
        .bill-detail .btn--danger:hover{background:#FEE2E2}
        .bill-detail .btn--sm{padding:.34rem .64rem;font-size:.72rem}
        .bill-detail .btn--block{width:100%}
        .bill-detail .btn:focus-visible{outline:2px solid var(--brand);outline-offset:2px}
        @media (max-width:1000px){.bill-detail__grid{grid-template-columns:1fr}}
        @media (max-width:575.98px){
            .pay-card__fields{grid-template-columns:1fr}
            .pay-card__head{align-items:stretch;flex-direction:column}
            .pay-card__remove{width:100%}
        }
        @media (max-width:620px){
            .bill-detail__head{align-items:flex-start;flex-direction:column}
        }
    </style>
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
